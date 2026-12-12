<?php

namespace App\Support;

use App\Models\DutyAssignment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * A member's own "My duties" calendar feed: a private link with a random token (users.calendar_token) that phone and
 * Google calendars can subscribe to without signing in. Making a new link replaces the token, so the old link stops working.
 * The feed holds only the member's own duties (not declined or swapped), from 30 days back.
 */
class DutyCalendar
{
    private const DAYS_BACK = 30;

    private const LIMIT = 300;

    /** Fallback length when an event has no end time. */
    private const DEFAULT_MINUTES = 90;

    public static function tokenFor(User $user): string
    {
        if (blank($user->calendar_token)) {
            self::reset($user);
        }

        return $user->calendar_token;
    }

    public static function reset(User $user): void
    {
        $user->forceFill(['calendar_token' => Str::random(40)])->save();
    }

    public static function url(User $user): string
    {
        return route('duties.calendar', ['token' => self::tokenFor($user)]);
    }

    /** The same address with webcal://, which phones open as "subscribe" instead of a one-time download. */
    public static function webcalUrl(User $user): string
    {
        return preg_replace('#^https?://#', 'webcal://', self::url($user));
    }

    public static function googleUrl(User $user): string
    {
        return 'https://calendar.google.com/calendar/r?cid='.urlencode(self::webcalUrl($user));
    }

    public static function build(User $user, ?CarbonImmutable $now = null): string
    {
        $now ??= CarbonImmutable::now();
        $tz = config('app.timezone');
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';

        $duties = DutyAssignment::query()
            ->select('duty_assignments.*')
            ->join('events', 'events.id', '=', 'duty_assignments.event_id')
            ->where('duty_assignments.user_id', $user->id)
            ->active()
            ->where('events.starts_at', '>=', $now->subDays(self::DAYS_BACK))
            ->with(['event.branch', 'dutyRole'])
            ->orderBy('events.starts_at')
            ->limit(self::LIMIT)
            ->get();

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//COG Audio Ministry//My duties//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.ServiceIcs::escape(__('roster.calendar.name')),
            'X-WR-TIMEZONE:'.$tz,
            'REFRESH-INTERVAL;VALUE=DURATION:PT6H',
            'X-PUBLISHED-TTL:PT6H',
        ];

        foreach ($duties as $duty) {
            $event = $duty->event;
            $start = CarbonImmutable::parse($event->starts_at)->utc();
            $end = $event->ends_at ? CarbonImmutable::parse($event->ends_at)->utc() : $start->addMinutes(self::DEFAULT_MINUTES);
            $branch = $event->branch;
            $location = filled($branch?->address) ? $branch->address : $branch?->name;
            $role = $duty->dutyRole?->name ?? __('roster.calendar.duty');

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:duty-'.$duty->id.'@'.$host;
            $lines[] = 'DTSTAMP:'.$now->utc()->format('Ymd\THis\Z');
            $lines[] = 'DTSTART:'.$start->format('Ymd\THis\Z');
            $lines[] = 'DTEND:'.$end->format('Ymd\THis\Z');
            $lines[] = 'SUMMARY:'.ServiceIcs::escape(__('roster.calendar.summary', ['role' => $role, 'event' => $event->name]));
            if (filled($location)) {
                $lines[] = 'LOCATION:'.ServiceIcs::escape($location);
            }
            $lines[] = 'DESCRIPTION:'.ServiceIcs::escape(__('roster.calendar.description', ['url' => route('dashboard')]));
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map(ServiceIcs::fold(...), $lines))."\r\n";
    }
}
