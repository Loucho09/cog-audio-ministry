<?php

use App\Models\User;
use App\Support\Input;
use Illuminate\Support\Facades\RateLimiter;

// Login page in the homepage's immersive look (layouts/guest-immersive). Behaviour must match the old login page.

test('login shows the immersive panel, wordmark, verse and join link', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('class="imm-html"', false)
        ->assertSee('data-imm-dust', false)
        ->assertSee('id="page-title"', false)
        ->assertSee('Welcome back')
        ->assertSee('Log in to see your duties, schedule, and announcements.')
        ->assertSee('Members area')
        ->assertSee(config('ministry.scripture.login.text'))
        ->assertSee('Not a member yet?')
        ->assertSee('href="'.route('join.create').'"', false)
        ->assertSee('Apply to join the team')
        ->assertSee(config('ministry.name'))
        ->assertSee(config('ministry.subheader'));
});

test('login links to the app page, hidden inside the apps', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('<span class="imm-login-app" data-app-hide><a href="'.route('app.get').'">Get the app</a></span>', false);
});

test('login keeps its form behaviour', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('action="'.route('login').'"', false)
        ->assertSee('data-submit-guard', false)
        ->assertSee('autocomplete="username"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('autofocus', false)
        ->assertSee('name="remember"', false)
        ->assertSee('href="'.route('password.request').'"', false)
        ->assertSee('id="caps-lock-warning"', false)
        ->assertSee('aria-live="polite"', false)
        ->assertSee('Signing in…')
        ->assertDontSee('aria-invalid="true"', false)
        ->assertDontSee('role="alert"', false);
});

test('login shows a session status message', function () {
    $this->withSession(['status' => 'Your password has been reset.'])
        ->get('/login')
        ->assertSee('role="status"', false)
        ->assertSee('Your password has been reset.');
});

test('login shows email errors under the field', function () {
    $user = User::factory()->create();

    $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertRedirect('/login');

    $this->get('/login')
        ->assertSee(e(__('auth.failed')), false)
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('aria-describedby="email-error"', false)
        ->assertSee('id="email-error"', false)
        ->assertDontSee('role="alert"', false);
});

test('login shows password errors under the password field', function () {
    $this->from('/login')->post('/login', ['email' => 'someone@example.com', 'password' => ''])
        ->assertRedirect('/login');

    $this->get('/login')
        ->assertSee('id="password-error"', false)
        ->assertDontSee('id="email-error"', false);
});

test('login shows the throttle message as an alert with a countdown, not under the email field', function () {
    $user = User::factory()->create();
    $key = Input::loginThrottleKey($user->email, '127.0.0.1');
    for ($i = 0; $i < 5; $i++) {
        RateLimiter::hit($key, 60);
    }

    $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/login');

    $this->get('/login')
        ->assertSee('role="alert"', false)
        ->assertSee('Too many tries. Please wait')
        ->assertSee('x-data="{ remaining: ', false)
        ->assertSee('Time left:')
        ->assertDontSee('id="email-error"', false)
        ->assertDontSee('aria-invalid="true"', false);
    $this->assertGuest();
});

test('other auth pages keep the plain layout', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertDontSee('imm-html', false)
        ->assertDontSee('data-imm-dust', false)
        ->assertSee('Back to homepage');
});

it('gives the login password field its motion line, and the failed-login slide only after a wrong password', function () {
    $this->get('/login')->assertOk()
        ->assertSee('data-pw-motion', false)
        ->assertSee('class="imm-pw-line" aria-hidden="true"', false)
        ->assertDontSee('data-pw-failed', false);

    $user = User::factory()->create();
    $this->from('/login')->followingRedirects()
        ->post('/login', ['email' => $user->email, 'password' => 'not-the-password'])
        ->assertSee("That email or password isn't right")
        ->assertSee('data-pw-failed', false);
});

it('keeps the reset password fields without the login motion', function () {
    $this->get(route('password.reset', ['token' => 'abc', 'email' => 'a@example.com']))->assertOk()
        ->assertDontSee('data-pw-motion', false);
});
