<?php

use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

it('adds the recovery email columns and the security events table', function () {
    expect(Schema::hasColumns('users', [
        'recovery_email',
        'recovery_email_verified_at',
        'pending_recovery_email',
        'recovery_email_skipped_at',
    ]))->toBeTrue()
        ->and(Schema::hasColumns('security_events', [
            'id', 'actor_id', 'user_id', 'action', 'meta', 'ip', 'created_at', 'updated_at',
        ]))->toBeTrue();
});

it('keeps must_change_password false by default', function () {
    expect(User::factory()->create()->fresh()->must_change_password)->toBeFalse();
});

it('keeps recovery email columns out of mass assignment', function () {
    $user = User::factory()->withoutRecoveryEmail()->create();

    $user->update([
        'recovery_email' => 'attacker@example.com',
        'recovery_email_verified_at' => now(),
        'pending_recovery_email' => 'attacker@example.com',
        'recovery_email_skipped_at' => now(),
    ]);

    $user->refresh();
    expect($user->recovery_email)->toBeNull()
        ->and($user->recovery_email_verified_at)->toBeNull()
        ->and($user->pending_recovery_email)->toBeNull()
        ->and($user->recovery_email_skipped_at)->toBeNull()
        ->and($user->hasVerifiedRecoveryEmail())->toBeFalse();
});

it('rejects the same recovery email on two accounts', function () {
    User::factory()->withVerifiedRecoveryEmail('shared@example.com')->create();

    User::factory()->withVerifiedRecoveryEmail('shared@example.com')->create();
})->throws(QueryException::class);

it('allows many accounts without a recovery email', function () {
    User::factory()->withoutRecoveryEmail()->count(2)->create();

    expect(User::whereNull('recovery_email')->count())->toBe(2);
});

it('builds a verified recovery email state', function () {
    $user = User::factory()->withVerifiedRecoveryEmail()->create()->fresh();

    expect($user->recovery_email)->not->toBeNull()
        ->and($user->recovery_email)->not->toBe($user->email)
        ->and($user->recovery_email_verified_at)->not->toBeNull()
        ->and($user->pending_recovery_email)->toBeNull()
        ->and($user->hasVerifiedRecoveryEmail())->toBeTrue();
});

it('builds a pending recovery email state that is not yet active', function () {
    $user = User::factory()->withPendingRecoveryEmail('pending@example.com')->create()->fresh();

    expect($user->pending_recovery_email)->toBe('pending@example.com')
        ->and($user->recovery_email)->toBeNull()
        ->and($user->hasVerifiedRecoveryEmail())->toBeFalse();
});

it('logs security events with actor and cascades on account delete', function () {
    $admin = User::factory()->create();
    $member = User::factory()->create();

    $event = SecurityEvent::create([
        'actor_id' => $admin->id,
        'user_id' => $member->id,
        'action' => 'recovery_email.cleared',
        'meta' => ['previous' => 'old@example.com'],
        'ip' => '127.0.0.1',
    ]);

    expect($member->securityEvents()->count())->toBe(1)
        ->and($event->actor->is($admin))->toBeTrue()
        ->and($event->user->is($member))->toBeTrue()
        ->and($event->fresh()->meta)->toBe(['previous' => 'old@example.com']);

    $admin->delete();
    expect($event->fresh()->actor_id)->toBeNull();

    $member->delete();
    expect(SecurityEvent::count())->toBe(0);
});
