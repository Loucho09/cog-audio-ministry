<?php

use App\Models\Branch;
use App\Models\User;
use App\Support\ThisPhone;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use NotificationChannels\WebPush\PushSubscription;

require_once __DIR__.'/../../Support/phone-push.php';

beforeEach(fn () => pushReady());

/** Turns a phone on through the page's own route and keeps its cookie for the next requests, like a browser. */
function turnOnAs(User $user, string $name = 'one'): void
{
    $response = test()->actingAs($user)->postJson(route('phone-push.store'), phone($name))->assertOk()->assertExactJson(['on' => true]);
    test()->withCredentials()->withCookie(ThisPhone::COOKIE, $response->getCookie(ThisPhone::COOKIE)->getValue());
}

test('guests cannot use any of the routes', function () {
    $this->postJson(route('phone-push.store'), phone())->assertUnauthorized();
    $this->deleteJson(route('phone-push.destroy'), phone())->assertUnauthorized();
    $this->postJson(route('phone-push.test'), phone())->assertUnauthorized();
    expect(PushSubscription::count())->toBe(0);
});

test('members and admins can turn this phone on and off', function (string $role) {
    $user = match ($role) {
        'member' => pushMember(['recovery_email_skipped_at' => now()]),
        'branch-admin' => User::factory()->branchAdmin(Branch::factory()->create())->create(),
        'super-admin' => User::factory()->superAdmin()->create(),
    };

    turnOnAs($user);
    expect(phonesOf($user))->toBe(['one']);

    $this->deleteJson(route('phone-push.destroy'), phone())->assertOk()->assertExactJson(['on' => false])->assertCookieExpired(ThisPhone::COOKIE);
    expect(phonesOf($user))->toBe([]);
})->with(['member', 'branch-admin', 'super-admin']);

