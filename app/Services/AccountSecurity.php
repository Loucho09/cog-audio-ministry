<?php

namespace App\Services;

use App\Models\SecurityEvent;
use App\Models\User;
use App\Notifications\ConfirmEmailChange;
use App\Notifications\EmailChanged;
use App\Notifications\EmailChangeRequested;
use App\Notifications\RecoveryEmailChanged;
use App\Notifications\RecoveryEmailRemoved;
use App\Notifications\VerifyRecoveryEmail;
use App\Support\MaskedEmail;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * Account security (brain/Features/recovery-email.md): the "secure your account" steps,
 * the recovery email lifecycle and who receives a password reset link.
 * Controllers, middleware and Filament call only these public methods.
 */
class AccountSecurity
{
    public const STEP_PASSWORD = 'password';

    public const STEP_RECOVERY = 'recovery';

    /** Verify links last this long. */
    public const LINK_MINUTES = 60;

    /** Longest emergency pass ministry:recovery-grace may give an admin. */
    public const MAX_GRACE_HOURS = 72;

    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly Gate $gate,
        private readonly Dispatcher $notifications,
        private readonly AuthFactory $auth,
        private readonly Cache $cache,
    ) {}

    /** The step this account must finish before using the app: 'password', 'recovery' or null. */
    public function nextStep(User $user): ?string
    {
        if ($user->must_change_password) {
            return self::STEP_PASSWORD;
        }

        if ($user->hasVerifiedRecoveryEmail()) {
            return null;
        }

        // Admins can never skip; members may skip once (a pending email does not count as done).
        // The only way past for an admin is a short emergency pass from the server console (grantAdminGrace).
        if ($user->isAdminRole()) {
            return $this->cache->has($this->graceKey($user)) ? null : self::STEP_RECOVERY;
        }

        return $user->recovery_email_skipped_at === null ? self::STEP_RECOVERY : null;
    }

    /** Sets the user's own password, clears the temporary flag and signs out their other devices. */
    public function setPassword(User $user, #[SensitiveParameter] string $password): void
    {
        $user->forceFill([
            'password' => $password,
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ])->save();

        $guard = $this->auth->guard();
        if (method_exists($guard, 'logoutOtherDevices') && $guard->user()?->is($user)) {
            // Also refreshes this session's password hash (AuthenticateSession).
            $guard->logoutOtherDevices($password);
        }

        $this->log($user, 'password.changed');
    }

    /**
     * Saves $email as pending and mails it a verify link. The current verified recovery
     * email (if any) stays active until the new one is confirmed.
     *
     * @throws ThrottleRequestsException over 5 emails an hour
     */
    public function requestRecoveryEmail(User $user, string $email): void
    {
        $this->hitHourly($user);

        $user->forceFill(['pending_recovery_email' => trim($email)])->save();

        $this->sendVerifyLink($user);
        $this->log($user, 'recovery_email.requested', ['email' => MaskedEmail::mask($user->pending_recovery_email)]);
    }

    /**
     * Sends the verify link again to the pending email.
     *
     * @throws ThrottleRequestsException over 1 a minute or 5 an hour
     * @throws DomainException when nothing is pending
     */
    public function resend(User $user): void
    {
        if (blank($user->pending_recovery_email)) {
            throw new DomainException('No recovery email is waiting for verification.');
        }

        // Count first, then compare: the increment is atomic, so parallel requests cannot slip past the limit.
        $minuteKey = 'recovery-mail-minute:'.$user->id;
        if ($this->limiter->hit($minuteKey, 60) > 1) {
            throw $this->throttled($this->limiter->availableIn($minuteKey));
        }

        $this->hitHourly($user);

        $this->sendVerifyLink($user);
    }

    /** Seconds until resend() is allowed again (0 = now). For the countdown on screen. */
    public function resendAvailableIn(User $user): int
    {
        $minuteKey = 'recovery-mail-minute:'.$user->id;
        $hourKey = 'recovery-mail-hour:'.$user->id;

        return max(
            $this->limiter->tooManyAttempts($minuteKey, 1) ? $this->limiter->availableIn($minuteKey) : 0,
            $this->limiter->tooManyAttempts($hourKey, 5) ? $this->limiter->availableIn($hourKey) : 0,
        );
    }

    /**
     * Confirms the pending email when $hash matches it (single use). The link signature and
     * expiry are checked by the route's `signed` middleware.
     */
    public function verify(User $user, string $hash): bool
    {
        try {
            $result = DB::transaction(function () use ($user, $hash): ?array {
                // Lock this account's row so two clicks (or two tabs) cannot both confirm.
                $locked = User::query()->lockForUpdate()->find($user->id);
                $pending = $locked?->pending_recovery_email;

                if ($locked === null || blank($pending) || ! hash_equals(sha1($pending), $hash)) {
                    return null;
                }

                // Taken meanwhile (another account confirmed it, or it became a sign-in email): refuse.
                $needle = mb_strtolower($pending);
                $taken = User::query()->whereKeyNot($locked->id)
                    ->where(fn ($q) => $q->whereRaw('LOWER(recovery_email) = ?', [$needle])
                        ->orWhereRaw('LOWER(email) = ?', [$needle]))
                    ->lockForUpdate()
                    ->exists();
                if ($taken) {
                    $locked->forceFill(['pending_recovery_email' => null])->save();

                    return null;
                }

                $old = $locked->hasVerifiedRecoveryEmail() ? $locked->recovery_email : null;

                $locked->forceFill([
                    'recovery_email' => $pending,
                    'recovery_email_verified_at' => now(),
                    'pending_recovery_email' => null,
                ])->save();

                return ['old' => $old, 'new' => $pending];
            });
        } catch (UniqueConstraintViolationException) {
            // Lost a race with another account for the same address: drop the pending email, no error page.
            $user->forceFill(['pending_recovery_email' => null])->save();

            return false;
        }

        $user->refresh();

        if ($result === null) {
            return false;
        }

        ['old' => $old, 'new' => $pending] = $result;

        $this->log($user, 'recovery_email.verified', ['email' => MaskedEmail::mask($pending)]);

        if ($old === null) {
            // A newly added recovery email is always announced to the sign-in email.
            $this->notifications->send(
                $this->recipient($user->email),
                new RecoveryEmailChanged($user->name, MaskedEmail::mask($pending), added: true),
            );
        } elseif (strcasecmp($old, $pending) !== 0) {
            $notice = new RecoveryEmailChanged($user->name, MaskedEmail::mask($pending));
            $this->notifications->send($this->recipient($old), $notice);
            $this->notifications->send($this->recipient($user->email), $notice);
            $this->log($user, 'recovery_email.changed', [
                'from' => MaskedEmail::mask($old),
                'to' => MaskedEmail::mask($pending),
            ]);
        }

        return true;
    }

    /**
     * True when $email is another account's sign-in email, or any account's recovery email
     * ($for's own included), so it cannot become $for's sign-in email. Case-insensitive.
     */
    public function emailIsTaken(string $email, ?User $for = null): bool
    {
        $needle = mb_strtolower(trim($email));

        return User::query()
            ->where(fn ($q) => $q->whereRaw('LOWER(recovery_email) = ?', [$needle])
                ->orWhere(fn ($q) => $q->whereRaw('LOWER(email) = ?', [$needle])
                    ->when($for !== null, fn ($q) => $q->whereKeyNot($for->id))))
            ->exists();
    }

    /**
     * Saves $email as the pending sign-in email and mails it a signed confirm link. The current
     * sign-in email keeps working until then, and gets a heads-up now.
     *
     * An address another account already uses gets the same answer and the same pending notice,
     * but no mail, so nobody can learn which addresses have accounts (QA M2/M6). confirmEmailChange()
     * would refuse it anyway.
     *
     * @throws ValidationException when $email is $user's own recovery email
     * @throws ThrottleRequestsException over 5 emails an hour
     */
    public function requestEmailChange(User $user, string $newEmail): void
    {
        $newEmail = trim($newEmail);

        if (filled($user->recovery_email) && mb_strtolower($newEmail) === mb_strtolower((string) $user->recovery_email)) {
            throw ValidationException::withMessages(['email' => __('security.email_change.own_recovery')]);
        }

        // Counted before the taken check, so trying many addresses is limited the same way.
        $hourKey = 'email-change-hour:'.$user->id;
        if ($this->limiter->hit($hourKey, 3600) > 5) {
            throw $this->throttled($this->limiter->availableIn($hourKey));
        }

        $user->forceFill(['pending_email' => $newEmail])->save();

        if (! $this->usedByAnotherAccount($newEmail, $user)) {
            $url = URL::temporarySignedRoute('profile.email.confirm', now()->addMinutes(self::LINK_MINUTES), [
                'user' => $user->id,
                'hash' => sha1($newEmail),
            ]);

            $this->notifications->send($this->recipient($newEmail), new ConfirmEmailChange($url, $user->name));
        }

        $this->notifications->send($this->recipient($user->email), new EmailChangeRequested($user->name, MaskedEmail::mask($newEmail)));
        $this->log($user, 'email.change_requested', ['email' => MaskedEmail::mask($newEmail)]);
    }

    /**
     * Makes the pending email the sign-in email when $hash matches it (single use). The link
     * signature and expiry are checked by the route's `signed` middleware, the account by the controller.
     */
    public function confirmEmailChange(User $user, string $hash): bool
    {
        try {
            $result = DB::transaction(function () use ($user, $hash): ?array {
                // Lock this account's row so two clicks (or two tabs) cannot both confirm.
                $locked = User::query()->lockForUpdate()->find($user->id);
                $pending = $locked?->pending_email;

                if ($locked === null || blank($pending) || ! hash_equals(sha1($pending), $hash)) {
                    return null;
                }

                // Taken meanwhile (another sign-in email, or someone's recovery email): refuse.
                if ($this->emailIsTaken($pending, $locked)) {
                    $locked->forceFill(['pending_email' => null])->save();

                    return null;
                }

                $old = $locked->email;

                // email_verified_at is left as it is, so the account does not look "not activated".
                $locked->forceFill(['email' => $pending, 'pending_email' => null])->save();

                return ['old' => $old, 'new' => $pending];
            });
        } catch (UniqueConstraintViolationException) {
            // Lost a race with another account for the same address: drop the pending email, no error page.
            $user->forceFill(['pending_email' => null])->save();

            return false;
        }

        $user->refresh();

        if ($result === null) {
            return false;
        }

        $this->notifications->send($this->recipient($result['old']), new EmailChanged($user->name, MaskedEmail::mask($result['new'])));
        $this->log($user, 'email.changed', [
            'from' => MaskedEmail::mask($result['old']),
            'to' => MaskedEmail::mask($result['new']),
        ]);

        return true;
    }

    /** Drops the pending sign-in email; the old confirm link stops working. */
    public function cancelEmailChange(User $user): void
    {
        if (blank($user->pending_email)) {
            return;
        }

        $user->forceFill(['pending_email' => null])->save();
        $this->log($user, 'email.change_cancelled');
    }

    /**
     * Members may skip the recovery email step once. Admins never.
     * Does nothing unless the recovery step is the one due (so the single skip cannot be used up out of order).
     *
     * @throws AuthorizationException for admins
     */
    public function skip(User $user): void
    {
        if ($user->isAdminRole()) {
            throw new AuthorizationException('Admins must add a recovery email.');
        }

        if ($this->nextStep($user) !== self::STEP_RECOVERY) {
            return;
        }

        $user->forceFill(['recovery_email_skipped_at' => now()])->save();
        $this->log($user, 'recovery_email.skipped');
    }

    /**
     * Emergency pass (brain/Features/recovery-email.md, run-5 audit): lets one admin reach /admin without a verified
     * recovery email for a few hours, e.g. when mail is down at deploy. Only reachable from the server console
     * (ministry:recovery-grace); there is no web route. Logged as a security event. Returns when the pass ends.
     *
     * @throws DomainException when the account is not an admin or the hours are out of range
     */
    public function grantAdminGrace(User $user, int $hours = 24): CarbonInterface
    {
        if (! $user->isAdminRole()) {
            throw new DomainException('Only admins need this; members can skip the step themselves.');
        }

        if ($hours < 1 || $hours > self::MAX_GRACE_HOURS) {
            throw new DomainException('Hours must be between 1 and '.self::MAX_GRACE_HOURS.'.');
        }

        $until = now()->addHours($hours);
        $this->cache->put($this->graceKey($user), true, $until);
        $this->log($user, 'recovery_email.grace_granted', ['until' => $until->toIso8601String(), 'via' => 'console']);

        return $until;
    }

    /**
     * Removes $target's recovery email (verified and pending). The member is asked again at next sign-in.
     *
     * @throws AuthorizationException when $actor may not do this (UserPolicy::clearRecoveryEmail)
     */
    public function clear(User $target, User $actor): void
    {
        $this->gate->forUser($actor)->authorize('clearRecoveryEmail', $target);

        $previous = $target->recovery_email;

        $target->forceFill([
            'recovery_email' => null,
            'recovery_email_verified_at' => null,
            'pending_recovery_email' => null,
            'recovery_email_skipped_at' => null,
        ])->save();

        $this->log($target, 'recovery_email.cleared', [
            'previous' => $previous ? MaskedEmail::mask($previous) : null,
        ], $actor);

        $notice = new RecoveryEmailRemoved($target->name);
        $this->notifications->send($this->recipient($target->email), $notice);
        if ($previous !== null && strcasecmp($previous, $target->email) !== 0) {
            $this->notifications->send($this->recipient($previous), $notice);
        }
    }

    /**
     * Where a password reset link goes: the sign-in email plus the verified recovery email.
     * Pending (unverified) emails never receive one.
     *
     * @return list<string>
     */
    public function resetRecipients(User $user): array
    {
        $emails = [$user->email];

        if ($user->hasVerifiedRecoveryEmail() && strcasecmp($user->recovery_email, $user->email) !== 0) {
            $emails[] = $user->recovery_email;
        }

        return $emails;
    }

    private function sendVerifyLink(User $user): void
    {
        $pending = (string) $user->pending_recovery_email;

        // Another account's address: no mail, but the same answer on screen as a free one, so nobody
        // can learn which addresses have accounts (QA M6). verify() would refuse it anyway.
        if ($this->usedByAnotherAccount($pending, $user)) {
            return;
        }

        $url = URL::temporarySignedRoute('security.recovery.verify', now()->addMinutes(self::LINK_MINUTES), [
            'user' => $user->id,
            'hash' => sha1($pending),
        ]);

        $this->notifications->send($this->recipient($pending), new VerifyRecoveryEmail($url, $user->name));
    }

    /** True when another account signs in with $email or uses it as a recovery email. Case-insensitive. */
    private function usedByAnotherAccount(string $email, User $user): bool
    {
        $needle = mb_strtolower(trim($email));

        return User::query()->whereKeyNot($user->id)
            ->where(fn ($q) => $q->whereRaw('LOWER(email) = ?', [$needle])
                ->orWhereRaw('LOWER(recovery_email) = ?', [$needle]))
            ->exists();
    }

    private function hitHourly(User $user): void
    {
        $hourKey = 'recovery-mail-hour:'.$user->id;

        if ($this->limiter->hit($hourKey, 3600) > 5) {
            throw $this->throttled($this->limiter->availableIn($hourKey));
        }
    }

    private function graceKey(User $user): string
    {
        return 'recovery-grace:'.$user->id;
    }

    private function throttled(int $seconds): ThrottleRequestsException
    {
        return new ThrottleRequestsException('Too many emails. Try again later.', null, ['Retry-After' => $seconds]);
    }

    private function recipient(string $email): AnonymousNotifiable
    {
        return (new AnonymousNotifiable)->route('mail', $email);
    }

    /** @param  array<string, mixed>  $meta */
    private function log(User $user, string $action, array $meta = [], ?User $actor = null): void
    {
        SecurityEvent::create([
            'user_id' => $user->id,
            'actor_id' => ($actor ?? $user)->id,
            'action' => $action,
            'meta' => $meta ?: null,
            'ip' => request()?->ip(),
        ]);
    }
}
