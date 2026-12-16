<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One admin's place in one page tutorial (App\Support\AdminTutorials). step = the step they were last on, furthest = how many steps
 * they have seen, total = how many steps the tutorial showed them. completed_at is the first time they finished it; replaying never
 * clears it.
 */
class AdminTutorialProgress extends Model
{
    protected $table = 'admin_tutorial_progress';

    protected $fillable = ['tutorial', 'step', 'furthest', 'total', 'times_completed', 'completed_at', 'last_seen_at'];

    protected function casts(): array
    {
        return [
            'step' => 'integer',
            'furthest' => 'integer',
            'total' => 'integer',
            'times_completed' => 'integer',
            'completed_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function percent(): int
    {
        if ($this->completed_at !== null) {
            return 100;
        }

        return $this->total > 0 ? min(99, (int) floor($this->furthest * 100 / $this->total)) : 0;
    }
}
