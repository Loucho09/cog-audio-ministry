<?php

use App\Models\User;
use App\Notifications\QueuedResetPassword;
use App\Support\Input;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => Notification::fake());

const RESET_MESSAGE = 'If that email is registered, we sent a link to reset the password.';

it('sends the reset link to the sign-in email and the verified recovery email', function () {
    $user = User::factory()->withVerifiedRecoveryEmail('backup@example.org')->create(['email' => 'main@example.org']);

    $this->post('/forgot-password', ['email' => 'main@example.org'])->assertSessionHas('status', RESET_MESSAGE);

    Notification::assertSentTo($user, QueuedResetPassword::class);
    Notification::assertSentOnDemand(QueuedResetPassword::class, function (QueuedResetPassword $n, $c, AnonymousNotifiable $to) {
        $url = $n->toMail($to)->actionUrl;

        // The copy's link still names the account's sign-in email, so the reset form works.
        return $to->routes['mail'] === 'backup@example.org' && str_contains($url, 'email=main%40example.org');
    });
});

it('sends nothing to an unverified (pending) recovery email', function () {
    $user = User::factory()->withPendingRecoveryEmail('pending@example.org')->create(['email' => 'solo@example.org']);

    $this->post('/forgot-password', ['email' => 'solo@example.org'])->assertSessionHas('status', RESET_MESSAGE);

    Notification::assertSentTo($user, QueuedResetPassword::class);
    Notification::assertSentOnDemandTimes(QueuedResetPassword::class, 0);
});

it('the recovery email copy resets the password', function () {
    User::factory()->withVerifiedRecoveryEmail('backup@example.org')->create(['email' => 'main@example.org']);

    $this->post('/forgot-password', ['email' => 'main@example.org']);

    Notification::assertSentOnDemand(QueuedResetPassword::class, function (QueuedResetPassword $n) {
        $this->post('/reset-password', [
            'token' => $n->token, 'email' => $n->accountEmail,
            'password' => 'new-Password-123', 'password_confirmation' => 'new-Password-123',
        ])->assertSessionHasNoErrors();

        return true;
    });
});

it('gives the same message for an unknown email', function () {
    $this->post('/forgot-password', ['email' => 'nobody@example.org'])->assertSessionHas('status', RESET_MESSAGE);

    Notification::assertNothingSent();
});

it('sends at most 3 reset emails an hour per address, with the same answer and no 429', function () {
    $user = User::factory()->create(['email' => 'main@example.org']);

    foreach (range(1, 4) as $i) {
        // Past the broker's own 60-second throttle each time. Each real request is its own process; in a test the
        // app keeps earlier requests' terminating callbacks (the controller sends from one), so drop them first.
        $this->travel(2)->minutes();
        (fn () => $this->terminatingCallbacks = [])->call(app());
        $this->from('/forgot-password')->post('/forgot-password', ['email' => $i === 4 ? 'MAIN@example.org' : 'main@example.org'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', RESET_MESSAGE);
    }

    Notification::assertSentToTimes($user, QueuedResetPassword::class, 3);

    $this->travel(61)->minutes();
    (fn () => $this->terminatingCallbacks = [])->call(app());
    $this->post('/forgot-password', ['email' => 'main@example.org']);
    Notification::assertSentToTimes($user, QueuedResetPassword::class, 4);
});

it('puts accented and case variants of an address in the same reset-email bucket', function () {
    // MySQL's default collation finds the "juan@" account for "jüan@", so the limiter must not give variants fresh buckets.
    $key = Input::resetEmailThrottleKey('juan@example.org');

    foreach (['jüan@example.org', 'JÚAN@example.org', ' juañ@example.org ', 'Juán@Example.org'] as $variant) {
        expect(Input::resetEmailThrottleKey($variant))->toBe($key);
    }

    expect(Input::resetEmailThrottleKey(['juan@example.org']))->not->toBe($key);
});
