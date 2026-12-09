<?php

use App\Models\Branch;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\AccountSecurity;

// Break-glass for the admin recovery-email gate: console only, time-limited, logged.

function lockedAdmin(): User
{
    return User::factory()->branchAdmin(Branch::factory()->create())->withoutRecoveryEmail()->create(['email' => 'admin@example.org']);
}

it('lets a locked-out admin into /admin for the given hours, then asks again', function () {
    $admin = lockedAdmin();
    expect(app(AccountSecurity::class)->nextStep($admin))->toBe('recovery');

    $this->artisan('ministry:recovery-grace', ['email' => 'admin@example.org', '--hours' => 2])->assertSuccessful();

    expect(app(AccountSecurity::class)->nextStep($admin->fresh()))->toBeNull();
    $this->actingAs($admin)->get('/admin')->assertOk();

    $this->travel(121)->minutes();

    expect(app(AccountSecurity::class)->nextStep($admin->fresh()))->toBe('recovery');
    $this->actingAs($admin)->get('/admin')->assertRedirect(route('security.setup'));
});

it('logs every pass as a security event', function () {
    $admin = lockedAdmin();

    $this->artisan('ministry:recovery-grace', ['email' => 'admin@example.org'])->assertSuccessful();

    $event = SecurityEvent::where('user_id', $admin->id)->where('action', 'recovery_email.grace_granted')->sole();
    expect($event->meta['via'])->toBe('console');
});

it('does not skip a temporary password', function () {
    $admin = lockedAdmin();
    $admin->forceFill(['must_change_password' => true])->save();

    $this->artisan('ministry:recovery-grace', ['email' => 'admin@example.org'])->assertSuccessful();

    expect(app(AccountSecurity::class)->nextStep($admin->fresh()))->toBe('password');
});

it('refuses members, unknown emails and out-of-range hours', function () {
    User::factory()->member(Branch::factory()->create())->withoutRecoveryEmail()->create(['email' => 'member@example.org']);
    lockedAdmin();

    $this->artisan('ministry:recovery-grace', ['email' => 'member@example.org'])->assertFailed();
    $this->artisan('ministry:recovery-grace', ['email' => 'nobody@example.org'])->assertFailed();
    $this->artisan('ministry:recovery-grace', ['email' => 'admin@example.org', '--hours' => 0])->assertFailed();
    $this->artisan('ministry:recovery-grace', ['email' => 'admin@example.org', '--hours' => 73])->assertFailed();

    expect(SecurityEvent::where('action', 'recovery_email.grace_granted')->count())->toBe(0);
});

it('has no web route that grants the pass', function () {
    $routes = collect(app('router')->getRoutes()->getRoutes())->map(fn ($r) => $r->getActionName());

    expect($routes->filter(fn ($a) => str_contains($a, 'Grace'))->all())->toBe([]);
});
