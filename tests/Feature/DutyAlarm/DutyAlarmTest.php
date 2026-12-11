<?php

use App\Enums\DutyStatus;
use App\Exceptions\UnknownAlarmPhone;
use App\Models\AlarmPhone;
use App\Models\Branch;
use App\Models\Event;
use App\Services\DutyAlarm;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/../../Support/duty-alarm.php';

/** @return array<string, mixed>|null the messages when pairing is refused, null when it works */
function refusal(string $code, string $verifier): ?array
{
    try {
        alarm()->pair($code, $verifier);
    } catch (ValidationException $e) {
        return $e->errors();
    }

    return null;
}

beforeEach(fn () => $this->travelTo(now()->startOfDay()->setTime(8, 0)));

test('a code and its verifier give a 64-character key that works', function () {
    $key = connectPhone(alarmMember());

    expect($key)->toMatch('/\A[A-Za-z0-9]{64}\z/')->and(alarm()->duties($key))->toBe(['language' => 'en', 'duties' => []]);
});

test('used, old and wrong codes and a wrong verifier are refused in the same words', function () {
    $user = alarmMember();
    $same = ['code' => [__('alarm.refused')]];

    $used = alarm()->startPairing($user, challengeFor(), 'a');
    alarm()->pair($used, verifierOf());
    expect(refusal($used, verifierOf()))->toBe($same);

    $code = alarm()->startPairing($user, challengeFor(), 'b');
    expect(refusal($code, verifierOf('two')))->toBe($same)
        ->and(refusal($code, challengeFor()))->toBe($same)
        ->and(refusal($code, ''))->toBe($same)
        ->and(refusal('nope', verifierOf()))->toBe($same)
        ->and(refusal('', ''))->toBe($same);

    $this->travel(119)->seconds();
    $fresh = alarm()->startPairing($user, challengeFor(), 'c');
    expect(refusal($code, verifierOf()))->toBeNull();

    $this->travel(120)->seconds();
    expect(refusal($fresh, verifierOf()))->toBe($same);
});

test('each code only works for the app that asked', function () {
    $one = alarm()->startPairing(alarmMember(), challengeFor('one'), 'a');
    $two = alarm()->startPairing(alarmMember(), challengeFor('two'), 'b');

    expect(refusal($one, verifierOf('two')))->not->toBeNull()
        ->and(refusal($two, verifierOf('one')))->not->toBeNull()
        ->and(refusal($one, verifierOf('one')))->toBeNull()
        ->and(refusal($two, verifierOf('two')))->toBeNull();
});

test('when one code is used twice at the same moment, exactly one wins', function () {
    $user = alarmMember();
    $code = alarm()->startPairing($user, challengeFor(), 'a');
    $winner = null;

    // The second use runs right after the first one has read the code, before it could take it.
    AlarmPhone::retrieved(function () use (&$winner, $code) {
        if ($winner === null) {
            $winner = '';
            $winner = alarm()->pair($code, verifierOf());
        }
    });

    expect(refusal($code, verifierOf()))->toBe(['code' => [__('alarm.refused')]])
        ->and(phonesCount($user))->toBe(1)
        ->and(alarm()->duties($winner)['duties'])->toBe([]);
});

test('a challenge that is not a SHA-256 in base64url is refused', function (string $challenge) {
    expect(fn () => alarm()->startPairing(alarmMember(), $challenge, 'a'))->toThrow(ValidationException::class);
    expect(AlarmPhone::count())->toBe(0);
})->with(['empty' => '', 'short' => 'abc', 'long' => str_repeat('a', 44), 'plain base64' => str_repeat('a', 42).'+', 'line end' => str_repeat('a', 43)."\n"]);

test('the database never has a code, key, verifier or browser id', function () {
    $user = alarmMember();
    $code = alarm()->startPairing($user, challengeFor(), 'browser-one');
    $waiting = json_encode(DB::table('alarm_phones')->get());
    $key = alarm()->pair($code, verifierOf());
    $saved = $waiting.json_encode(DB::table('alarm_phones')->get());

    expect($saved)->toContain(hash('sha256', $code), hash('sha256', $key), hash('sha256', 'browser-one'))
        ->not->toContain($code)->not->toContain($key)->not->toContain('browser-one')->not->toContain(verifierOf());
});

test('old codes that were never used are cleaned up', function () {
    alarm()->startPairing(alarmMember(), challengeFor(), 'a');
    $kept = connectPhone(alarmMember(), 'b');
    $this->travel(3)->minutes();
    alarm()->startPairing(alarmMember(), challengeFor(), 'c');

    expect(AlarmPhone::count())->toBe(2)->and(dutyIds($kept))->toBe([]);
});

