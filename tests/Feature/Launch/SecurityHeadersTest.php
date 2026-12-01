<?php

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('sends security headers and no HSTS outside production', function () {
    $this->get('/join')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()')
        ->assertHeaderMissing('Strict-Transport-Security');
});

it('sends HSTS in production over https', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('https://localhost/join')->assertHeader('Strict-Transport-Security');
});

it('seeds demo users outside production', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBeGreaterThan(0);
});

it('does not seed demo data in production without SEED_DEMO', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['ministry.seed_demo' => false]);

    $this->artisan('db:seed', ['--force' => true]);

    expect(User::count())->toBe(0)
        ->and(Branch::count())->toBeGreaterThan(0);
});

it('seeds demo data in production only with SEED_DEMO', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['ministry.seed_demo' => true]);

    $this->artisan('db:seed', ['--force' => true]);

    expect(User::count())->toBeGreaterThan(0);
});
