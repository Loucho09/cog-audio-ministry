<?php

use App\Models\AlarmPhone;
use App\Models\Branch;
use App\Models\User;
use App\Support\AlarmBrowser;
use App\Support\ThisPhone;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/../../Support/duty-alarm.php';
require_once __DIR__.'/../../Support/phone-push.php';

/** The session ends by itself, like after two hours: nobody signed out. The browser keeps its cookies. */
function sessionEnds(): void
{
    auth()->forgetGuards();
    test()->flushSession();
    cookie()->flushQueuedCookies(); // the test keeps one cookie jar for all requests
}

test('the page asks first, and only the button connects', function () {
    $user = alarmMember(['name' => 'Ana Reyes']);

    $this->actingAs($user)->get(route('alarm.connect', ['challenge' => challengeFor()]))->assertOk()
        ->assertSee('Connect this phone?')->assertSee('You are signed in as Ana Reyes')
        ->assertSee('name="challenge" value="'.challengeFor().'"', false)
        ->assertDontSee('intent:', false)
        ->assertCookieMissing(AlarmBrowser::COOKIE);
    expect(AlarmPhone::count())->toBe(0);
});

test('members and admins can connect a phone and get its key', function (string $role) {
    $user = match ($role) {
        'member' => alarmMember(),
        'branch-admin' => User::factory()->branchAdmin(Branch::factory()->create())->create(),
        'super-admin' => User::factory()->superAdmin()->create(),
    };

    $key = connectOverHttp($user);
    expect($key)->toMatch('/\A[A-Za-z0-9]{64}\z/')->and(askDuties($key))->toBe(200)->and(phonesCount($user))->toBe(1);
})->with(['member', 'branch-admin', 'super-admin']);

test('the page with the code is never kept, and the code is only in the link', function () {
    $response = $this->actingAs(alarmMember())->post(route('alarm.connect.store'), ['challenge' => challengeFor()])->assertOk()->assertSee('Open COG Audio');

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    expect(preg_match_all('/code=([A-Za-z0-9]{40})/', $response->getContent(), $found))->toBe(1);
    expect($response->getContent())->toContain('referrerpolicy="no-referrer"')
        ->and(json_encode(session()->all()))->not->toContain($found[1][0])
        ->and((string) $response->headers)->not->toContain($found[1][0]);
});

test('the browser cookie is encrypted, httpOnly and long-lived', function () {
    $response = $this->actingAs(alarmMember())->post(route('alarm.connect.store'), ['challenge' => challengeFor()]);
    $cookie = $response->getCookie(AlarmBrowser::COOKIE, decrypt: false);
    $id = $response->getCookie(AlarmBrowser::COOKIE)->getValue();

    expect($cookie->isHttpOnly())->toBeTrue()->and($cookie->getSameSite())->toBe('lax')
        ->and($cookie->getValue())->not->toContain($id)
        ->and($cookie->getExpiresTime())->toBeGreaterThan(now()->addDays(399)->getTimestamp())
        ->and(AlarmPhone::sole()->getAttributes()['browser_hash'])->toBe(hash('sha256', $id));
});

test('without a good challenge the page says to open it from the app', function (mixed $challenge) {
    $this->actingAs(alarmMember())->get(route('alarm.connect', ['challenge' => $challenge]))->assertOk()
        ->assertSee('Open this from the app')->assertDontSee('<form method="POST" action="'.route('alarm.connect.store'), false);
    $this->post(route('alarm.connect.store'), ['challenge' => $challenge])->assertUnprocessable()->assertSee('Open this from the app')->assertCookieMissing(AlarmBrowser::COOKIE);
    expect(AlarmPhone::count())->toBe(0);
})->with(['missing' => null, 'short' => 'abc', 'a list' => [[str_repeat('a', 43)]], 'html' => '"><script>']);

test('the pages speak the member\'s language', function () {
    $user = alarmMember();
    $user->forceFill(['locale' => 'tl'])->save();

    $this->actingAs($user)->get(route('alarm.connect', ['challenge' => challengeFor()]))->assertSee('Ikonekta ang phone na ito?');
    $this->get(route('alarm.connect'))->assertSee('Buksan ito mula sa app');
    $this->post(route('alarm.connect.store'), ['challenge' => challengeFor()])->assertSee('Isang hakbang na lang');
});