test('a person has at most five phones: the one connected longest ago goes', function () {
    $user = alarmMember();
    $other = connectPhone(alarmMember(), 'other');
    $keys = [];
    foreach (range(1, DutyAlarm::MAX_PHONES) as $n) {
        $keys[] = connectPhone($user, 'browser-'.$n);
        $this->travel(1)->days();
    }

    // Asking for duties does not make a phone newer.
    alarm()->duties($keys[0]);
    $sixth = connectPhone($user, 'browser-6');

    expect(phonesCount($user))->toBe(5)
        ->and(fn () => alarm()->duties($keys[0]))->toThrow(UnknownAlarmPhone::class)
        ->and(dutyIds($keys[1]))->toBe([])->and(dutyIds($sixth))->toBe([])->and(dutyIds($other))->toBe([]);
});

test('connecting the same browser again replaces its phone only when the new one is connected', function () {
    $user = alarmMember();
    $old = connectPhone($user);
    $elsewhere = connectPhone($user, 'browser-two');

    $unused = alarm()->startPairing($user, challengeFor(), 'browser-one');
    expect(dutyIds($old))->toBe([]);

    $code = alarm()->startPairing($user, challengeFor('new'), 'browser-one');
    expect(refusal($unused, verifierOf()))->not->toBeNull()->and(dutyIds($old))->toBe([]);

    $new = alarm()->pair($code, verifierOf('new'));
    expect(fn () => alarm()->duties($old))->toThrow(UnknownAlarmPhone::class)
        ->and(dutyIds($new))->toBe([])->and(dutyIds($elsewhere))->toBe([])->and(phonesCount($user))->toBe(2);
});

test('a browser that moves to another person leaves nothing with the first', function () {
    $ana = alarmMember();
    $old = connectPhone($ana);
    connectPhone(alarmMember());

    expect(phonesCount($ana))->toBe(0)->and(fn () => alarm()->duties($old))->toThrow(UnknownAlarmPhone::class);
});

test('each duty has what the alarm shows, in order, and nothing about people', function () {
    $branch = Branch::factory()->create(['name' => 'COG Dasma', 'address' => null]);
    $user = alarmMember(['name' => 'Ana Reyes'], $branch);
    $late = alarmDuty($user, now()->addDays(3)->setTime(19, 0), event: ['name' => 'Revival Night'], role: 'Camera');
    $early = alarmDuty($user, now()->addDay()->setTime(5, 30), event: ['name' => 'Sunday Service']);
    $day = fn (int $days) => now()->addDays($days)->format('Y-m-d');

    $answer = alarm()->duties(connectPhone($user));
    expect($answer['duties'])->toBe([
        ['id' => $early->id, 'starts_at' => $day(1).'T05:30:00+08:00', 'arrive_at' => $day(1).'T05:00:00+08:00', 'service' => 'Sunday Service', 'duty' => 'Sound', 'place' => 'COG Dasma'],
        ['id' => $late->id, 'starts_at' => $day(3).'T19:00:00+08:00', 'arrive_at' => $day(3).'T18:30:00+08:00', 'service' => 'Revival Night', 'duty' => 'Camera', 'place' => 'COG Dasma'],
    ])->and(json_encode($answer))->not->toContain('Ana');

    $branch->update(['address' => 'Marilag, Dasmariñas']);
    config(['ministry.duty_arrive_minutes_before' => 45]);
    $first = alarm()->duties(connectPhone($user))['duties'][0];
    expect($first['place'])->toBe('Marilag, Dasmariñas')->and($first['arrive_at'])->toBe($day(1).'T04:45:00+08:00');
});

test('only accepted duties ring', function (DutyStatus $status, bool $rings) {
    $user = alarmMember();
    alarmDuty($user, status: $status);

    expect(dutyIds(connectPhone($user)))->toHaveCount($rings ? 1 : 0);
})->with([
    'accepted' => [DutyStatus::Accepted, true],
    'waiting' => [DutyStatus::Assigned, false],
    'declined' => [DutyStatus::Declined, false],
    'looking for cover' => [DutyStatus::SwapRequested, false],
    'swapped' => [DutyStatus::Swapped, false],
]);

test('a regular duty that was accepted by itself rings', function () {
    $user = alarmMember();
    $duty = alarmDuty($user);
    $duty->forceFill(['responded_at' => null])->save();

    expect($duty->fresh()->isAutoAccepted())->toBeTrue()->and(dutyIds(connectPhone($user)))->toBe([$duty->id]);
});

