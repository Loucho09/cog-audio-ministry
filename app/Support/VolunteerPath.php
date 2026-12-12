<?php

namespace App\Support;

use App\Enums\DutyStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * New volunteer path for members approved from a join application: a welcome talk, shadowing one service,
 * then a first duty of their own. Admins tick the first two; the third is the first accepted duty of a service that has ended.
 * Members approved before this existed have no path_started_at, so they are never on the path.
 */
class VolunteerPath
{
    public const STEPS = ['welcome', 'shadow', 'first_duty'];

    /** @return array<string, ?Carbon>|null step => when it was done; null when the member is not on the path */
    public static function steps(User $user): ?array
    {
        if ($user->path_started_at === null) {
            return null;
        }

        return [
            'welcome' => $user->welcomed_at,
            'shadow' => $user->shadowed_at,
            'first_duty' => self::firstDuty($user),
        ];
    }

    /** Members still on the path: started, and at least one step open. */
    public static function inProgress(Builder $query): Builder
    {
        return $query->whereNotNull('path_started_at')
            ->where(fn (Builder $q) => $q->whereNull('welcomed_at')
                ->orWhereNull('shadowed_at')
                ->orWhereDoesntHave('dutyAssignments', fn (Builder $d) => self::servedDuty($d)));
    }

    public static function isDone(User $user): bool
    {
        $steps = self::steps($user);

        return $steps !== null && ! in_array(null, $steps, true);
    }

    /** How many of the three steps are done, or null when not on the path. */
    public static function doneCount(User $user): ?int
    {
        $steps = self::steps($user);

        return $steps === null ? null : count(array_filter($steps));
    }

    /** Admin ticks a manual step; the first duty can't be ticked by hand. */
    public static function mark(User $user, string $step, bool $done = true): void
    {
        $column = match ($step) {
            'welcome' => 'welcomed_at',
            'shadow' => 'shadowed_at',
        };

        $user->forceFill([$column => $done ? now() : null])->save();
    }

    private static function firstDuty(User $user): ?Carbon
    {
        $ends = $user->dutyAssignments()
            ->where(fn (Builder $d) => self::servedDuty($d))
            ->join('events', 'events.id', '=', 'duty_assignments.event_id')
            ->min('events.ends_at');

        return $ends === null ? null : Carbon::parse($ends);
    }

    private static function servedDuty(Builder $query): Builder
    {
        return $query->where('duty_assignments.status', DutyStatus::Accepted->value)
            ->whereHas('event', fn (Builder $e) => $e->where('ends_at', '<', now()));
    }
}
