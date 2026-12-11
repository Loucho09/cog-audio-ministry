<?php

namespace App\Support;

use Illuminate\Notifications\DatabaseNotification;

/** The words shown for one notification: the bell item, the notifications page and the live pop-up all use this. */
final class NoticeText
{
    /** The main line (the notification message). */
    public static function title(DatabaseNotification $notification): string
    {
        return (string) ($notification->data['message'] ?? '');
    }

    /** "Wants to serve in: X" on join applications, else null. */
    public static function role(DatabaseNotification $notification): ?string
    {
        $data = $notification->data;

        return ($data['type'] ?? null) === 'join_application' && filled($data['role'] ?? null)
            ? __('Wants to serve in').': '.$data['role']
            : null;
    }

    /** "Duty: Sat, Dec 6, 5:30 PM" on duty notifications, else null. */
    public static function dutyTime(DatabaseNotification $notification): ?string
    {
        $start = NoticeTime::dutyStart($notification->data);

        return $start ? __('terms.notice.duty_time', ['time' => $start->format('D, M j, g:i A')]) : null;
    }

    /**
     * "Sun, Dec 6, 7:30 PM · Sound" for each duty of a "You have 4 duties" notification (DutiesAssigned), else an empty list.
     *
     * @return list<string>
     */
    public static function duties(DatabaseNotification $notification): array
    {
        $duties = $notification->data['duties'] ?? null;

        if (! is_array($duties)) {
            return [];
        }

        return collect($duties)->filter(fn ($duty) => is_array($duty))
            ->map(fn (array $duty) => collect([NoticeTime::dutyStart($duty)?->format('D, M j, g:i A'), (string) ($duty['role'] ?? '')])->filter()->implode(' · '))
            ->filter()->values()->all();
    }

    /** The one second line for the pop-up: the duty time (the first one of several), else the role line, else an empty string. */
    public static function text(DatabaseNotification $notification): string
    {
        $first = self::duties($notification)[0] ?? null;

        return self::dutyTime($notification)
            ?? ($first !== null ? __('terms.notice.first_duty', ['duty' => $first]) : null)
            ?? self::role($notification) ?? '';
    }
}
