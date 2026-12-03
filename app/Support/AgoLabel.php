<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Plain-English "how long ago" for the admin home: "today" / "2 days ago" (To do lines) and the mono activity times
 * "10 MIN", "1 HR", "TODAY" (PC) or "10 MIN AGO", "1 HR AGO", "TODAY" (tablet, phone). Counted in the app timezone.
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

    /** Mono activity time. $withAgo adds "AGO" to minutes, hours and days (tablet and phone). */
    public static function activity(CarbonInterface $at, bool $withAgo = false): string
    {
        $minutes = (int) max(0, $at->diffInMinutes(now(), true));
        $suffix = $withAgo ? '_ago' : '';

        return match (true) {
            $minutes < 1 => __('terms.admin_home.ago.now'),
            $minutes < 60 => __('terms.admin_home.ago.min'.$suffix, ['count' => $minutes]),
            $minutes < 180 => __('terms.admin_home.ago.hr'.$suffix, ['count' => intdiv($minutes, 60)]),
            self::days($at) === 0 => __('terms.admin_home.ago.today_caps'),
            self::days($at) === 1 => __('terms.admin_home.ago.yesterday'),
            default => __('terms.admin_home.ago.day'.$suffix, ['count' => self::days($at)]),
        };
    }
}
