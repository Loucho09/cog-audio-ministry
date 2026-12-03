<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A short news post for members. branch_id null means "all branches".
 * visibleTo() (admin lists) returns only the admin's own branch rows, so
 * branch-admins never see all-branch posts; forMember() is the member view.
 */
#[UseFactory(AnnouncementFactory::class)]
class Announcement extends Model
{
    use BelongsToBranch, HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_LIVE = 'live';

    public const STATUS_EXPIRED = 'expired';

    /** user_id and notified_at are set by the app only. */
    protected $fillable = [
        'branch_id', 'title', 'body', 'send_email', 'is_public', 'publish_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'pinned_at' => 'datetime',
            'send_email' => 'boolean',
            'is_public' => 'boolean',
            'publish_at' => 'datetime',
            'expires_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Live = published already and not expired. */
    /**
     * The members this post is for: accounts with the member role in its branch (every branch for an all-branches post),
     * minus its author. The one definition used to send it (NotifyAnnouncementRecipients) and to count "Seen by X of Y".
     *
     * @return Builder<User>
     */
    public function audience(): Builder
    {
        return User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', 'member'))
            ->when($this->branch_id !== null, fn ($q) => $q->where('users.branch_id', $this->branch_id))
            ->when($this->user_id !== null, fn ($q) => $q->where('users.id', '!=', $this->user_id));
    }

    public function scopeLive(Builder $query): Builder
    {
        $table = $query->getModel()->getTable();

        return $query->whereNotNull("$table.publish_at")
            ->where("$table.publish_at", '<=', now())
            ->where(fn (Builder $q) => $q->whereNull("$table.expires_at")->orWhere("$table.expires_at", '>', now()));
    }

    /** What a member sees: their own branch plus all-branch posts. No branch = only all-branch ones. */
    public function scopeForMember(Builder $query, User $user): Builder
    {
        $table = $query->getModel()->getTable();

        return $query->where(function (Builder $q) use ($user, $table) {
            $q->whereNull("$table.branch_id");

            if ($user->branch_id !== null) {
                $q->orWhere("$table.branch_id", $user->branch_id);
            }
        });
    }

    /** Pinned first, then newest publish date. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('is_pinned')->orderByDesc('publish_at')->orderByDesc('id');
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            self::STATUS_DRAFT => $query->whereNull('publish_at'),
            self::STATUS_SCHEDULED => $query->where('publish_at', '>', now()),
            self::STATUS_LIVE => $query->live(),
            self::STATUS_EXPIRED => $query->where('publish_at', '<=', now())->whereNotNull('expires_at')->where('expires_at', '<=', now()),
            default => $query,
        };
    }

    public function status(): string
    {
        if ($this->publish_at === null) {
            return self::STATUS_DRAFT;
        }

        if ($this->publish_at->isFuture()) {
            return self::STATUS_SCHEDULED;
        }

        if ($this->expires_at !== null && $this->expires_at->lte(now())) {
            return self::STATUS_EXPIRED;
        }

        return self::STATUS_LIVE;
    }
}
