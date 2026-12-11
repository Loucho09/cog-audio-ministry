<?php

use App\Models\User;
use App\Services\AccountSettings;
use App\Support\PushAddress;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use NotificationChannels\WebPush\PushSubscription;

require_once __DIR__.'/../../Support/phone-push.php';

beforeEach(fn () => pushReady());

test('only real push services over https are accepted', function (string $address) {
    expect(PushAddress::allowed($address))->toBeTrue();
})->with([
    'https://fcm.googleapis.com/fcm/send/abc:APA91b-x_y',
    'https://updates.push.services.mozilla.com/wpush/v2/gAAAA==',
    'https://web.push.apple.com/QGk3-x_y',
    'https://wns2-sg2p.notify.windows.com/w/?token=BQYA%2b%2f',
]);

test('look-alike, private and tricky addresses are refused and nothing is saved', function (mixed $address) {
    $user = pushMember();

    expect(PushAddress::allowed($address))->toBeFalse()
        ->and(fn () => push()->turnOn($user, array_merge(phone(), ['endpoint' => $address])))->toThrow(ValidationException::class)
        ->and(PushSubscription::count())->toBe(0);
})->with([
    'http' => 'http://fcm.googleapis.com/fcm/send/x',
    'host goes on' => 'https://fcm.googleapis.com.evil.test/x',
    'no dot before the domain' => 'https://evilpush.apple.com/x',
    'no dot before the domain 2' => 'https://evil-notify.windows.com/x',
    'under an exact host' => 'https://evil.fcm.googleapis.com/x',
    'user name' => 'https://fcm.googleapis.com@evil.test/x',
    'user name 2' => 'https://user:pass@fcm.googleapis.com/x',
    'port' => 'https://fcm.googleapis.com:8443/x',
    'default port written out' => 'https://fcm.googleapis.com:443/x',
    'backslash' => 'https://evil.test\\.push.apple.com/x',
    'fragment' => 'https://evil.test#.push.apple.com/x',
    'question mark' => 'https://evil.test?.push.apple.com/x',
    'own network' => 'https://127.0.0.1/x',
    'metadata' => 'http://169.254.169.254/latest',
    'file' => 'file:///etc/passwd',
    'line break' => "https://fcm.googleapis.com/x\r\nHost: evil.test",
    'end line break' => "https://fcm.googleapis.com/x\n",
    'space' => ' https://fcm.googleapis.com/x',
    'no path' => 'https://fcm.googleapis.com',
    'too long' => 'https://fcm.googleapis.com/'.str_repeat('x', 1024),
    'list' => [['https://fcm.googleapis.com/x']],
    'empty' => '',
]);

test('broken keys and unknown encodings are refused', function (array $change) {
    expect(fn () => push()->turnOn(pushMember(), array_replace_recursive(phone(), $change)))->toThrow(ValidationException::class);
})->with([
    'short key' => [['keys' => ['p256dh' => 'abcd']]],
    'key not a point' => [['keys' => ['p256dh' => rtrim(strtr(base64_encode(str_repeat('a', 65)), '+/', '-_'), '=')]]],
    'key not text' => [['keys' => ['p256dh' => ['x']]]],
    'key with other characters' => [['keys' => ['p256dh' => str_repeat('<', 87)]]],
    'short secret' => [['keys' => ['auth' => 'abcd']]],
    'encoding' => [['encoding' => 'rot13']],
]);

test('turning the same phone on twice keeps one row', function () {
    $user = pushMember();
    push()->turnOn($user, phone());
    push()->turnOn($user, phone());

    expect(phonesOf($user))->toBe(['one']);
});

test('a phone saved for someone else moves to the new user', function () {
    [$ana, $ben] = [pushMember(), pushMember()];
    push()->turnOn($ana, phone());
    push()->turnOn($ben, phone());

    expect(phonesOf($ana))->toBe([])->and(phonesOf($ben))->toBe(['one'])->and(PushSubscription::count())->toBe(1);
});

test('the database itself refuses a second owner for one phone', function () {
    // What keeps two requests at the same moment safe: turnOn is one upsert on this unique index.
    push()->turnOn(pushMember(), phone());
    $row = PushSubscription::first()->getAttributes();
    unset($row['id']);

    expect(fn () => PushSubscription::query()->toBase()->insert($row))->toThrow(UniqueConstraintViolationException::class);
});