test('only duties that have not started and are within 30 days', function () {
    $user = alarmMember();
    alarmDuty($user, now()->subDay());
    alarmDuty($user, now());
    $soon = alarmDuty($user, now()->addMinute());
    $last = alarmDuty($user, now()->addDays(30));
    alarmDuty($user, now()->addDays(30)->addMinute());

    expect(dutyIds(connectPhone($user)))->toBe([$soon->id, $last->id]);
});

test('a deleted event and another person\'s duty never ring', function () {
    $branch = Branch::factory()->create();
    $ana = alarmMember(branch: $branch);
    $ben = alarmMember(branch: $branch);
    $gone = alarmDuty($ana);
    $mine = alarmDuty($ana);
    $his = alarmDuty($ben);
    Event::query()->whereKey($gone->event_id)->firstOrFail()->delete();

    expect(dutyIds(connectPhone($ana, 'a')))->toBe([$mine->id])->and(dutyIds(connectPhone($ben, 'b')))->toBe([$his->id]);
});

test('an approved swap moves the duty from one phone to the other', function () {
    [$swap, $duty] = openSwap();
    $claimer = rosterMember($duty->event);
    $from = connectPhone($duty->user, 'a');
    $to = connectPhone($claimer, 'b');
    expect(dutyIds($from))->toBe([])->and(dutyIds($to))->toBe([]);

    swapSvc()->claim($swap, $claimer);
    $new = swapSvc()->approve($swap->fresh(), branchAdminFor($duty));
    expect(dutyIds($from))->toBe([])->and(dutyIds($to))->toBe([$new->id]);
});

test('the answer says which language the member picked', function () {
    $user = alarmMember();
    $key = connectPhone($user);
    $user->forceFill(['locale' => 'tl'])->save();

    expect(alarm()->duties($key)['language'])->toBe('tl');
});

test('more duties do not need more queries', function () {
    $user = alarmMember();
    $key = connectPhone($user);
    $count = function () use ($key) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        alarm()->duties($key);

        return count(DB::getQueryLog());
    };
    alarmDuty($user);
    $one = $count();
    foreach (range(1, 8) as $n) {
        alarmDuty($user, now()->addDays($n), event: ['branch_id' => Branch::factory()->create()->id]);
    }

    expect($count())->toBe($one)->and($one)->toBeLessThanOrEqual(6);
});

test('last seen is written at most once an hour', function () {
    $user = alarmMember();
    $key = connectPhone($user);
    $start = now()->toDateTimeString();
    $seen = fn () => AlarmPhone::query()->sole()->last_seen_at->toDateTimeString();

    $this->travel(59)->minutes();
    alarm()->duties($key);
    expect($seen())->toBe($start);

    $this->travel(1)->minutes();
    alarm()->duties($key);
    expect($seen())->toBe(now()->toDateTimeString());
});

test('turning off one phone, one browser or all phones touches nothing else', function () {
    $ana = alarmMember();
    $ben = connectPhone(alarmMember(), 'ben');
    $one = connectPhone($ana, 'one');
    $two = connectPhone($ana, 'two');

    alarm()->turnOff($one);
    expect(fn () => alarm()->turnOff($one))->toThrow(UnknownAlarmPhone::class)->and(phonesCount($ana))->toBe(1);
    alarm()->turnOffBrowser('nobody');
    expect(phonesCount($ana))->toBe(1);
    alarm()->turnOffBrowser('two');
    expect(phonesCount($ana))->toBe(0)->and(fn () => alarm()->duties($two))->toThrow(UnknownAlarmPhone::class);

    $three = connectPhone($ana, 'three');
    $code = alarm()->startPairing($ana, challengeFor(), 'four');
    alarm()->turnOffAll($ana);
    expect(fn () => alarm()->duties($three))->toThrow(UnknownAlarmPhone::class)
        ->and(refusal($code, verifierOf()))->not->toBeNull()
        ->and(dutyIds($ben))->toBe([]);
});

test('mass assignment cannot make a phone', function () {
    $phone = new AlarmPhone;
    expect(fn () => $phone->fill(['user_id' => 1, 'key_hash' => 'x']))->toThrow(MassAssignmentException::class);
});

test('English and Tagalog have the same texts', function () {
    expect(array_keys(Arr::dot(require lang_path('tl/alarm.php'))))->toBe(array_keys(Arr::dot(require lang_path('en/alarm.php'))));
});
