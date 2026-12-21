<?php

namespace App\Models;

use App\Support\PhotoDisk;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

/**
 * One audio file of a practice song, played on one mixer channel (a key of config('training.simulator_channels')).
 * path, size and mime are set from the upload by App\Services\PracticeSongs, never from form input.
 */
class PracticeSongTrack extends Model
{
    protected $fillable = ['channel', 'path', 'original_name', 'size', 'mime', 'sort'];

    protected function casts(): array
    {
        return ['size' => 'integer', 'sort' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updated(function (PracticeSongTrack $track) {
            if ($track->wasChanged('path')) {
                self::deleteFile($track->getOriginal('path'));
            }
        });
        static::deleted(fn (PracticeSongTrack $track) => self::deleteFile($track->path));
    }

    private static function deleteFile(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        try {
            PhotoDisk::get()->delete($path);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function song(): BelongsTo
    {
        return $this->belongsTo(PracticeSong::class, 'practice_song_id');
    }
}