test('a person has 5 phones at most and the one turned on longest ago goes', function () {
    $user = pushMember();
    $other = pushMember();
    push()->turnOn($other, phone('theirs'));

    foreach (['a', 'b', 'c', 'd', 'e'] as $name) {
        push()->turnOn($user, phone($name));
        $this->travel(1)->minutes();
    }
    push()->turnOn($user, phone('a')); // used again, so "b" is the oldest now
    $this->travel(1)->minutes();
    push()->turnOn($user, phone('theirs')); // moved here with an older row

    expect(phonesOf($user))->toEqualCanonicalizing(['a', 'c', 'd', 'e', 'theirs'])->and(phonesOf($other))->toBe([]);
});

test('turning off forgets only an own phone', function () {
    [$ana, $ben] = [pushMember(), pushMember()];
    push()->turnOn($ana, phone('a1'));
    push()->turnOn($ana, phone('a2'));

    push()->turnOff($ben, phone('a1')['endpoint']);
    push()->turnOff($ana, 'https://fcm.googleapis.com/unknown');
    expect(phonesOf($ana))->toBe(['a1', 'a2']);

    push()->turnOff($ana, phone('a1')['endpoint']);
    expect(phonesOf($ana))->toBe(['a2']);

    push()->turnOffAll($ana);
    expect(phonesOf($ana))->toBe([]);
});

test('a bell message goes to every phone of its owner with the bell words and an own-site link', function () {
    [$ana, $ben] = [pushMember(), pushMember()];
    push()->turnOn($ana, phone('a1'));
    push()->turnOn($ana, phone('a2'));
    push()->turnOn($ben, phone('b1'));
    $note = pushNote($ana, ['starts_at' => '2027-01-09T17:30:00+08:00']);

    expect(push()->send($note))->toBe(2);

    expect(pushed()->map->url()->all())->toBe([phone('a1')['endpoint'], phone('a2')['endpoint']]);
    $sent = json_decode(pushed()[0]->body(), true);
    expect($sent['title'])->toBe('You are on audio.')
        ->and($sent['body'])->toBe('Duty: Sat, Jan 9, 5:30 PM')
        ->and($sent['data']['url'])->toBe('/notifications/'.$note->id.'/open')
        ->and($sent['tag'])->toBe($note->id)
        ->and($sent['lang'])->toBe('en')
        ->and(pushed()[0]->header('TTL'))->toBe(['86400'])
        ->and(pushed()[0]->header('Urgency'))->toBe(['normal']);
});

test('the words are in the owner\'s language and the old language comes back', function () {
    $user = pushMember();
    app(AccountSettings::class)->update($user, ['locale' => 'tl']);
    push()->turnOn($user, phone());

    push()->test($user, phone()['endpoint']);
    $sent = json_decode(pushed()[0]->body(), true);

    expect($sent['title'])->toBe(__('phone_push.test.title', locale: 'tl'))
        ->and($sent['title'])->not->toBe(__('phone_push.test.title', locale: 'en'))
        ->and($sent['lang'])->toBe('tl')
        ->and(app()->getLocale())->toBe('en');
});

test('long words stay small enough to send', function () {
    $user = pushMember();
    push()->turnOn($user, phone());

    expect(push()->send(pushNote($user, ['type' => 'join_application', 'message' => str_repeat('ñ', 3000), 'role' => str_repeat('漢', 3000)])))->toBe(1)
        ->and(strlen(pushed()[0]->body()))->toBeLessThan(2820);
});

test('phones the push service says are gone are removed', function (int $status) {
    Http::swap(new Factory(app('events')));
    pushReady($status);
    $user = pushMember();
    push()->turnOn($user, phone());

    expect(push()->send(pushNote($user)))->toBe(0)->and(phonesOf($user))->toBe([]);
})->with([404, 410]);

test('other answers keep the phone and never throw', function (int $status) {
    Http::swap(new Factory(app('events')));
    pushReady($status);
    $user = pushMember();
    push()->turnOn($user, phone());

    expect(push()->send(pushNote($user)))->toBe(0)->and(phonesOf($user))->toBe(['one']);
})->with([302, 400, 403, 413, 429, 500]);

