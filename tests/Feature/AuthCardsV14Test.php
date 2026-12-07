<?php

use App\Models\User;

// V14 S4e (brain/Decisions/app-redesign-v14-mix.md): confirm password and verify email in the guest auth card with app pills.

test('confirm password renders the auth card with a pill button and show/hide password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/confirm-password')->assertOk()
        ->assertSee('rounded-console border border-text/15 bg-surface', false)
        ->assertSee('action="'.route('password.confirm').'"', false)
        ->assertSee('rounded-full', false)
        ->assertSee('aria-controls="password"', false)
        ->assertSee('name="password"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('Confirm');
});

test('verify email renders the auth card with resend and log out pills', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email')->assertOk()
        ->assertSee('rounded-console border border-text/15 bg-surface', false)
        ->assertSee('action="'.route('verification.send').'"', false)
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee('Resend Verification Email')
        ->assertSee('Log Out');

    expect(substr_count($response->getContent(), 'rounded-full'))->toBeGreaterThanOrEqual(2)
        ->and(substr_count($response->getContent(), 'name="_token"'))->toBeGreaterThanOrEqual(2);
});

test('verify email shows the sent status after a resend', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->withSession(['status' => 'verification-link-sent'])->get('/verify-email')->assertOk()
        ->assertSee('A new verification link has been sent');
});

test('guests are sent to login from both pages', function (string $path) {
    $this->get($path)->assertRedirect(route('login'));
})->with(['/confirm-password', '/verify-email']);
