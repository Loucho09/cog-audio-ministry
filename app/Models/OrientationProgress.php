<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One member's Stage 1 orientation progress. Written only by App\Services\TrainingLessons. */
class OrientationProgress extends Model
{
    protected $table = 'orientation_progress';

    // Every column is set by TrainingLessons (forceFill), never mass assigned.
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'sections_read' => 'array',
            'best_score' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
