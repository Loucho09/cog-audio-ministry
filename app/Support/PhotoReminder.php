<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\ProfilePhotoReminder;
use Throwable;

/** Everyone needs a profile photo: a reminder on their home page and one in-app notice, until they add one. */
final class PhotoReminder
{
    public static function needed(?User $user): bool
    {
        return $user !== null && blank($user->avatar_path);
    }

    /** Once per account: no second notice, read or not. Never stops a sign-in. */
    public static function notifyOnce(User $user): void
    {
        try {
            if (! self::needed($user) || $user->notifications()->where('type', ProfilePhotoReminder::class)->exists()) {
                return;
            }

            $user->notify(new ProfilePhotoReminder);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
