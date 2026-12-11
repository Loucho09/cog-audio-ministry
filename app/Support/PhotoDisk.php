<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * The disk that holds team and gallery photos: PHOTO_DISK, "public" by default.
 *
 * It may be a bucket, so never ask it for a server path, and never ask for "public" files: Laravel Cloud buckets
 * (Cloudflare R2) are public as a whole and refuse per-file visibility.
 */
final class PhotoDisk
{
    public static function name(): string
    {
        return config('filesystems.photos');
    }

    public static function get(): Filesystem
    {
        return Storage::disk(self::name());
    }
}
