<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A serving milestone a member reached (10, 25, 50 services). One row each, so the thank-you goes out once. */
class ServingMilestone extends Model
{
    public const STEPS = [10, 25, 50];

    protected $fillable = ['user_id', 'milestone', 'reached_at'];

    protected function casts(): array
    {
        return ['reached_at' => 'datetime', 'milestone' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
