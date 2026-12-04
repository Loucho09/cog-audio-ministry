<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Throwable;

/** Times shown on a notification item (bell + notifications page), in the app timezone. */
final class NoticeTime
{
    /** When the notification was sent. */
    public static function sent(DatabaseNotification $notification): ?CarbonInterface
    {
        return $notification->created_at?->copy()->timezone(config('app.timezone'));
    }

    /**
     * The duty start stored in duty notifications (ISO 8601 `starts_at`), or null when there is none or it cannot be read.
     *
     * @param  array<string, mixed>  $data
     */
    public static function dutyStart(array $data): ?CarbonInterface
    {
        if (blank($data['starts_at'] ?? null)) {
            return null;
        }

        try {
            return Carbon::parse((string) $data['starts_at'])->timezone(config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }
}
