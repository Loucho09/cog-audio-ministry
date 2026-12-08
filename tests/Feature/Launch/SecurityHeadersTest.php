<?php

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Production requests set Symfony's trusted hosts, a static that outlives the test: reset it so later tests are not 400s.
afterEach(fn () => Request::setTrustedHosts([]));

it('sends security headers and no HSTS outside production', function () {
    $this->get('/join')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()')
        ->assertHeaderMissing('Strict-Transport-Security');
});

it('sends HSTS in production over https', function () {
    // In production only the APP_URL host is trusted (trustHosts in bootstrap/app.php); pin it so .env cannot break this.
    app()->detectEnvironment(fn () => 'production');
    config(['app.url' => 'https://cog-audio.test']);

    $this->get('https://cog-audio.test/join')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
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

it('can re-run db:seed in production without duplicating churches or adding users', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['ministry.seed_demo' => false]);

    $this->artisan('db:seed', ['--force' => true]);
    Branch::where('slug', 'trece')->update(['address' => 'Edited by an admin']);
    $this->artisan('db:seed', ['--force' => true]);

    expect(Branch::count())->toBe(4)
        ->and(Branch::where('is_main', true)->count())->toBe(1)
        ->and(Branch::where('slug', 'trece')->value('address'))->toBe('Edited by an admin')
        ->and(User::count())->toBe(0);
});

it('seeds demo data in production only with SEED_DEMO', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['ministry.seed_demo' => true]);

    $this->artisan('db:seed', ['--force' => true]);

    expect(User::count())->toBeGreaterThan(0);
});

it('trusts configured proxies for the client IP', function () {
    TrustProxies::flushState();
    TrustProxies::at('*');
    Route::middleware('web')->get('/_ip', fn (Request $r) => $r->ip());

    $this->withHeaders(['X-Forwarded-For' => '203.0.113.7'])->get('/_ip')->assertSee('203.0.113.7');

    TrustProxies::flushState();
});

it('sends security headers on the admin panel login too', function () {
    $this->get('/admin/login')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});
