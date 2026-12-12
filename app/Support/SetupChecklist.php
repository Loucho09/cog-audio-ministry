<?php

namespace App\Support;

use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\SetupCheck;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The setup checklist of a service: the duty team ticks each item on the day, leaders see what was missed (Reports page).
 * Items are fixed here; labels live in lang/en/roster.php (setup.items).
 */
class SetupChecklist
{
    public const ITEMS = ['mics', 'batteries', 'livestream'];

    /** @return array<string, string> item key => label */
    public static function labels(): array
    {
        return collect(self::ITEMS)->mapWithKeys(fn (string $item) => [$item => __('roster.setup.items.'.$item)])->all();
    }

    /** @return Collection<string, SetupCheck> ticked items of the event, keyed by item */
    public function checks(Event $event): Collection
    {
        return SetupCheck::query()->where('event_id', $event->id)->with('user:id,name')->get()->keyBy('item');
    }

    /** The checklist is open on the day of the service until it ends (app time zone). */
    public function isOpen(Event $event): bool
    {
        $tz = config('app.timezone');
        $now = now($tz);

        return $event->starts_at !== null
            && $event->starts_at->copy()->timezone($tz)->isSameDay($now)
            && ($event->ends_at === null || $event->ends_at->isFuture());
    }

    /** Someone serving on the event, or an admin who can manage its branch. */
    public function canTick(User $user, Event $event): bool
    {
        if ($user->hasRole('super-admin') || ($user->hasRole('branch-admin') && (int) $user->branch_id === (int) $event->branch_id)) {
            return true;
        }

        return DutyAssignment::query()->active()->where('event_id', $event->id)->where('user_id', $user->id)->exists();
    }

    public function toggle(Event $event, string $item, User $user): bool
    {
        $existing = SetupCheck::query()->where('event_id', $event->id)->where('item', $item)->first();

        if ($existing) {
            $existing->delete();

            return false;
        }

        SetupCheck::query()->firstOrCreate(
            ['event_id' => $event->id, 'item' => $item],
            ['user_id' => $user->id, 'checked_at' => now()],
        );

        return true;
    }

    /**
     * Services that already ended in the period and had people on duty, with the items nobody ticked.
     * Branch-admins only see their own branch; a super-admin may pick one.
     *
     * @return Collection<int, array{event: Event, missed: array<int, string>}>
     */
    public function report(User $viewer, ReportFilter $filter, int $limit = 30): Collection
    {
        $branchId = $viewer->hasRole('super-admin') ? $filter->branchId : $viewer->branch_id;

        $events = Event::query()
            ->when($branchId !== null, fn (Builder $q) => $q->where('branch_id', $branchId))
            ->whereBetween('starts_at', [$filter->from, $filter->to])
            ->where('ends_at', '<', now())
            ->whereHas('assignments', fn (Builder $q) => $q->active()->whereNotNull('user_id'))
            ->with('branch:id,name')
            ->orderByDesc('starts_at')
            ->limit($limit)
            ->get();

        $ticked = SetupCheck::query()->whereIn('event_id', $events->pluck('id'))->get()->groupBy('event_id');
        $labels = self::labels();

        return $events->map(fn (Event $event) => [
            'event' => $event,
            'missed' => array_values(array_diff_key($labels, array_flip($ticked->get($event->id, collect())->pluck('item')->all()))),
        ]);
    }
}
