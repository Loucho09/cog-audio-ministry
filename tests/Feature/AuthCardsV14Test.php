<?php

use App\Models\User;

// Confirm password and verify email in the immersive guest panel with pill buttons.

test('confirm password renders the panel with a pill button and show/hide password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/confirm-password')->assertOk()
        ->assertSee('imm-login-panel', false)
        ->assertSee('action="'.route('password.confirm').'"', false)
        ->assertSee('imm-login-submit', false)
        ->assertSee('aria-controls="password"', false)
        ->assertSee('name="password"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('Confirm');
});

test('verify email renders the panel with resend and log out pills', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email')->assertOk()
        ->assertSee('imm-login-panel', false)
        ->assertSee('action="'.route('verification.send').'"', false)
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee('Resend Verification Email')
        ->assertSee('Log Out');

    expect($response->getContent())->toContain('imm-login-submit')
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
