<?php

use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

// The forced change happens on the "Secure your account" page (brain/Features/recovery-email.md).
beforeEach(fn () => Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]));

function tempUser(): User
{
    return User::factory()->member(Branch::factory()->create())->create([
        'password' => Hash::make('temp-Pass-123'),
        'must_change_password' => true,
    ]);
}

it('explains why a new password is needed and shows the rules before typing', function () {
    $this->actingAs(tempUser())->get(route('security.setup'))
        ->assertOk()
        ->assertSee('For your safety, please set your own password before you start.')
        ->assertSee(__('security.password.rules', ['min' => 10]));
});

it('shows plain errors on the forced change screen', function () {
    $this->actingAs(tempUser())->from(route('security.setup'))
        ->post(route('security.setup.password'), [
            'current_password' => 'wrong-one',
            'password' => 'short',
            'password_confirmation' => 'other',
        ])
        ->assertSessionHasErrors([
            'current_password' => "That temporary password isn't right. Please check and try again.",
            'password' => "The two passwords don't match yet. Please type the same one again.",
        ]);
});

it('says the new password must differ, in plain words', function () {
    $this->actingAs(tempUser())->from(route('security.setup'))
        ->post(route('security.setup.password'), [
            'current_password' => 'temp-Pass-123',
            'password' => 'temp-Pass-123',
            'password_confirmation' => 'temp-Pass-123',
        ])
        ->assertSessionHasErrors(['password' => 'Your new password must be different from the temporary one.']);
});

it('uses one friendly message for a wrong password and an unknown email', function () {
    User::factory()->create(['email' => 'real@example.test', 'password' => Hash::make('Right-pass-123')]);
    RateLimiter::clear('real@example.test|127.0.0.1');

    $wrong = $this->post('/login', ['email' => 'real@example.test', 'password' => 'nope'])->assertSessionHasErrors('email');
    $unknown = $this->post('/login', ['email' => 'ghost@example.test', 'password' => 'nope'])->assertSessionHasErrors('email');

    $message = "That email or password isn't right. Please check and try again.";
    expect(session('errors')->first('email'))->toBe($message);
    $wrong->assertSessionHasErrors(['email' => $message]);
});

it('gives a friendly throttle message', function () {
    $key = Str::transliterate(Str::lower('slow@example.test').'|127.0.0.1');
    RateLimiter::clear($key);
    for ($i = 0; $i < 5; $i++) {
        RateLimiter::hit($key);
    }

    $this->post('/login', ['email' => 'slow@example.test', 'password' => 'nope'])->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toStartWith('Too many tries. Please wait ');
    RateLimiter::clear($key);
});

it('uses plain words on forgot password and the set-password page', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee("Type the email on your account and we'll send you a link to choose a new one.")
        ->assertSee('Send reset link');

    $this->get(route('password.reset', ['token' => 'abc', 'email' => 'x@example.test']))
        ->assertOk()
        ->assertSee('Choose your own password so only you can log in.')
        ->assertSee('At least 10 characters, with letters and numbers.');
});

it('has plain words for the skill, event and gear forms', function () {
    foreach (['skill_name', 'skill_about', 'event_spots', 'event_how_many', 'gear_name', 'gear_location'] as $key) {
        expect(__('terms.admin_form.'.$key))->not->toBe('terms.admin_form.'.$key);
    }
});

dataset('weak_passwords', [
    'too short' => ['Ab1', 'Make your password at least 10 characters long.'],
    'no number' => ['abcdefghijkl', 'Add at least one number to your password.'],
    'no letters' => ['1234567890123', 'Add at least one letter to your password.'],
]);

// The setup page also asks for capital and small letters (stricter than set-password).
dataset('weak_setup_passwords', [
    'too short' => ['Ab1', 'Make your password at least 10 characters long.'],
    'no number' => ['abcdefghijkL', 'Add at least one number to your password.'],
    'no letters' => ['1234567890123', 'Use at least one capital letter and one small letter.'],
]);

it('gives plain weak-password messages on the forced change screen', function (string $password, string $message) {
    $this->actingAs(tempUser())->from(route('security.setup'))
        ->post(route('security.setup.password'), [
            'current_password' => 'temp-Pass-123',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertSessionHasErrors(['password' => $message]);
})->with('weak_setup_passwords');

it('gives plain weak-password messages on set-password', function (string $password, string $message) {
    $this->post('/reset-password', [
        'token' => 'abc',
        'email' => 'x@example.test',
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertSessionHasErrors(['password' => $message]);
})->with('weak_passwords');

it('gives plain weak-password messages on the profile password form', function (string $password, string $message) {
    $user = User::factory()->member(Branch::factory()->create())->create(['password' => Hash::make('Right-pass-123')]);

    $this->actingAs($user)->from('/profile')
        ->put(route('password.update'), [
            'current_password' => 'Right-pass-123',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertSessionHasErrorsIn('updatePassword', ['password' => $message]);
})->with('weak_passwords');