test('the cookie is encrypted, httpOnly and long-lived', function () {
    $cookie = collect($this->actingAs(pushMember())->postJson(route('phone-push.store'), phone())->headers->getCookies())->first(fn ($c) => $c->getName() === ThisPhone::COOKIE);

    expect($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax')
        ->and($cookie->getValue())->not->toContain('googleapis')
        ->and($cookie->getExpiresTime())->toBeGreaterThan(now()->addDays(399)->getTimestamp());

    $long = phone(str_pad('x', 980, 'y'));
    $cookie = collect($this->postJson(route('phone-push.store'), $long)->assertOk()->headers->getCookies())->first(fn ($c) => $c->getName() === ThisPhone::COOKIE);
    expect(strlen((string) $cookie))->toBeLessThan(4096);
});

test('a bad address gets a plain message and extra fields are ignored', function () {
    $user = pushMember();
    $other = pushMember();

    $this->actingAs($user)->postJson(route('phone-push.store'), phone(endpoint: 'https://evil.test/x'))
        ->assertUnprocessable()->assertJsonValidationErrors(['endpoint' => __('phone_push.failed')]);
    $this->postJson(route('phone-push.store'), phone() + ['subscribable_id' => $other->id, 'user_id' => $other->id])->assertOk();

    expect(phonesOf($user))->toBe(['one'])->and(phonesOf($other))->toBe([]);
});

test('nobody can turn off or test another person\'s phone', function () {
    $ana = pushMember();
    push()->turnOn($ana, phone());

    $this->actingAs(pushMember())->deleteJson(route('phone-push.destroy'), phone())->assertOk();
    $this->postJson(route('phone-push.test'), phone())->assertOk()->assertExactJson(['sent' => false, 'on' => false]);

    expect(phonesOf($ana))->toBe(['one']);
    Http::assertNothingSent();
});

test('a test message goes to this phone, and a dead phone is reported as off', function () {
    $user = pushMember();
    turnOnAs($user);
    $this->postJson(route('phone-push.test'), phone())->assertExactJson(['sent' => true, 'on' => true]);

    PushSubscription::query()->delete();
    $this->postJson(route('phone-push.test'), phone())->assertExactJson(['sent' => false, 'on' => false]);
    expect(pushed())->toHaveCount(1);
});

test('the routes are throttled', function () {
    $this->actingAs(pushMember());
    foreach (range(1, 5) as $ignored) {
        $this->postJson(route('phone-push.test'), phone())->assertOk();
    }
    $this->postJson(route('phone-push.test'), phone())->assertTooManyRequests();

    foreach (range(1, 10) as $ignored) {
        $this->postJson(route('phone-push.store'), phone())->assertOk();
    }
    $this->postJson(route('phone-push.store'), phone())->assertTooManyRequests();
    $this->deleteJson(route('phone-push.destroy'), phone())->assertTooManyRequests();
});

test('the secure-your-account gate still comes first', function () {
    $user = pushMember(['must_change_password' => true]);

    $this->actingAs($user)->postJson(route('phone-push.store'), phone())->assertForbidden();
    $this->get(route('notifications.open', pushNote($user)->id))->assertRedirect(route('security.setup'));
    expect(phonesOf($user))->toBe([]);
});

test('signing out turns this phone off without JavaScript and leaves the other phones on', function () {
    $user = pushMember();
    push()->turnOn($user, phone('other'));
    turnOnAs($user);

    $this->post(route('logout'))->assertRedirect('/')->assertCookieExpired(ThisPhone::COOKIE);
    $this->assertGuest();
    expect(phonesOf($user))->toBe(['other']);
});

test('signing out of the admin panel turns this phone off too', function () {
    $admin = User::factory()->superAdmin()->create();
    turnOnAs($admin);

    $this->post(route('filament.admin.auth.logout'))->assertRedirect();
    $this->assertGuest();
    expect(phonesOf($admin))->toBe([]);
});

test('the next person to sign out on a shared phone also turns it off for the one before', function () {
    $ana = pushMember();
    turnOnAs($ana);

    // Ana's session ended by itself, then Ben signed in on the same browser.
    $this->actingAs(pushMember())->post(route('logout'));
    expect(phonesOf($ana))->toBe([]);
});

test('sign-out works when push is broken or was never used', function () {
    Exceptions::fake();
    turnOnAs(pushMember());
    Schema::drop('push_subscriptions');
    $this->post(route('logout'))->assertRedirect('/');
    $this->assertGuest();

    $this->withCookie(ThisPhone::COOKIE, '')->actingAs(pushMember())->post(route('logout'))->assertRedirect('/');
    $this->assertGuest();
});

test('a new address for the same browser replaces the old one', function () {
    $user = pushMember();
    turnOnAs($user, 'old');
    turnOnAs($user, 'new');

    expect(phonesOf($user))->toBe(['new']);
});

test('settings password change and reset link turn off all phones', function () {
    $user = pushMember();
    turnOnAs($user);

    $this->put(route('password.update'), ['current_password' => 'password', 'password' => 'Brand-new-pass-1', 'password_confirmation' => 'Brand-new-pass-1'])->assertSessionHasNoErrors();
    expect(phonesOf($user))->toBe([]);

    push()->turnOn($user, phone());
    auth()->logout();
    $this->flushSession();
    $this->post(route('password.store'), ['token' => Password::createToken($user), 'email' => $user->email, 'password' => 'Brand-new-pass-2', 'password_confirmation' => 'Brand-new-pass-2'])->assertSessionHasNoErrors();
    expect(phonesOf($user))->toBe([]);
});

test('when a session ended by itself, only the same person signing in again keeps the phone on', function () {
    $ana = pushMember();
    $ben = pushMember();
    turnOnAs($ana);
    auth()->forgetGuards(); // the session is gone, nobody signed out
    $this->flushSession();

    $this->post(route('login'), ['email' => $ana->email, 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($ana);
    expect(phonesOf($ana))->toBe(['one']);

    auth()->forgetGuards();
    $this->flushSession();

    $this->post(route('login'), ['email' => $ben->email, 'password' => 'password'])->assertRedirect()->assertCookieExpired(ThisPhone::COOKIE);
    $this->assertAuthenticatedAs($ben);
    expect(phonesOf($ana))->toBe([])->and(phonesOf($ben))->toBe([]);
});
