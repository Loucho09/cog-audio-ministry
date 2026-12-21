<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Editable text of one training lesson (Training v2 slice 2). The key names its code guide in config/training.php and
 * is never mass assigned or edited; lessons are never created or deleted in the app (unpublish instead).
 * Written through App\Services\TrainingLessons::updateContent; read only through TrainingLessons.
 */
class TrainingLesson extends Model
{
    protected $fillable = ['title', 'summary', 'minutes', 'position', 'published'];

    protected function casts(): array
    {
        return ['minutes' => 'integer', 'position' => 'integer', 'published' => 'boolean'];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(TrainingQuizQuestion::class)->orderBy('position')->orderBy('id');
    }
}
