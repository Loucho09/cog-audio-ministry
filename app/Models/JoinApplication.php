<?php

namespace App\Models;

use App\Enums\HeardFrom;
use App\Enums\JoinExperience;
use App\Enums\JoinRole;
use App\Models\Concerns\BelongsToBranch;
use Database\Factories\JoinApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(JoinApplicationFactory::class)]
class JoinApplication extends Model
{
    use BelongsToBranch, HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    /** status, reviewed_by, reviewed_at and user_id are set by the review action only. */
    protected $fillable = [
        'branch_id', 'full_name', 'age', 'contact_number', 'email', 'facebook_url',
        'consented_at', 'role', 'roles', 'experience', 'available_services', 'special_events', 'message', 'heard_from',
    ];

    protected function casts(): array
    {
        return [
            'age' => 'integer',
            'roles' => 'array',
            'available_services' => 'array',
            'special_events' => 'boolean',
            'consented_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'reminded_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** The member whose invite link they used (brain/Features/invite-a-friend.md). Set by the controller only. */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Overrides the trait scope: only super-admin and branch staff may see
     * applications at all (plain members get nothing, even in their own branch).
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user === null || ! $user->hasAnyRole(['super-admin', 'branch-admin'])) {
            return $query->whereKey([]);
        }

        if ($user->hasRole('super-admin')) {
            return $query;
        }

        return $user->branch_id === null
            ? $query->whereKey([])
            : $query->where($query->getModel()->getTable().'.branch_id', $user->branch_id);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function roleLabel(): ?string
    {
        return JoinRole::tryFrom((string) $this->role)?->label();
    }

    /** @return array<int, string> Labels of every picked role; falls back to the single `role` on old rows. */
    public function roleLabels(): array
    {
        $values = $this->roles ?: array_filter([$this->role]);

        return array_values(array_filter(array_map(fn ($v) => JoinRole::tryFrom((string) $v)?->label(), $values)));
    }

    public function rolesLabel(): ?string
    {
        return $this->roleLabels() === [] ? null : implode(', ', $this->roleLabels());
    }

    /** Service names plus "Special events" when ticked. @return array<int, string> */
    public function availabilityLabels(): array
    {
        return [...$this->availableServiceNames(), ...($this->special_events ? ['Special events'] : [])];
    }

    public function heardFromLabel(): ?string
    {
        return HeardFrom::tryFrom((string) $this->heard_from)?->label();
    }

    public function experienceLabel(): ?string
    {
        return JoinExperience::tryFrom((string) $this->experience)?->label();
    }

    /** @return array<int, string> Names of the services the applicant ticked. */
    public function availableServiceNames(): array
    {
        $ids = $this->available_services ?? [];

        return $ids === [] ? [] : Service::whereIn('id', $ids)->orderBy('sort_order')->pluck('name')->all();
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
