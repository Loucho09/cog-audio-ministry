<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Throwable;

/**
 * A member's own profile photo: turned upright, cut to a centred square, saved small on the photo disk (PhotoDisk).
 * Never asks the disk for a server path or per-file visibility (it may be a bucket).
 */
final class ProfilePhoto
{
    public const SIZE = 320;

    public const FOLDER = 'avatars';

    /** Saves the new photo, then removes the old one. False when the picture could not be read or saved; nothing changes then. */
    public static function replace(User $user, UploadedFile $file): bool
    {
        $bytes = self::square($file);

        if ($bytes === null) {
            return false;
        }

        [$data, $extension] = $bytes;
        $path = self::FOLDER.'/'.Str::random(40).'.'.$extension;

        try {
            if (! PhotoDisk::get()->put($path, $data)) {
                return false;
            }
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        $old = $user->avatar_path;
        $user->forceFill(['avatar_path' => $path])->save();
        self::deleteFile($old);

        return true;
    }

    public static function remove(User $user): void
    {
        $old = $user->avatar_path;
        $user->forceFill(['avatar_path' => null])->save();
        self::deleteFile($old);
    }

    public static function url(?User $user): ?string
    {
        return $user && filled($user->avatar_path) ? ImageUrl::for($user->avatar_path) : null;
    }

    /** @return array{0: string, 1: string}|null The encoded square and its extension. */
    private static function square(UploadedFile $file): ?array
    {
        $source = $file->getRealPath();
        $raw = $source ? @file_get_contents($source, false, null, 0, GalleryThumbnail::MAX_BYTES + 1) : false;

        if (! is_string($raw) || $raw === '' || strlen($raw) > GalleryThumbnail::MAX_BYTES) {
            return null;
        }

        $info = @getimagesizefromstring($raw);

        // Same limit as the gallery, so a huge picture never runs the server out of memory.
        if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > GalleryThumbnail::MAX_PIXELS) {
            return null;
        }

        $image = @imagecreatefromstring($raw);
        unset($raw);

        if ($image === false) {
            return null;
        }

        try {
            $side = min(imagesx($image), imagesy($image));
            $square = imagecreatetruecolor(self::SIZE, self::SIZE);
            imagealphablending($square, false);
            imagesavealpha($square, true);
            imagecopyresampled($square, $image, 0, 0, intdiv(imagesx($image) - $side, 2), intdiv(imagesy($image) - $side, 2), self::SIZE, self::SIZE, $side, $side);

            // The centre square stays the centre square when turned, so turn the small copy (less memory).
            if ($info[2] === IMAGETYPE_JPEG) {
                $square = GalleryThumbnail::applyOrientation($square, GalleryThumbnail::jpegOrientation($source));
            }

            ob_start();
            try {
                $webp = function_exists('imagewebp');
                $ok = $webp ? imagewebp($square, null, 82) : imagejpeg($square, null, 85);
            } finally {
                $data = (string) ob_get_clean();
                imagedestroy($square);
            }

            return $ok && $data !== '' ? [$data, $webp ? 'webp' : 'jpg'] : null;
        } catch (Throwable $e) {
            report($e);

            return null;
        } finally {
            imagedestroy($image);
        }
    }

    private static function deleteFile(?string $path): void
    {
        // Only our own folder: never a bundled image or another upload.
        if (blank($path) || ! str_starts_with($path, self::FOLDER.'/') || str_contains($path, '..')) {
            return;
        }

        try {
            PhotoDisk::get()->delete($path);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
