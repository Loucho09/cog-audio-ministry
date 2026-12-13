<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * "Report a problem" from a signed-in member or admin, kept as a ticket: a status, the resolution and a history (ProblemReportEvent).
 * Only super-admin manages these (App\Services\TicketFlow); the member who sent it follows it on My reports. Nothing is ever deleted.
 */
class ProblemReport extends Model
{
    public const OPEN = 'open';

    public const IN_PROGRESS = 'in_progress';

    public const RESOLVED = 'resolved';

    public const UNRESOLVED = 'unresolved';

    public const CLOSED = 'closed';

    public const ARCHIVED = 'archived';

    public const STATUSES = [self::OPEN, self::IN_PROGRESS, self::RESOLVED, self::UNRESOLVED, self::CLOSED, self::ARCHIVED];

    /** Still needs an admin: counted on the menu badge. */
    public const ACTIVE = [self::OPEN, self::IN_PROGRESS, self::UNRESOLVED];

    protected $fillable = ['page_url', 'message'];

    protected $attributes = ['status' => self::OPEN];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime', 'status_changed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ProblemReportEvent::class)->oldest()->orderBy('id');
    }

    /** @param  Builder<ProblemReport>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', self::ACTIVE);
    }

    public static function label(?string $status): string
    {
        return __('terms.tickets.status.'.($status ?? self::OPEN));
    }

    /** Filament color for a status badge. */
    public static function color(?string $status): string
    {
        return match ($status) {
            self::IN_PROGRESS => 'info',
            self::RESOLVED => 'success',
            self::UNRESOLVED => 'danger',
            self::CLOSED, self::ARCHIVED => 'gray',
            default => 'warning',
        };
    }

    public function statusLabel(): string
    {
        return self::label($this->status);
    }

    /** The member can reopen a report that was resolved, left unresolved or closed (not archived). */
    public function canBeReopenedByMember(): bool
    {
        return in_array($this->status, [self::RESOLVED, self::UNRESOLVED, self::CLOSED], true);
    }

    /** "#12" */
    public function number(): string
    {
        return '#'.$this->id;
    }
}
