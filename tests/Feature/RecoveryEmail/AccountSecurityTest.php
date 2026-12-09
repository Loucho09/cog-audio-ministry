<?php

use App\Models\Branch;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Notifications\RecoveryEmailChanged;
use App\Notifications\RecoveryEmailRemoved;
use App\Notifications\VerifyRecoveryEmail;
use App\Services\AccountSecurity;
use App\Support\MaskedEmail;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

function security(): AccountSecurity
{
    return app(AccountSecurity::class);
}

beforeEach(fn () => Notification::fake());

describe('nextStep', function () {
    it('asks for a password first when the password is temporary', function () {
        $user = User::factory()->member(Branch::factory()->create())->withoutRecoveryEmail()->create(['must_change_password' => true]);

        expect(security()->nextStep($user))->toBe('password');
    });

    it('asks a member without a recovery email for one, until skipped', function () {
        $user = User::factory()->member(Branch::factory()->create())->withoutRecoveryEmail()->create();
        expect(security()->nextStep($user))->toBe('recovery');

        security()->skip($user);
        expect(security()->nextStep($user->fresh()))->toBeNull();
    });

    it('keeps a member with only a pending email on the recovery step', function () {
        $user = User::factory()->member(Branch::factory()->create())->withPendingRecoveryEmail()->create();

        expect(security()->nextStep($user))->toBe('recovery');
    });

    it('always asks admins without a verified recovery email', function (string $role) {
        $user = ($role === 'super-admin'
            ? User::factory()->superAdmin()
            : User::factory()->branchAdmin(Branch::factory()->create())
        )->withoutRecoveryEmail()->create(['recovery_email_skipped_at' => now()]);

        expect(security()->nextStep($user))->toBe('recovery');
    })->with(['super-admin', 'branch-admin']);

    it('is done for a fully set-up account', function () {
        expect(security()->nextStep(User::factory()->superAdmin()->create()))->toBeNull();
    });
});

