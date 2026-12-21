<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One question of a lesson quiz. correct_index is the server-only answer key: hidden from every serialisation. */
class TrainingQuizQuestion extends Model
{
    protected $fillable = ['position', 'question', 'options', 'correct_index', 'active'];

    protected $hidden = ['correct_index'];

    protected function casts(): array
    {
        return ['options' => 'array', 'correct_index' => 'integer', 'position' => 'integer', 'active' => 'boolean'];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(TrainingLesson::class, 'training_lesson_id');
    }
}