test('one phone that cannot be reached does not stop the next one', function () {
    Http::swap(new Factory(app('events')));
    pushReady();
    Http::swap(new Factory(app('events')));
    Http::fake(fn ($request) => str_ends_with($request->url(), 'a1') ? throw new ConnectionException('timed out') : Http::response('', 201));
    $user = pushMember();
    push()->turnOn($user, phone('a1'));
    push()->turnOn($user, phone('a2'));

    expect(push()->send(pushNote($user)))->toBe(1)->and(phonesOf($user))->toBe(['a1', 'a2']);
});

test('the address is checked again before sending', function () {
    $user = pushMember();
    push()->turnOn($user, phone());
    PushSubscription::query()->update(['endpoint' => 'https://evil.test/x']);

    expect(push()->send(pushNote($user)))->toBe(0)->and(PushSubscription::count())->toBe(0);
    Http::assertNothingSent();
});

test('read messages, ownerless messages and messages without words are not sent', function () {
    $user = pushMember();
    push()->turnOn($user, phone());

    expect(push()->send(pushNote($user, with: ['read_at' => now()])))->toBe(0)
        ->and(push()->send(pushNote($user, ['message' => ''])))->toBe(0);

    $note = pushNote($user);
    $note->forceFill(['notifiable_id' => 999999])->save();
    expect(push()->send($note->fresh()))->toBe(0);
    Http::assertNothingSent();
});

test('a duty reminder lives until the duty starts and is dropped after that', function (string $type) {
    $user = pushMember();
    push()->turnOn($user, phone());
    $this->freezeSecond();
    $note = pushNote($user, ['type' => $type, 'starts_at' => now()->addHours(2)->toIso8601String()]);

    expect(push()->send($note))->toBe(1)
        ->and(pushed()[0]->header('TTL'))->toBe(['7200'])
        ->and(pushed()[0]->header('Urgency'))->toBe(['high']);

    $this->travel(2)->hours();
    expect(push()->send($note))->toBe(0)->and(pushed())->toHaveCount(1);
})->with(['duty_reminder_soon', 'duty_reminder_day']);

test('the test message goes to the caller\'s own phone only', function () {
    [$ana, $ben] = [pushMember(), pushMember()];
    push()->turnOn($ana, phone('a1'));
    push()->turnOn($ana, phone('a2'));

    expect(push()->test($ben, phone('a1')['endpoint']))->toBeFalse();
    Http::assertNothingSent();

    expect(push()->test($ana, phone('a2')['endpoint']))->toBeTrue()
        ->and(pushed()->map->url()->all())->toBe([phone('a2')['endpoint']]);
});

test('missing or wrong keys turn the whole feature off', function (?string $public, ?string $private) {
    $user = pushMember();
    push()->turnOn($user, phone());
    config(['webpush.vapid.public_key' => $public, 'webpush.vapid.private_key' => $private]);

    expect(push()->ready())->toBeFalse()
        ->and(push()->send(pushNote($user)))->toBe(0)
        ->and(push()->test($user, phone()['endpoint']))->toBeFalse()
        ->and(fn () => push()->turnOn($user, phone('two')))->toThrow(ValidationException::class);
    Http::assertNothingSent();
})->with([[null, null], ['', ''], ['abc', 'def'], [b64url("\x04".str_repeat('a', 64)), null]]);

test('any password change turns off all phones and a deleted account takes its phones along', function () {
    $user = pushMember();
    $other = pushMember();
    push()->turnOn($user, phone('a1'));
    push()->turnOn($user, phone('a2'));
    push()->turnOn($other, phone('b1'));

    $user->update(['name' => 'New name']);
    expect(phonesOf($user))->toHaveCount(2);

    $user->update(['password' => 'Another-pass-123']);
    expect(phonesOf($user))->toBe([]);

    push()->turnOn($user, phone('a1'));
    User::find($user->id)->delete();
    expect(PushSubscription::pluck('endpoint')->all())->toBe([phone('b1')['endpoint']]);
});
