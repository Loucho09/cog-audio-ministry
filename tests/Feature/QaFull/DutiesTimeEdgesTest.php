<?php

use App\Enums\DutyStatus;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\MemberUnavailability;
use App\Models\User;
use App\Notifications\DutyReminder;
use App\Services\WeekBoard;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;

function qaAccepted(string $startsAt): DutyAssignment
{
    $event = Event::factory()->create(['starts_at' => Carbon::parse($startsAt, 'Asia/Manila'), 'ends_at' => Carbon::parse($startsAt, 'Asia/Manila')->addHours(2)]);
    $member = User::factory()->member($event->branch)->create();

    return DutyAssignment::factory()->create(['event_id' => $event->id, 'user_id' => $member->id, 'status' => DutyStatus::Accepted]);
}

test('reminder says today, not tomorrow, when a late accepted duty is later the same calendar day', function () {
    $this->travelTo(Carbon::parse('2026-12-01 00:30', 'Asia/Manila'));
    Notification::fake();
    $duty = qaAccepted('2026-12-01 23:30');

    $this->artisan('duty:send-reminders')->assertSuccessful();

    Notification::assertSentTo($duty->user, DutyReminder::class, function (DutyReminder $n) use ($duty) {
        $text = $n->toArray($duty->user)['message'];
        $mail = $n->toMail($duty->user);

        return $n->day === 'today' && str_contains($text, 'today') && ! str_contains($text, 'tomorrow')
            && str_contains($mail->subject, 'today') && str_contains($mail->introLines[0], 'today');
    });
});

test('reminder says tomorrow for next calendar day duty', function () {
    $this->travelTo(Carbon::parse('2026-12-01 23:50', 'Asia/Manila'));
    Notification::fake();
    $duty = qaAccepted('2026-12-02 23:00');

    $this->artisan('duty:send-reminders')->assertSuccessful();

    Notification::assertSentTo($duty->user, DutyReminder::class, function (DutyReminder $n) use ($duty) {
        $mail = $n->toMail($duty->user);

        return $n->day === 'tomorrow' && str_contains($n->toArray($duty->user)['message'], 'tomorrow')
            && str_contains($mail->subject, 'tomorrow') && str_contains($mail->introLines[0], 'tomorrow');
    });
});

test('the day word is fixed when the reminder is created, even if the queue runs it after midnight', function () {
    $this->travelTo(Carbon::parse('2026-12-01 23:50', 'Asia/Manila'));
    $duty = qaAccepted('2026-12-02 23:55');
    $reminder = new DutyReminder($duty, DutyReminder::DAY_BEFORE);

    $this->travelTo(Carbon::parse('2026-12-02 00:10', 'Asia/Manila')); // delayed worker, new calendar day
    $reminder = unserialize(serialize($reminder));

    expect($reminder->day)->toBe('tomorrow')
        ->and($reminder->toArray($duty->user)['message'])->toContain('tomorrow')
        ->and($reminder->toMail($duty->user)->subject)->toContain('tomorrow');
});

test('Tagalog member gets the in-app text and the email in Tagalog, today and tomorrow', function () {
    $this->travelTo(Carbon::parse('2026-12-01 00:30', 'Asia/Manila'));
    $today = qaAccepted('2026-12-01 23:30');
    $tomorrow = qaAccepted('2026-12-02 23:30');
    $soon = qaAccepted('2026-12-01 02:00');

    app()->setLocale('tl');
    $t = new DutyReminder($today, DutyReminder::DAY_BEFORE);
    $m = new DutyReminder($tomorrow, DutyReminder::DAY_BEFORE);
    $s = new DutyReminder($soon, DutyReminder::SOON);

    expect($t->toArray($today->user)['message'])->toStartWith('Paalala:')->toContain('ngayon')->not->toContain('today')
        ->and($t->toMail($today->user)->subject)->toContain('ngayon')
        ->and($m->toArray($tomorrow->user)['message'])->toContain('bukas')
        ->and($m->toMail($tomorrow->user)->subject)->toContain('bukas')
        ->and($s->toArray($soon->user)['message'])->toContain('sa loob ng mga 2 oras');
    app()->setLocale('en');
});

test('reminders across midnight send one day-before and one soon reminder, in that order', function () {
    Notification::fake();
    $this->travelTo(Carbon::parse('2026-12-01 05:00', 'Asia/Manila'));
    $duty = qaAccepted('2026-12-02 05:30');
    $kinds = [];

    foreach (['2026-12-01 05:30', '2026-12-01 23:58', '2026-12-02 00:02', '2026-12-02 03:00', '2026-12-02 03:35', '2026-12-02 03:40'] as $t) {
        $this->travelTo(Carbon::parse($t, 'Asia/Manila'));
        $this->artisan('duty:send-reminders')->assertSuccessful();
    }

    Notification::assertSentTo($duty->user, DutyReminder::class, function (DutyReminder $n) use (&$kinds) {
        $kinds[] = $n->kind;

        return true;
    });
    expect($kinds)->toBe([DutyReminder::DAY_BEFORE, DutyReminder::SOON]);
});

test('week starts Monday: Sunday belongs to the week before, Monday 00:00 starts a new one', function () {
    $this->travelTo(Carbon::parse('2026-12-06 23:59', 'Asia/Manila')); // Sunday
    expect(WeekBoard::mondayOf()->toDateString())->toBe('2026-11-30');
    $this->travelTo(Carbon::parse('2026-12-07 00:00', 'Asia/Manila')); // Monday
    expect(WeekBoard::mondayOf()->toDateString())->toBe('2026-12-07');
    expect(WeekBoard::mondayOf('garbage <script>')->dayOfWeek)->toBe(1);
    expect(WeekBoard::mondayOf('2026-12-06')->toDateString())->toBe('2026-11-30');
});

test('availability: today ok, yesterday and 6 months plus a day refused, bad formats refused', function () {
    $this->travelTo(Carbon::parse('2026-12-01 23:30', 'Asia/Manila'));
    $event = Event::factory()->create();
    $m = User::factory()->member($event->branch)->create();

    $this->actingAs($m)->post(route('availability.store'), ['date' => '2026-12-01', 'part' => 'whole_day'])->assertSessionHasNoErrors();
    expect(MemberUnavailability::where('user_id', $m->id)->count())->toBe(1);

    foreach (['2026-11-30', '2027-06-02', '12/05/2026', '2026-02-30', '', 'abc', ['x']] as $bad) {
        $this->actingAs($m)->post(route('availability.store'), ['date' => $bad, 'part' => 'whole_day'])->assertSessionHasErrors('date');
    }
    $this->actingAs($m)->post(route('availability.store'), ['date' => '2027-06-01', 'part' => 'whole_day'])->assertSessionHasNoErrors();
    $this->actingAs($m)->post(route('availability.store'), ['date' => '2026-12-05', 'part' => 'bogus'])->assertSessionHasErrors('part');
});
