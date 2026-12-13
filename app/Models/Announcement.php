<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Support\AnnouncementHtml;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HtmlString;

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

    /**
     * user_id, notified_at and recipient_id are set by the app only (recipient_id: the admin form,
     * after AnnouncementResource checks the member is in the post's branch).
     */
    protected $fillable = [
        'branch_id', 'title', 'body', 'body_html', 'send_email', 'is_public', 'publish_at', 'expires_at',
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

    /** The formatted message is cleaned on every save (AnnouncementHtml::clean), so nothing unsafe is ever stored. */
    protected function bodyHtml(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => ($clean = AnnouncementHtml::clean($value)) === '' ? null : $clean);
    }

    /** What members see: the formatted message (cleaned again on the way out), or the plain one with its line breaks. */
    public function richBody(): HtmlString
    {
        return AnnouncementHtml::render($this->body_html, $this->body);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** The one member a private message is for (null = a branch or all-branches post). */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function isPrivate(): bool
    {
        return $this->recipient_id !== null;
    }

    /**
     * The members this post is for: accounts with the member role in its branch (every branch for an all-branches post),
     * minus its author. A private message is for its recipient only. The one definition used to send it
     * (NotifyAnnouncementRecipients) and to count "Seen by X of Y".
     *
     * @return Builder<User>
     */
    public function audience(): Builder
    {
        if ($this->recipient_id !== null) {
            return User::query()->whereKey($this->recipient_id);
        }

        return User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', 'member'))
            ->when($this->branch_id !== null, fn ($q) => $q->where('users.branch_id', $this->branch_id))
            ->when($this->user_id !== null, fn ($q) => $q->where('users.id', '!=', $this->user_id));
    }

    /** Live = published already and not expired. */
    public function scopeLive(Builder $query): Builder
    {
        $table = $query->getModel()->getTable();

        return $query->whereNotNull("$table.publish_at")
            ->where("$table.publish_at", '<=', now())
            ->where(fn (Builder $q) => $q->whereNull("$table.expires_at")->orWhere("$table.expires_at", '>', now()));
    }

    /**
     * What a member sees: their own branch plus all-branch posts (no branch = only all-branch ones),
     * plus private messages addressed to them. Other members' private messages never match.
     */
    public function scopeForMember(Builder $query, User $user): Builder
    {
        $table = $query->getModel()->getTable();

        return $query->where(function (Builder $q) use ($user, $table) {
            $q->where(function (Builder $shared) use ($user, $table) {
                $shared->whereNull("$table.recipient_id")
                    ->where(function (Builder $scope) use ($user, $table) {
                        $scope->whereNull("$table.branch_id");

                        if ($user->branch_id !== null) {
                            $scope->orWhere("$table.branch_id", $user->branch_id);
                        }
                    });
            })->orWhere("$table.recipient_id", $user->getKey());
        });
    }

    /** Shared posts plus the viewer's own private messages (super-admin views that must not list everyone's private notes). */
    public function scopeNotPrivateToOthers(Builder $query, User $user): Builder
    {
        $table = $query->getModel()->getTable();

        return $query->where(fn (Builder $q) => $q->whereNull("$table.recipient_id")->orWhere("$table.recipient_id", $user->getKey()));
    }

    /** Never on the public site: public, and not a private message. */
    public function scopePublicSite(Builder $query): Builder
    {
        $table = $query->getModel()->getTable();

        return $query->where("$table.is_public", true)->whereNull("$table.recipient_id");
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
