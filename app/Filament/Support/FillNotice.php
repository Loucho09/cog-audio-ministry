<?php

namespace App\Filament\Support;

use App\Support\FillResult;
use Filament\Notifications\Notification;

/** The admin pop-up after regular volunteers were filled in: spots filled, people told, who was skipped and why. */
final class FillNotice
{
    /** A long list would cover a phone screen, so only the first ones are named. */
    private const MAX_LINES = 8;

    public static function make(string $title, FillResult $result): Notification
    {
        $lines = $result->lines();
        $more = count($lines) - self::MAX_LINES;

        if ($more > 0) {
            $lines = [...array_slice($lines, 0, self::MAX_LINES), __('roster.regulars.more_skipped', ['count' => $more])];
        }

        return Notification::make()
            ->success()
            ->title($title)
            // Names are typed by people: escaped here, because the body is printed as HTML.
            ->body($lines === [] ? null : implode('<br>', array_map(e(...), $lines)))
            // Someone was skipped: it stays until it is read.
            ->duration($result->skipped === [] ? 8000 : 'persistent');
    }
}
