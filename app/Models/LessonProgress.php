<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One member's result for one training lesson. Written only by App\Services\TrainingLessons. */
class LessonProgress extends Model
{
    protected $table = 'lesson_progress';

    // user_id, branch_id, completed_at, quiz_score and quiz_passed_at are set by TrainingLessons only, never mass assigned.
    protected $fillable = ['lesson', 'best_score'];

    protected function casts(): array
    {
        return [
            'best_score' => 'integer',
            'completed_at' => 'datetime',
            'quiz_score' => 'integer',
            'quiz_passed_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