test('a name that ends with a dot does not get a second one', function (string $locale, string $line) {
    $user = alarmMember(['name' => 'Rey Cruz Jr.']);
    $user->forceFill(['locale' => $locale])->save();

    $this->actingAs($user)->get(route('alarm.connect', ['challenge' => challengeFor()]))->assertSee($line)->assertDontSee('Jr..');
})->with([['en', 'You are signed in as Rey Cruz Jr.'], ['tl', 'Naka-sign in ka bilang Rey Cruz Jr.']]);

test('the page with the code has a way home, and the link knows where to go after the app', function () {
    $this->actingAs(alarmMember())->post(route('alarm.connect.store'), ['challenge' => challengeFor()])
        ->assertSee('data-leave-to="'.route('dashboard').'"', false)
        ->assertSee('<a href="'.route('dashboard').'" class="ov-link ov-more">Go to home</a>', false);
});

test('a guest signs in first and then comes back to the question', function () {
    $user = alarmMember();
    $page = route('alarm.connect', ['challenge' => challengeFor()]);

    $this->post(route('alarm.connect.store'), ['challenge' => challengeFor()])->assertRedirect(route('login'));
    $this->get($page)->assertRedirect(route('login'));
    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect($page);
    expect(AlarmPhone::count())->toBe(0);
});

test('someone with an unconfirmed email cannot connect', function () {
    $this->actingAs(User::factory()->member(Branch::factory()->create())->unverified()->create());

    $this->get(route('alarm.connect', ['challenge' => challengeFor()]))->assertRedirect(route('verification.notice'));
    $this->post(route('alarm.connect.store'), ['challenge' => challengeFor()])->assertRedirect(route('verification.notice'));
    expect(AlarmPhone::count())->toBe(0);
});

test('the secure-your-account gate comes first', function (array $with) {
    $this->actingAs(alarmMember($with));

    $this->get(route('alarm.connect', ['challenge' => challengeFor()]))->assertRedirect(route('security.setup'));
    $this->post(route('alarm.connect.store'), ['challenge' => challengeFor()])->assertRedirect(route('security.setup'));
    expect(AlarmPhone::count())->toBe(0);
})->with([
    'temporary password' => [['must_change_password' => true]],
    'no recovery email' => [['recovery_email' => null, 'recovery_email_verified_at' => null]],
]);

test('connecting needs the CSRF token', function () {
    csrfOn();
    $this->actingAs(alarmMember())->post(route('alarm.connect.store'), ['challenge' => challengeFor()])->assertStatus(419);
    expect(AlarmPhone::count())->toBe(0);

    $this->withSession(['_token' => 'token'])->post(route('alarm.connect.store'), ['challenge' => challengeFor(), '_token' => 'token'])->assertOk();
});

test('connecting is throttled for each person', function () {
    $this->actingAs(alarmMember());
    foreach (range(1, 10) as $ignored) {
        $this->post(route('alarm.connect.store'), ['challenge' => challengeFor()])->assertOk();
    }
    $this->post(route('alarm.connect.store'), ['challenge' => challengeFor()])->assertTooManyRequests();
    $this->actingAs(alarmMember())->post(route('alarm.connect.store'), ['challenge' => challengeFor()])->assertOk();
});

test('signing out removes this phone and leaves the other one', function () {
    $user = alarmMember();
    $other = connectPhone($user, 'other');
    $key = connectOverHttp($user);

    $this->post(route('logout'))->assertRedirect('/')->assertCookieExpired(AlarmBrowser::COOKIE);
    $this->assertGuest();
    expect(askDuties($key))->toBe(401)->and(askDuties($other))->toBe(200);
});

test('signing out of the admin panel removes it too', function () {
    $key = connectOverHttp(User::factory()->superAdmin()->create());

    $this->post(route('filament.admin.auth.logout'))->assertRedirect();
    $this->assertGuest();
    expect(askDuties($key))->toBe(401);
});

test('signing out cancels a code that was not used yet', function () {
    $code = sayYes(alarmMember());
    $this->post(route('logout'));

    $this->postJson('/app/pair', ['code' => $code, 'verifier' => verifierOf()])->assertUnprocessable();
});

