<?php

namespace App\Services;

use App\Enums\DutyStatus;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * "My serving history" (brain/Features/serving-history.md). Served means an accepted duty of a service that already ended,
 * counted once per event. The same rule feeds the member's history, the admin Served column and the milestone thank-yous
 * (SendServingMilestones).
 */
class ServingHistory
{
    public const PER_PAGE = 10;

    /** The most pages "Show more" may open at once. */
    private const MAX_PAGES = 100;

    /** Accepted duties of real members on events that already ended (joined with events). */
    public static function servedDuties(): Builder
    {
        return DutyAssignment::query()
            ->join('events', 'events.id', '=', 'duty_assignments.event_id')
            ->whereNotNull('duty_assignments.user_id')
            ->where('duty_assignments.status', DutyStatus::Accepted->value)
            ->where('events.ends_at', '<', now());
    }

    /** Adds served_count to a users query, as one subquery (no N+1). */
    public static function withServedCount(Builder $users): Builder
    {
        return $users->addSelect(['served_count' => self::servedDuties()
            ->whereColumn('duty_assignments.user_id', 'users.id')
            ->selectRaw('count(distinct duty_assignments.event_id)')]);
    }

    /** @return array{all: int, year: int} services served ever and this calendar year (app timezone, Asia/Manila) */
    public function totals(User $user): array
    {
        $mine = fn () => self::servedDuties()->where('duty_assignments.user_id', $user->id);
        $now = now(config('app.timezone'));

        return [
            'all' => $mine()->distinct()->count('duty_assignments.event_id'),
            'year' => $mine()->whereBetween('events.starts_at', [$now->copy()->startOfYear(), $now->copy()->endOfYear()])
                ->distinct()->count('duty_assignments.event_id'),
        ];
    }

    /**
     * The services the member served, newest first, one row per event: the first $pages × 10.
     *
     * @return array{rows: Collection<int, array{event: Event, roles: string}>, next: ?int} next: the page for "Show more", null at the end
     */
    public function history(User $user, int $pages = 1): array
    {
        $pages = max(1, min($pages, self::MAX_PAGES));
        $limit = $pages * self::PER_PAGE;

        $events = Event::query()
            ->with('branch')
            ->whereIn('id', self::servedDuties()->where('duty_assignments.user_id', $user->id)->select('duty_assignments.event_id'))
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->limit($limit + 1)
            ->get();

        $more = $events->count() > $limit;
        $events = $events->take($limit);

        $roles = DutyAssignment::query()
            ->with('dutyRole')
            ->where('user_id', $user->id)
            ->where('status', DutyStatus::Accepted->value)
            ->whereIn('event_id', $events->modelKeys())
            ->orderBy('id')
            ->get()
            ->groupBy('event_id');

        return [
            'rows' => $events->map(fn (Event $event) => [
                'event' => $event,
                'roles' => $roles->get($event->id, collect())->map(fn (DutyAssignment $duty) => $duty->dutyRole?->name)->filter()->unique()->implode(', '),
            ]),
            'next' => $more ? $pages + 1 : null,
        ];
    }
}
