<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A member's phone said they arrived at a church, and the welcome message was shown. Only the time, never where they were. */
class ChurchArrival extends Model
{
    use MassPrunable;

    protected $fillable = ['user_id', 'branch_id', 'arrived_at'];

    protected function casts(): array
    {
        return ['arrived_at' => 'datetime'];
    }

    /** Kept 90 days, only to stop repeat welcomes and count arrivals; then removed. */
    public function prunable(): Builder
    {
        return static::query()->where('arrived_at', '<', now()->subDays(90));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
