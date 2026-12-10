<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Plain-English "how long ago" for the admin home: "today" / "2 days ago" (To do lines) and the Recent activity times
 * ("10 min ago", "1 hour ago", "Today", "2 days ago"). Counted in the app timezone.
 */
final class AgoLabel
{
    /** Whole calendar days from $at to today (0 = today). */
    public static function days(CarbonInterface $at): int
    {
        $tz = config('app.timezone');

        return max(0, (int) $at->copy()->timezone($tz)->startOfDay()->diffInDays(now()->timezone($tz)->startOfDay()));
    }

    /** "today" / "1 day ago" / "5 days ago". */
    public static function daysAgo(CarbonInterface $at): string
    {
        $days = self::days($at);

        return $days === 0 ? __('terms.admin_home.ago.today') : trans_choice('terms.admin_home.ago.days_ago', $days, ['count' => $days]);
    }

    /** "today" / "1 day" / "5 days" (phone, where space is short). */
    public static function daysShort(CarbonInterface $at): string
    {
        $days = self::days($at);

        return $days === 0 ? __('terms.admin_home.ago.today') : trans_choice('terms.admin_home.ago.days', $days, ['count' => $days]);
    }

    /** Recent activity time: minutes, then hours (up to 3), then "Today" / "Yesterday" / "2 days ago". */
    public static function activity(CarbonInterface $at): string
    {
        $minutes = (int) max(0, $at->diffInMinutes(now(), true));

        return match (true) {
            $minutes < 1 => __('terms.admin_home.ago.now'),
            $minutes < 60 => __('terms.admin_home.ago.min', ['count' => $minutes]),
            $minutes < 180 => trans_choice('terms.admin_home.ago.hr', intdiv($minutes, 60), ['count' => intdiv($minutes, 60)]),
            self::days($at) === 0 => __('terms.admin_home.ago.today_line'),
            self::days($at) === 1 => __('terms.admin_home.ago.yesterday'),
            default => self::daysAgo($at),
        };
    }
}
