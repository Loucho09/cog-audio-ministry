<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\BelongsToBranch;
use App\Notifications\QueuedResetPassword;
use App\Services\AccountSecurity;
use App\Services\AccountSettings;
use App\Services\DutyAlarm;
use App\Services\PhonePush;
use App\Support\KeptSessions;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use SensitiveParameter;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'phone', 'facebook_url'])]
#[Hidden(['password', 'remember_token', 'phone', 'facebook_url', 'calendar_token'])]
class User extends Authenticatable implements FilamentUser, HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use BelongsToBranch, HasFactory, HasRoles, Notifiable;

    /**
     * Stale-token hygiene: a pending reset/invite link must not outlive a password
     * change, an email change, or the account itself (a re-created account with the
     * same email must not inherit an old link).
     */
    protected static function booted(): void
    {
        static::updated(function (User $user) {
            if ($user->wasChanged('password')) {
                self::forgetResetTokens($user->email);
                // A new password signs other devices out again, unless the change itself chose to keep them (PasswordController).
                KeptSessions::forget($user);
                // The duty alarm goes first and on its own, so trouble with one never stops the other.
                rescue(fn () => app(DutyAlarm::class)->turnOffAll($user));
                // Any password change (settings, reset, temporary one from an admin) turns phone messages off everywhere.
                app(PhonePush::class)->turnOffAll($user);
            }

            if ($user->wasChanged('email')) {
                self::forgetResetTokens((string) $user->getOriginal('email'));
            }

            // Regular duties belong to the branch they were set in (RegularVolunteers). Duties already given stay.
            if ($user->wasChanged('branch_id')) {
                $user->regularDuties()->delete();
            }
        });

        static::deleted(function (User $user) {
            self::forgetResetTokens($user->email);
            app(PhonePush::class)->turnOffAll($user); // no foreign key on that table
        });
    }

    private static function forgetResetTokens(string $email): void
    {
        DB::table(config('auth.passwords.users.table'))->where('email', $email)->delete();
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** Browsers and apps signed in to this account ("Where you're signed in" on Profile). */
    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    public function dutyAssignments(): HasMany
    {
        return $this->hasMany(DutyAssignment::class);
    }

    /** The duties they serve every week (App\Services\RegularVolunteers). */
    public function regularDuties(): HasMany
    {
        return $this->hasMany(RegularDuty::class);
    }

    /** The admin's own place in each admin page tutorial (App\Support\AdminTutorials). */
    public function tutorialProgress(): HasMany
    {
        return $this->hasMany(AdminTutorialProgress::class);
    }

    public function trainingRecords(): HasMany
    {
        return $this->hasMany(TrainingRecord::class);
    }

    public function unavailabilities(): HasMany
    {
        return $this->hasMany(MemberUnavailability::class);
    }

    public function securityEvents(): HasMany
    {
        return $this->hasMany(SecurityEvent::class);
    }

    /** True only when a recovery email is set and confirmed (pending ones do not count). */
    public function hasVerifiedRecoveryEmail(): bool
    {
        return filled($this->recovery_email) && $this->recovery_email_verified_at !== null;
    }

    /**
     * Accounts that need an admin's eye: temporary password, invite not accepted yet,
     * and (super-admin view only) no branch. Super-admins have no branch by design.
     */
    public function scopeNeedsAttention(Builder $query, bool $includeNoBranch = false): Builder
    {
        return $query->where(function (Builder $q) use ($includeNoBranch) {
            $q->where('must_change_password', true)->orWhereNull('email_verified_at');

            if ($includeNoBranch) {
                $q->orWhere(fn (Builder $q) => $q->whereNull('branch_id')->withoutRole('super-admin'));
            }
        });
    }

    /** First matching attention reason, for display. */
    public function attentionReason(): string
    {
        return match (true) {
            (bool) $this->must_change_password => 'Still on temporary password',
            $this->email_verified_at === null => 'Invite not accepted yet',
            default => 'No branch',
        };
    }

    /**
     * Only plain members (or accounts with no role) may delete their own account.
     */
    public function canSelfDelete(): bool
    {
        return $this->getRoleNames()->diff(['member'])->isEmpty();
    }

    /**
     * The reset link goes to the sign-in email and, when verified, the recovery email too
     * (AccountSecurity::resetRecipients; pending emails never get one).
     */
    public function sendPasswordResetNotification(#[SensitiveParameter] $token): void
    {
        $this->notify(new QueuedResetPassword($token));

        foreach (array_slice(app(AccountSecurity::class)->resetRecipients($this), 1) as $email) {
            Notification::route('mail', $email)
                ->notify((new QueuedResetPassword($token, $this->email))->locale($this->preferredLocale()));
        }
    }

    /** Queued emails are written in this account's language (Settings > Language). */
    public function preferredLocale(): string
    {
        return app(AccountSettings::class)->for($this)['locale'];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasAdminAccess();
    }

    /** Admins manage the roster; they never serve duties. */
    public function isAdminRole(): bool
    {
        return $this->hasAnyRole(['branch-admin', 'super-admin']);
    }

    /** Same rule as canAccessPanel, usable without a Panel instance. */
    public function hasAdminAccess(): bool
    {
        if ($this->hasRole('super-admin')) {
            return true;
        }

        // Branch admins need a branch; an admin without one gets nothing.
        return $this->branch_id !== null && $this->hasRole('branch-admin');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'arrival_alerts' => 'boolean',
            'tours_done' => 'array',
            'admin_welcome_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'email_notifications' => 'boolean',
            'notification_prefs' => 'array',
            'recovery_email_verified_at' => 'datetime',
            'recovery_email_skipped_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'devices_signed_out_at' => 'datetime',
            'path_started_at' => 'datetime',
            'welcomed_at' => 'datetime',
            'shadowed_at' => 'datetime',
        ];
    }
}
