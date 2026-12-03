<?php

namespace App\Support;

use App\Models\Event;

/**
 * How the admin home names a service in its short lists (Services this week, the To do hints).
 * Long "Sat Empowered Night", medium "Sat Empowered", short "Sat". A service named after its day ("Sunday Service")
 * is told apart by its time instead, at every length: "Sun 11:30 AM". Spec: docs/design/admin-dashboard/reference/DESIGN-LOCK.md.
 */
final class ServiceLabel
{
    public const LONG = 'long';

    public const MEDIUM = 'medium';

    public const SHORT = 'short';

    public static function for(Event $event, string $size = self::LONG): string
    {
        $start = $event->starts_at->copy()->timezone(config('app.timezone'));
        $day = $start->format('D');
        $name = trim((string) $event->name);

        if ($name === '' || str_starts_with(mb_strtolower($name), mb_strtolower($start->format('l')))) {
            return $day.' '.$start->format('g:i A');
        }

        return match ($size) {
            self::SHORT => $day,
            self::MEDIUM => $day.' '.preg_split('/\s+/', $name)[0],
            default => $day.' '.$name,
        };
    }
}
