<?php

namespace App\Models;

use App\Services\PracticeSongs;
use App\Support\PhotoDisk;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Throwable;

/**
 * A song an admin uploaded for the mixer simulator: one file (on Track) or one file per mixer channel.
 * Shared with every branch; branch_id is the uploader's branch, for the record and edit rights (PracticeSongPolicy).
 */
class PracticeSong extends Model
{
    protected $fillable = ['title', 'artist', 'uploaded_by', 'branch_id'];

    protected static function booted(): void
    {
        // Track by track first (each removes its own file), then the folder, for anything left behind.
        static::deleting(fn (PracticeSong $song) => $song->tracks()->get()->each->delete());
        static::deleted(function (PracticeSong $song) {
            try {
                PhotoDisk::get()->deleteDirectory(PracticeSongs::directoryFor($song));
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(PracticeSongTrack::class)->orderBy('sort')->orderBy('id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
