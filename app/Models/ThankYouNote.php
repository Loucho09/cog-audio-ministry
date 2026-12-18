<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Database\Factories\ThankYouNoteFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A short "thank you" from one person to a member, shown on the branch Thanks wall (App\Services\ThankYouNotes).
 * hidden_at / hidden_by are set only through the service (never mass assignable).
 */
#[UseFactory(ThankYouNoteFactory::class)]
class ThankYouNote extends Model
{
    use BelongsToBranch, HasFactory;

    public const MAX_LENGTH = 280;

    protected $fillable = ['branch_id', 'sender_id', 'recipient_id', 'event_id', 'body'];

    protected function casts(): array
    {
        return ['hidden_at' => 'datetime'];
    }

    /** Notes nobody has hidden. */
    public function scopeShown(Builder $query): Builder
    {
        return $query->whereNull('hidden_at');
    }

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function hiddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by');
    }
}