test('when the session ended by itself, only the same person signing in again keeps the phone', function () {
    $ana = alarmMember();
    $ben = alarmMember();
    $key = connectOverHttp($ana);

    sessionEnds();
    $this->post(route('login'), ['email' => $ana->email, 'password' => 'password'])->assertRedirect()->assertCookie(AlarmBrowser::COOKIE);
    $this->assertAuthenticatedAs($ana);
    expect(askDuties($key))->toBe(200);

    sessionEnds();
    $this->post(route('login'), ['email' => $ben->email, 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($ben);
    expect(askDuties($key))->toBe(401)->and(AlarmPhone::count())->toBe(0);
});

test('another person signing in cancels a code that was not used yet', function () {
    $code = sayYes(alarmMember());
    sessionEnds();
    $this->post(route('login'), ['email' => alarmMember()->email, 'password' => 'password']);

    $this->postJson('/app/pair', ['code' => $code, 'verifier' => verifierOf()])->assertUnprocessable();
});

test('a new password removes all phones and codes', function () {
    $user = alarmMember();
    $other = connectPhone($user, 'other');
    $key = connectOverHttp($user);
    $code = alarm()->startPairing($user, challengeFor(), 'third');

    $this->actingAs($user)->put(route('password.update'), ['current_password' => 'password', 'password' => 'Brand-new-pass-1', 'password_confirmation' => 'Brand-new-pass-1'])->assertSessionHasNoErrors();
    expect(askDuties($key))->toBe(401)->and(askDuties($other))->toBe(401);
    $this->postJson('/app/pair', ['code' => $code, 'verifier' => verifierOf()])->assertUnprocessable();

    $again = connectPhone($user);
    sessionEnds();
    $this->post(route('password.store'), ['token' => Password::createToken($user), 'email' => $user->email, 'password' => 'Brand-new-pass-2', 'password_confirmation' => 'Brand-new-pass-2'])->assertSessionHasNoErrors();
    expect(askDuties($again))->toBe(401);
});

test('a new name keeps the phones, and deleting the account removes them', function () {
    $user = alarmMember();
    $key = connectOverHttp($user);
    $user->update(['name' => 'New Name']);
    expect(askDuties($key))->toBe(200);

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');
    expect(User::find($user->id))->toBeNull()->and(AlarmPhone::count())->toBe(0)->and(askDuties($key))->toBe(401);

    $other = alarmMember();
    connectPhone($other);
    $other->delete();
    expect(AlarmPhone::count())->toBe(0);
});

test('trouble with the alarm never stops signing in, signing out, a new password or phone messages', function () {
    Exceptions::fake();
    pushReady();
    $user = alarmMember();
    push()->turnOn($user, phone());
    connectOverHttp($user);
    $this->withCookie(ThisPhone::COOKIE, phone()['endpoint']);
    Schema::drop('alarm_phones');

    $this->post(route('logout'))->assertRedirect('/');
    $this->assertGuest();
    expect(phonesOf($user))->toBe([]);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($user);

    push()->turnOn($user, phone());
    $user->update(['password' => 'Brand-new-pass-1']);
    expect(phonesOf($user))->toBe([]);
});

test('trouble with phone messages never keeps the alarm on', function () {
    Exceptions::fake();
    pushReady();
    $user = alarmMember();
    $key = connectOverHttp($user);
    $this->withCookie(ThisPhone::COOKIE, phone()['endpoint']);
    Schema::drop('push_subscriptions');

    $this->post(route('logout'))->assertRedirect('/');
    $this->assertGuest();
    expect(askDuties($key))->toBe(401);

    connectPhone($user);
    rescue(fn () => $user->update(['password' => 'Brand-new-pass-1']));
    expect(phonesCount($user))->toBe(0);
});

test('the alarm and phone messages turn off separately', function () {
    pushReady();
    $user = alarmMember();
    push()->turnOn($user, phone());
    $key = connectOverHttp($user);

    $this->withCookie(ThisPhone::COOKIE, phone()['endpoint'])->actingAs($user)->deleteJson(route('phone-push.destroy'), phone())->assertOk();
    expect(askDuties($key))->toBe(200);

    push()->turnOn($user, phone());
    $this->deleteJson('/app/phone', [], ['Authorization' => 'Bearer '.$key])->assertOk();
    expect(phonesOf($user))->toBe(['one']);
});

test('the iPhone app gets a cogaudio:// link, every other browser the Android link', function (string $agent, string $start) {
    $response = $this->actingAs(alarmMember())->withHeader('User-Agent', $agent)
        ->post(route('alarm.connect.store'), ['challenge' => challengeFor()])->assertOk();

    expect(preg_match('/href="([^"]*code=[A-Za-z0-9]{40}[^"]*)"/', $response->getContent(), $link))->toBe(1)
        ->and(html_entity_decode($link[1]))->toStartWith($start);
})->with([
    'iPhone app' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 26_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 COGAudioApp-iOS/1', 'cogaudio://connect?code='],
    'Android app' => ['Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/143.0.0.0 Mobile Safari/537.36', 'intent://connect?code='],
    'iPhone Safari' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Version/18.0 Mobile/15E148 Safari/604.1', 'intent://connect?code='],
]);
