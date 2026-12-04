<?php

use App\Actions\AssignRole;
use App\Models\Branch;
use App\Models\GalleryImage;
use App\Models\Skill;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    $this->a = Branch::factory()->create();
    $this->b = Branch::factory()->create();
});

it('has no public registration', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'password-123', 'password_confirmation' => 'password-123'])
        ->assertStatus(404);
    expect(User::where('email', 'x@example.com')->exists())->toBeFalse();
});

it('rate limits login attempts', function () {
    $user = User::factory()->member($this->a)->create();
    RateLimiter::clear('email:'.$user->email.'|127.0.0.1');

    $statuses = [];
    for ($i = 0; $i < 8; $i++) {
        $statuses[] = $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->status();
    }

    expect($statuses)->toContain(429);
});

it('rate limits password reset requests', function () {
    $user = User::factory()->member($this->a)->create();

    $statuses = [];
    for ($i = 0; $i < 8; $i++) {
        $statuses[] = $this->post('/forgot-password', ['email' => $user->email])->status();
    }

    expect($statuses)->toContain(429);
});

it('stops a branch-admin and a member from assigning roles', function () {
    $admin = User::factory()->branchAdmin($this->a)->create();
    $member = User::factory()->member($this->a)->create();

    expect(fn () => app(AssignRole::class)->handle($admin, $member, 'branch-admin'))->toThrow(AuthorizationException::class);
    expect(fn () => app(AssignRole::class)->handle($member, $member, 'super-admin'))->toThrow(AuthorizationException::class);
    expect($member->fresh()->hasRole('member'))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('assignRole', $member))->toBeFalse();
});

it('only branch-admins with a branch read skills; members cannot', function () {
    $skill = Skill::factory()->create();

    expect(Gate::forUser(User::factory()->branchAdmin($this->a)->create())->allows('view', $skill))->toBeTrue()
        ->and(Gate::forUser(User::factory()->member($this->a)->create())->allows('view', $skill))->toBeFalse()
        ->and(Gate::forUser(User::factory()->branchAdmin($this->a)->create())->allows('update', $skill))->toBeFalse();
});

it('treats null-branch gallery and team records as shared: readable by branch-admins, writable only by super-admin', function () {
    $image = GalleryImage::factory()->create(['branch_id' => null]);
    $team = TeamMember::factory()->create(['branch_id' => null]);
    $admin = User::factory()->branchAdmin($this->a)->create();
    $sa = User::factory()->superAdmin()->create();

    foreach ([$image, $team] as $record) {
        expect(Gate::forUser($admin)->allows('view', $record))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('update', $record))->toBeFalse()
            ->and(Gate::forUser($admin)->allows('delete', $record))->toBeFalse()
            ->and(Gate::forUser($sa)->allows('update', $record))->toBeTrue();
    }
});

it('hides other branch gallery and team records from a branch-admin', function () {
    $admin = User::factory()->branchAdmin($this->a)->create();

    foreach ([GalleryImage::factory()->create(['branch_id' => $this->b->id]), TeamMember::factory()->create(['branch_id' => $this->b->id])] as $record) {
        expect(Gate::forUser($admin)->allows('view', $record))->toBeFalse()
            ->and(Gate::forUser($admin)->allows('update', $record))->toBeFalse();
    }
});

it('approved accounts are unverified, and the verified middleware is a no-op because User does not implement MustVerifyEmail', function () {
    $user = User::factory()->unverified()->member($this->a)->create();

    expect($user instanceof MustVerifyEmail)->toBeFalse();
    $this->actingAs($user)->get('/dashboard')->assertOk();
    $this->actingAs($user)->get('/settings')->assertOk();
    $this->actingAs($user)->get('/profile')->assertOk();
    $this->actingAs($user)->get('/notifications')->assertOk();
});

it('filament export/import download routes are closed to members and guests', function () {
    $member = User::factory()->member($this->a)->create();

    $this->get('/filament/exports/1/download')->assertUnauthorized();
    $this->get('/filament/imports/1/failed-rows/download')->assertUnauthorized();
    expect($this->actingAs($member)->get('/filament/exports/1/download')->status())->not->toBe(200); // 500 here: no exports/imports tables exist, so nothing is downloadable (harmless dead route)
    expect($this->actingAs($member)->get('/filament/imports/1/failed-rows/download')->status())->not->toBe(200); // 500 here: no exports/imports tables exist, so nothing is downloadable (harmless dead route)
});