it('sets the password, clears the flag and logs it', function () {
    $user = User::factory()->withoutRecoveryEmail()->create(['must_change_password' => true]);
    $oldToken = $user->remember_token;

    security()->setPassword($user, 'Brand-new-Pass-9');

    $user->refresh();
    expect(Hash::check('Brand-new-Pass-9', $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeFalse()
        ->and($user->remember_token)->not->toBe($oldToken)
        ->and($user->securityEvents()->where('action', 'password.changed')->exists())->toBeTrue();
});

it('stores a pending email and mails it a signed link, keeping the old one active', function () {
    $user = User::factory()->withVerifiedRecoveryEmail('old@example.org')->create();

    security()->requestRecoveryEmail($user, ' new@example.org ');

    $user->refresh();
    expect($user->pending_recovery_email)->toBe('new@example.org')
        ->and($user->recovery_email)->toBe('old@example.org')
        ->and($user->hasVerifiedRecoveryEmail())->toBeTrue();

    Notification::assertSentOnDemand(VerifyRecoveryEmail::class, function ($n, $channels, AnonymousNotifiable $to) use ($user) {
        return $to->routes['mail'] === 'new@example.org'
            && str_contains($n->url, '/security/recovery-email/verify/'.$user->id.'/'.sha1('new@example.org'))
            && str_contains($n->url, 'signature=');
    });
});

it('verifies once, moves pending to active and logs it', function () {
    $user = User::factory()->withPendingRecoveryEmail('mine@example.org')->create();

    expect(security()->verify($user, sha1('mine@example.org')))->toBeTrue();
    $user->refresh();
    expect($user->recovery_email)->toBe('mine@example.org')
        ->and($user->pending_recovery_email)->toBeNull()
        ->and($user->hasVerifiedRecoveryEmail())->toBeTrue()
        ->and($user->securityEvents()->where('action', 'recovery_email.verified')->exists())->toBeTrue();

    expect(security()->verify($user, sha1('mine@example.org')))->toBeFalse();
    // Only the "added" notice to the sign-in email, once.
    Notification::assertSentOnDemandTimes(RecoveryEmailChanged::class, 1);
});

it('announces a first recovery email to the sign-in email', function () {
    $user = User::factory()->withPendingRecoveryEmail('mine@example.org')->create(['email' => 'main@example.org']);

    security()->verify($user, sha1('mine@example.org'));

    Notification::assertSentOnDemand(RecoveryEmailChanged::class,
        fn ($n, $c, AnonymousNotifiable $to) => $to->routes['mail'] === 'main@example.org' && $n->added && $n->maskedNewEmail === 'm***@example.org');
});

it('refuses to verify an address another account took meanwhile, without an error', function () {
    $user = User::factory()->withPendingRecoveryEmail('mine@example.org')->create();
    User::factory()->withVerifiedRecoveryEmail('MINE@example.org')->create();

    expect(security()->verify($user, sha1('mine@example.org')))->toBeFalse();
    $user->refresh();
    expect($user->pending_recovery_email)->toBeNull()->and($user->recovery_email)->toBeNull();
    Notification::assertNothingSent();
});

it('treats a unique-index race as a failed verify and clears the pending email', function () {
    $user = User::factory()->withPendingRecoveryEmail('mine@example.org')->create();
    $other = User::factory()->withoutRecoveryEmail()->create();

    // Another account grabs the address right before this save runs (a lost race): the unique index decides.
    $raced = false;
    User::updating(function (User $saving) use ($user, $other, &$raced) {
        if (! $raced && $saving->is($user)) {
            $raced = true;
            DB::table('users')->where('id', $other->id)->update(['recovery_email' => 'mine@example.org']);
        }
    });

    expect(security()->verify($user, sha1('mine@example.org')))->toBeFalse();

    $user->refresh();
    expect($user->pending_recovery_email)->toBeNull()
        ->and($user->recovery_email)->toBeNull();
});

it('rejects a hash for a different email', function () {
    $user = User::factory()->withPendingRecoveryEmail('mine@example.org')->create();

    expect(security()->verify($user, sha1('other@example.org')))->toBeFalse()
        ->and($user->fresh()->recovery_email)->toBeNull();
});

it('warns the old recovery email and the sign-in email when it changes', function () {
    $user = User::factory()->withVerifiedRecoveryEmail('old@example.org')->create(['email' => 'main@example.org']);
    $user->forceFill(['pending_recovery_email' => 'new@example.org'])->save();

    expect(security()->verify($user, sha1('new@example.org')))->toBeTrue();

    foreach (['old@example.org', 'main@example.org'] as $address) {
        Notification::assertSentOnDemand(RecoveryEmailChanged::class,
            fn ($n, $c, AnonymousNotifiable $to) => $to->routes['mail'] === $address && $n->maskedNewEmail === 'n***@example.org');
    }
    expect($user->securityEvents()->where('action', 'recovery_email.changed')->exists())->toBeTrue();
});

it('throttles resend to 1 a minute and 5 an hour', function () {
    $user = User::factory()->withPendingRecoveryEmail()->create();

    security()->resend($user);
    expect(fn () => security()->resend($user))->toThrow(ThrottleRequestsException::class);

    foreach (range(1, 4) as $i) {
        $this->travel(61)->seconds();
        security()->resend($user);
    }

    $this->travel(61)->seconds();
    expect(fn () => security()->resend($user))->toThrow(ThrottleRequestsException::class);
    Notification::assertSentOnDemandTimes(VerifyRecoveryEmail::class, 5);
});

it('lets a member skip once only', function () {
    $user = User::factory()->member(Branch::factory()->create())->withoutRecoveryEmail()->create();

    security()->skip($user);
    security()->skip($user->fresh());

    expect($user->fresh()->securityEvents()->where('action', 'recovery_email.skipped')->count())->toBe(1);
});

it('never lets an admin skip', function () {
    $admin = User::factory()->branchAdmin(Branch::factory()->create())->withoutRecoveryEmail()->create();

    expect(fn () => security()->skip($admin))->toThrow(AuthorizationException::class)
        ->and($admin->fresh()->recovery_email_skipped_at)->toBeNull();
});

describe('clear', function () {
    it('lets a super-admin clear anyone and logs the actor', function () {
        $super = User::factory()->superAdmin()->create();
        $admin = User::factory()->branchAdmin(Branch::factory()->create())->create();

        security()->clear($admin, $super);

        $admin->refresh();
        expect($admin->recovery_email)->toBeNull()
            ->and($admin->recovery_email_verified_at)->toBeNull()
            ->and(SecurityEvent::where('user_id', $admin->id)->where('action', 'recovery_email.cleared')->value('actor_id'))->toBe($super->id);
    });

    it('tells the sign-in email and the removed address that an admin removed it', function () {
        $super = User::factory()->superAdmin()->create();
        $member = User::factory()->member(Branch::factory()->create())->withVerifiedRecoveryEmail('backup@example.org')->create(['email' => 'main@example.org', 'name' => 'Juan *Bold*']);

        security()->clear($member, $super);

        foreach (['main@example.org', 'backup@example.org'] as $address) {
            Notification::assertSentOnDemand(RecoveryEmailRemoved::class, fn ($n, $c, AnonymousNotifiable $to) => $to->routes['mail'] === $address);
        }
        $html = (string) (new RecoveryEmailRemoved($member->name))->toMail($member)->render();
        expect($html)->not->toContain('<em>Bold</em>');
    });

    it('sends nothing when the clear is refused', function () {
        $branch = Branch::factory()->create();
        $member = User::factory()->member($branch)->create();

        expect(fn () => security()->clear($member, User::factory()->member($branch)->create()))->toThrow(AuthorizationException::class);
        Notification::assertNothingSent();
    });

    it('lets a branch-admin clear a member of their own branch', function () {
        $branch = Branch::factory()->create();
        $member = User::factory()->member($branch)->create();

        security()->clear($member, User::factory()->branchAdmin($branch)->create());

        expect($member->fresh()->hasVerifiedRecoveryEmail())->toBeFalse();
    });

    it('refuses a branch-admin for another branch member, another admin or a member', function () {
        $branch = Branch::factory()->create();
        $admin = User::factory()->branchAdmin($branch)->create();
        $otherMember = User::factory()->member(Branch::factory()->create())->create();
        $sameBranchAdmin = User::factory()->branchAdmin($branch)->create();
        $member = User::factory()->member($branch)->create();

        expect(fn () => security()->clear($otherMember, $admin))->toThrow(AuthorizationException::class)
            ->and(fn () => security()->clear($sameBranchAdmin, $admin))->toThrow(AuthorizationException::class)
            ->and(fn () => security()->clear($member, User::factory()->member($branch)->create()))->toThrow(AuthorizationException::class)
            ->and($otherMember->fresh()->hasVerifiedRecoveryEmail())->toBeTrue()
            ->and(SecurityEvent::where('action', 'recovery_email.cleared')->count())->toBe(0);
    });
});

it('sends reset links to the sign-in email and the verified recovery email only', function () {
    $verified = User::factory()->withVerifiedRecoveryEmail('backup@example.org')->create(['email' => 'main@example.org']);
    $pending = User::factory()->withPendingRecoveryEmail('pending@example.org')->create(['email' => 'solo@example.org']);

    expect(security()->resetRecipients($verified))->toBe(['main@example.org', 'backup@example.org'])
        ->and(security()->resetRecipients($pending))->toBe(['solo@example.org']);
});

it('masks emails for display', function (?string $email, string $masked) {
    expect(MaskedEmail::mask($email))->toBe($masked);
})->with([
    ['juan@gmail.com', 'j***@gmail.com'],
    ['a@b.co', 'a***@b.co'],
    ['', ''],
    [null, ''],
    ['not-an-email', '***'],
]);

it('brands the email header', function () {
    $user = User::factory()->withPendingRecoveryEmail('x@example.org')->create(['name' => 'Juan *Bold*']);
    $html = (string) (new VerifyRecoveryEmail('https://example.test/link', $user->name))->toMail($user)->render();

    // The escaped name never turns into formatting (how the backslashes render depends on the run, so only that is checked).
    expect($html)->toContain('COG Audio Ministry – Dasmariñas')
        ->not->toContain('<em>Bold</em>');
});

it('uses the shared link lifetime in the verify email', function () {
    $user = User::factory()->withPendingRecoveryEmail('x@example.org')->create();
    $html = (string) (new VerifyRecoveryEmail('https://example.test/link', $user->name))->toMail($user)->render();

    expect($html)->toContain(__('security.mail.verify.expires', ['minutes' => AccountSecurity::LINK_MINUTES]));
});
