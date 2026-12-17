<?php

use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

// Forgot / reset password pages in the immersive login style, and the shared favicon tags.

it('shows the forgot password page in the immersive style', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('class="imm imm-login"', false)
        ->assertSee('Forgot your password?')
        ->assertSee('Send reset link')
        ->assertSee('Back to log in')
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('autocomplete="username"', false)
        ->assertSee('data-submit-guard', false)
        ->assertDontSee('Check your email');
});

it('shows the success state after a reset link is requested', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect(route('password.request'));

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('role="status"', false)
        ->assertSee('Check your email')
        ->assertSee('If that email is registered, we sent a link to reset the password.')
        ->assertSee('Send again')
        ->assertSee('name="email"', false);
});

it('wires email errors to the field on the forgot password page', function () {
    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'not-an-email'])
        ->assertRedirect(route('password.request'));

    $this->get(route('password.request'))
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('aria-describedby="email-error"', false)
        ->assertSee('id="email-error"', false);
});

it('shows the reset password page in the immersive style', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee('class="imm imm-login"', false)
        ->assertSee('Choose a new password')
        ->assertSee('Save new password')
        ->assertSee('Back to log in')
        ->assertSee('name="token" value="'.$token.'"', false)
        ->assertSee('value="'.$user->email.'"', false)
        ->assertSee('name="password_confirmation"', false)
        ->assertSee('id="password-caps"', false)
        ->assertSee('id="password_confirmation-caps"', false)
        ->assertSee('aria-describedby="password-hint"', false);
});

it('includes the favicon tags on the auth pages', function (string $url) {
    $this->get($url)
        ->assertOk()
        ->assertSee('href="'.asset('favicon-32.png').'"', false)
        ->assertSee('href="'.asset('favicon.ico').'"', false)
        ->assertSee('rel="apple-touch-icon"', false);
})->with([
    'login' => '/login',
    'forgot password' => '/forgot-password',
    'reset password' => '/reset-password/abc?email=x@example.test',
]);

it('includes the favicon tags on the plain guest layout', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertSee('href="'.asset('favicon-32.png').'"', false);
});

test('set password page shows the strength curve on the new password only', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $html = $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee('class="imm-pw-strength"', false)
        ->assertSee('id="pw-strength-text"', false)
        ->getContent();

    expect(substr_count($html, 'class="imm-pw-strength"'))->toBe(1);
});

test('set password page turns on the password motion for the new password only', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $html = $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee('x-bind:data-level="level"', false)
        ->assertDontSee('data-pw-failed', false)
        ->getContent();

    expect(substr_count($html, 'data-pw-motion'))->toBe(1)
        ->and(substr_count($html, 'class="imm-pw-line" aria-hidden="true"'))->toBe(1);
});

test('a rejected new password plays the slide-off and still keeps the form fields', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'short',
            'password_confirmation' => 'short',
        ])
        ->assertSessionHasErrors('password');

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee('data-pw-failed', false)
        ->assertSee('name="password"', false)
        ->assertSee('name="password_confirmation"', false)
        ->assertSee('name="token"', false);
});
