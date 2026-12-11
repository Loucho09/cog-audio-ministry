<?php

namespace App\Models;

use App\Enums\DutyStatus;
use App\Models\Concerns\BelongsToBranch;
use Database\Factories\DutyAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(DutyAssignmentFactory::class)]
class DutyAssignment extends Model
{
    use BelongsToBranch, HasFactory;

    protected $fillable = ['branch_id', 'event_id', 'duty_role_id', 'user_id', 'guest_name', 'assigned_by', 'status', 'responded_at'];

    protected function casts(): array
    {
        return [
            'status' => DutyStatus::class,
            'responded_at' => 'datetime',
            'notified_at' => 'datetime',
            'reminded_day_at' => 'datetime',
            'reminded_soon_at' => 'datetime',
        ];
    }

    public function isGuest(): bool
    {
        return $this->user_id === null && filled($this->guest_name);
    }

    /**
     * Given as already accepted by the regular fill (RegularVolunteers) and not answered by the member. Stays true while their
     * cover request is open. Every real answer sets responded_at: yes, "I can't", and covering for someone.
     */
    public function arrivedAccepted(): bool
    {
        return $this->user_id !== null && $this->responded_at === null
            && in_array($this->status, [DutyStatus::Accepted, DutyStatus::SwapRequested], true);
    }

    /** Accepted automatically and not answered: the member can still say "I can't" (DutyRosterService::respond). */
    public function isAutoAccepted(): bool
    {
        return $this->status === DutyStatus::Accepted && $this->arrivedAccepted();
    }

    /** The member has not answered: it waits for a reply, or it was accepted automatically. */
    public function isUnanswered(): bool
    {
        return $this->status === DutyStatus::Assigned || $this->isAutoAccepted();
    }

    /** A real member who was already sent this duty and did not say no: removing them needs a "you're off" message. */
    public function memberWasTold(): bool
    {
        return $this->user_id !== null && $this->notified_at !== null && $this->status !== DutyStatus::Declined;
    }

    protected function displayName(): Attribute
    {
        return Attribute::get(fn () => $this->isGuest()
            ? $this->guest_name.' (Guest)'
            : $this->user?->name);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function dutyRole(): BelongsTo
    {
        return $this->belongsTo(DutyRole::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function swaps(): HasMany
    {
        return $this->hasMany(DutySwap::class);
    }

    public function liveSwap(): ?DutySwap
    {
        return $this->swaps()->live()->latest('id')->first();
    }

    /** Same rule as isAutoAccepted(). */
    public function scopeAutoAccepted(Builder $query): Builder
    {
        return $query->where('status', DutyStatus::Accepted->value)->whereNotNull('user_id')->whereNull('responded_at');
    }

    /** Same rule as isUnanswered(). */
    public function scopeUnanswered(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('status', DutyStatus::Assigned->value)
            ->orWhere(fn (Builder $auto) => $auto->autoAccepted()));
    }

    /** Still serving: not declined, and not replaced by an approved swap. SwapRequested stays active. */
    public function scopeDeclined(Builder $query): Builder
    {
        return $query->where('status', DutyStatus::Declined->value);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', [DutyStatus::Declined->value, DutyStatus::Swapped->value]);
    }
}
