<?php

namespace App\Support;

use Throwable;

class ImageUrl
{
    /**
     * Paths starting with "images/" are bundled files under public/ (asset()).
     * Any other path is an upload on the photo disk (App\Support\PhotoDisk).
     * A wrong PHOTO_DISK is reported and gives no photo, so it never takes the homepage down.
     */
    public static function for(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        try {
            return PhotoDisk::get()->url($path);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
