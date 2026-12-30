<?php

namespace App\Support;

use App\Models\JoinApplication;

/**
 * Try-a-Sunday on the week board: applicants who asked to visit a service first, shown on that service's event card
 * so the team can welcome them and add a guest seat if they want. Only pending or approved applications of the
 * board's branch; the visit date is the service's next date after the application was sent.
 */
class RosterVisitors
{
    /** @return array<int, list<string>> event id => applicant names */
    public static function forWeek(WeekView $week): array
    {
        $events = $week->cards->pluck('event')->filter(fn ($event) => $event->service_id !== null);
        if ($events->isEmpty()) {
            return [];
        }

        $tz = config('app.timezone');
        $byServiceDay = $events->groupBy(fn ($event) => $event->service_id.'|'.$event->starts_at->timezone($tz)->toDateString());

        $visitors = [];
        JoinApplication::query()
            ->where('branch_id', $week->branch->id)
            ->whereIn('status', [JoinApplication::STATUS_PENDING, JoinApplication::STATUS_APPROVED])
            ->whereIn('visit_service_id', $events->pluck('service_id')->unique())
            // A weekly service's next date is at most 7 days after the application.
            ->whereBetween('created_at', [$week->monday->subDays(8), $week->monday->addDays(7)])
            ->with('visitService')
            ->orderBy('created_at')
            ->get(['id', 'full_name', 'visit_service_id', 'created_at', 'status', 'branch_id'])
            ->each(function (JoinApplication $application) use ($byServiceDay, $tz, &$visitors) {
                $date = $application->visitService?->nextOccurrence($application->created_at)?->timezone($tz)->toDateString();
                foreach ($byServiceDay->get($application->visit_service_id.'|'.$date, []) as $event) {
                    $visitors[$event->id][] = $application->full_name;
                }
            });

        return $visitors;
    }
}
