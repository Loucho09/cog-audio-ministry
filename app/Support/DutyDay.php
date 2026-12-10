<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** A duty's day in the words people use, always in the app timezone. */
final class DutyDay
{
    /** "Can you serve today / tomorrow / this Sunday / on Sat, Dec 19?" */
    public static function question(CarbonInterface $start): string
    {
        $day = $start->copy()->timezone(config('app.timezone'));
        $days = self::daysUntil($start);

        return match (true) {
            $days <= 0 => __('terms.home.ask_today'),
            $days === 1 => __('terms.home.ask_tomorrow'),
            $days < 7 => __('terms.home.ask_weekday', ['day' => $day->translatedFormat('l')]),
            default => __('terms.home.ask_date', ['date' => $day->format('D, M j')]),
        };
    }

    /** "today", "tomorrow", "in 5 days" */
    public static function away(CarbonInterface $start): string
    {
        $days = self::daysUntil($start);

        return match (true) {
            $days <= 0 => __('terms.duty_card.today'),
            $days === 1 => __('terms.duty_card.tomorrow'),
            default => trans_choice('terms.duty_card.in_days', $days, ['count' => $days]),
        };
    }

    private static function daysUntil(CarbonInterface $start): int
    {
        $tz = config('app.timezone');

        return (int) now($tz)->startOfDay()->diffInDays($start->copy()->timezone($tz)->startOfDay(), false);
    }
}
