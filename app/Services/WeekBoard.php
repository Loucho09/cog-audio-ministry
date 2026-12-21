<?php

namespace App\Services;

use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Enums\TrainingLevel;
use App\Exceptions\RosterRuleViolation;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\DutySwap;
use App\Models\Event;
use App\Models\MemberUnavailability;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Notifications\DutyAssigned;
use App\Notifications\DutyRemoved;
use App\Support\CopyWeekResult;
use App\Support\Seat;
use App\Support\WeekView;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The admin week board: one week, one branch, all its seats. The board page only prints what this returns.
 *
 * Scoping: a branch-admin always gets their own branch (asking for another branch id is a 403); the super-admin
 * picks a branch (default: the main one). Reads go through Event/DutySwap/DutyAssignment::visibleTo and
 * DutyRosterService::seatsBetween; assigning reuses DutyRosterService::assign, so the conflict, availability
 * and guest rules are not copied here. Members and branch-less admins are refused (RosterRuleViolation).
 */
class WeekBoard
{
    public function __construct(private DutyRosterService $roster) {}

    /** Monday 00:00 (app timezone) of the week that holds the given day. */
    public static function mondayOf(?string $day = null): CarbonImmutable
    {
        $tz = config('app.timezone');

        try {
            $date = $day ? CarbonImmutable::parse($day, $tz) : CarbonImmutable::now($tz);
        } catch (Throwable) {
            $date = CarbonImmutable::now($tz);
        }

        return $date->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
    }

    /**
     * @throws RosterRuleViolation when the person may not run a roster, or has no branch to run
     * @throws AuthorizationException when a branch-admin asks for another branch (403)
     */
    public function branchFor(User $admin, ?int $branchId = null): Branch
    {
        if (! $admin->isAdminRole()) {
            throw new RosterRuleViolation('Only admins can manage the roster.');
        }

        if (! $admin->hasRole('super-admin') && $branchId !== null && $branchId !== (int) $admin->branch_id) {
            throw new AuthorizationException('That branch is not yours to manage.');
        }

        if ($admin->hasRole('super-admin')) {
            $branch = ($branchId ? Branch::query()->find($branchId) : null)
                ?? Branch::query()->where('is_main', true)->first()
                ?? Branch::query()->orderBy('name')->first();
        } else {
            $branch = $admin->branch;
        }

        return $branch ?? throw new RosterRuleViolation('No branch is set up yet.');
    }

    /** @throws RosterRuleViolation */
    public function week(User $admin, CarbonImmutable $monday, ?int $branchId = null): WeekView
    {
        $branch = $this->branchFor($admin, $branchId);
        $monday = $monday->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();

        $seats = $this->roster->seatsBetween($admin, $monday, $monday->addWeek())
            ->filter(fn (Seat $seat) => (int) $seat->event->branch_id === (int) $branch->id);

        $cards = $seats->groupBy(fn (Seat $seat) => $seat->event->id)
            ->map(fn (Collection $group) => ['event' => $group->first()->event, 'seats' => $group->values()])
            ->values();

        // Events with no duty spots have no seats, but still belong on the board (to see, edit or delete them).
        $spotless = Event::query()->where('branch_id', $branch->id)
            ->where('starts_at', '>=', $monday)->where('starts_at', '<', $monday->addWeek())
            ->whereDoesntHave('dutySlots')
            ->get()
            ->map(fn (Event $event) => ['event' => $event, 'seats' => collect()]);

        if ($spotless->isNotEmpty()) {
            $cards = $cards->concat($spotless)->sortBy(fn (array $card) => $card['event']->starts_at)->values();
        }

        // The edit sheet is filled from each event's spots.
        EloquentCollection::make($cards->pluck('event'))->loadMissing('dutySlots:id,event_id,duty_role_id,quantity');

        $covers = DutySwap::query()->visibleTo($admin)->where('branch_id', $branch->id)->live()
            ->where('status', SwapStatus::Claimed->value)
            ->with(['assignment.event', 'assignment.dutyRole', 'offeredBy', 'claimedBy'])
            ->get()
            ->sortBy(fn (DutySwap $swap) => $swap->assignment->event->starts_at)
            ->values();

        return new WeekView(
            branch: $branch,
            monday: $monday,
            cards: $cards,
            needsSomeone: $seats->filter(fn (Seat $seat) => $seat->needsSomeone())->count(),
            unsent: $this->unsentDuties($admin, $branch, $monday)->count(),
            covers: $covers,
            totalSeats: $seats->count(),
        );
    }

    /**
     * This week's duties (events not started) whose member did not answer and was never sent the assigned message:
     * "Please reply" ones and regulars who were accepted automatically.
     *
     * @return Collection<int, DutyAssignment>
     */
    private function unsentDuties(User $admin, Branch $branch, CarbonImmutable $monday): Collection
    {
        $duties = DutyAssignment::query()->visibleTo($admin)
            ->where('duty_assignments.branch_id', $branch->id)
            ->unanswered()
            ->whereNull('notified_at')
            ->whereNotNull('user_id')
            ->whereHas('event', fn ($q) => $q->where('starts_at', '>', now())
                ->where('starts_at', '>=', $monday)->where('starts_at', '<', $monday->addWeek()))
            ->with('user.roles')
            ->get()
            ->reject(fn (DutyAssignment $duty) => $duty->user->isAdminRole());

        if ($duties->isEmpty()) {
            return $duties;
        }

        return $duties->values();
    }

    /**
     * Everyone in the branch who could be picked for this seat. Serving another service the same day no longer
     * blocks (owner decision 2026-12-10); it is shown as information instead.
     * state: free (can be picked) | away (marked the day) | declined (said no to this duty).
     * also: their other active duties that day, e.g. "8:30 AM · Mix man" or "this service · Wing man".
     * weekLoad: how many active duties they have that Monday–Sunday week.
     * People already in this exact spot are left out. Sorted: pickable first, then least busy, then name.
     *
     * @return Collection<int, array{user: User, state: string, also: list<string>, weekLoad: int}>
     *
     * @throws RosterRuleViolation when the event is not in the admin's reach
     */
    public function candidates(User $admin, Event $event, DutyRole $role): Collection
    {
        $this->assertCanManage($admin, $event);

        $tz = config('app.timezone');
        $start = $event->starts_at->copy()->timezone($tz);
        $dayStart = CarbonImmutable::parse($start->toDateString(), $tz);
        $monday = self::mondayOf($start->toDateString());

        $people = User::query()
            ->where('branch_id', $event->branch_id)
            ->whereHas('roles', fn ($r) => $r->where('name', 'member'))
            ->whereDoesntHave('roles', fn ($r) => $r->whereIn('name', ['branch-admin', 'super-admin']))
            ->orderBy('name')
            ->get();

        $ids = $people->pluck('id');
        $blockers = $this->roster->blockersFor($ids, $event, $role);

        // One query: every active duty of these people this week, with the event and role for the "also" lines.
        $weekDuties = DutyAssignment::query()->active()
            ->whereIn('user_id', $ids)
            ->where('branch_id', $event->branch_id)
            ->whereHas('event', fn ($q) => $q->where('starts_at', '>=', $monday)->where('starts_at', '<', $monday->addWeek()))
            ->with(['event:id,starts_at', 'dutyRole:id,name'])
            ->get()
            ->groupBy('user_id');

        // Training-aware roster: each person's latest level for the skill this duty needs (one query; none when no skill is set).
        $levels = $role->skill_id === null ? collect() : TrainingRecord::query()
            ->whereIn('user_id', $ids)
            ->where('skill_id', $role->skill_id)
            ->orderByDesc('trained_on')->orderByDesc('id')
            ->get(['user_id', 'level'])
            ->unique('user_id')
            ->mapWithKeys(fn (TrainingRecord $r) => [$r->user_id => $r->level]);

        return $people
            ->map(function (User $user) use ($blockers, $weekDuties, $event, $role, $tz, $dayStart, $levels) {
                $duties = $weekDuties->get($user->id, collect());

                if ($duties->contains(fn (DutyAssignment $d) => (int) $d->event_id === (int) $event->id && (int) $d->duty_role_id === (int) $role->id)) {
                    return null; // already in this spot
                }

                $also = $duties
                    ->filter(fn (DutyAssignment $d) => $d->event->starts_at->copy()->timezone($tz)->isSameDay($dayStart))
                    ->sortBy(fn (DutyAssignment $d) => $d->event->starts_at->getTimestamp())
                    ->map(fn (DutyAssignment $d) => ((int) $d->event_id === (int) $event->id
                        ? __('terms.board.this_service')
                        : $d->event->starts_at->copy()->timezone($tz)->format('g:i A')).' · '.$d->dutyRole->name)
                    ->values()->all();

                return [
                    'user' => $user,
                    'state' => in_array($blockers->get($user->id), ['away', 'declined'], true) ? $blockers->get($user->id) : 'free',
                    'also' => $also,
                    'weekLoad' => $duties->count(),
                    // null = this duty needs no skill; false = needs one, and this person has no record for it yet.
                    'training' => $role->skill_id === null ? null : ($levels->get($user->id) ?? false),
                ];
            })
            ->filter()
            ->sortBy(fn (array $row) => [$row['state'] === 'free' ? 0 : 1, $row['weekLoad'], mb_strtolower($row['user']->name)])
            ->values();
    }

    /**
     * Training-aware roster: a warning when this duty needs a skill, someone is on it, and nobody on it can do it alone.
     * Null when the duty needs no skill, is empty, or has at least one person trained to do it alone.
     */
    public function trainingWarning(Event $event, DutyRole $role): ?string
    {
        if ($role->skill_id === null) {
            return null;
        }

        $userIds = DutyAssignment::query()->active()
            ->where('event_id', $event->id)
            ->where('duty_role_id', $role->id)
            ->whereNotNull('user_id')
            ->pluck('user_id');

        if ($userIds->isEmpty()) {
            return null;
        }

        $solo = TrainingRecord::query()
            ->whereIn('user_id', $userIds)
            ->where('skill_id', $role->skill_id)
            ->orderByDesc('trained_on')->orderByDesc('id')
            ->get(['user_id', 'level'])
            ->unique('user_id')
            ->contains(fn (TrainingRecord $r) => $r->level === TrainingLevel::Solo);

        return $solo ? null : __('roster.ui.training_warning', ['spot' => $role->name]);
    }

    /**
     * Fills this week's empty seats with whoever held the same seat of the same service last week.
     * Never overwrites: seats that already have someone stay as they are, and anyone who is busy, away, or
     * said no is skipped. Nobody is messaged (use sendToMembers). Returns what it did (see CopyWeekResult::summary()).
     *
     * @throws RosterRuleViolation for a non-admin
     * @throws AuthorizationException for a branch-admin and a branch that is not theirs
     */
    public function copyLastWeek(User $admin, Branch $branch, CarbonImmutable $monday): CopyWeekResult
    {
        $this->assertOwnBranch($admin, $branch);
        $monday = $monday->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
        $tz = config('app.timezone');

        $thisWeek = Event::query()->visibleTo($admin)->where('branch_id', $branch->id)
            ->where('starts_at', '>', now())
            ->where('starts_at', '>=', $monday)->where('starts_at', '<', $monday->addWeek())
            ->orderBy('starts_at')->get();

        $lastWeek = Event::query()->visibleTo($admin)->where('branch_id', $branch->id)
            ->where('starts_at', '>=', $monday->subWeek())->where('starts_at', '<', $monday)
            ->with(['assignments' => fn ($q) => $q->whereIn('status', [DutyStatus::Accepted->value, DutyStatus::Assigned->value]), 'assignments.user.roles', 'assignments.dutyRole'])
            ->get();

        // Same service (or same name) at the same weekday and clock time.
        $slot = fn (Event $e, int $shiftDays) => ($e->service_id ?? $e->name).'|'.$e->starts_at->copy()->timezone($tz)->addDays($shiftDays)->format('Y-m-d H:i');
        $previous = $lastWeek->keyBy(fn (Event $e) => $slot($e, 7));

        $filled = 0;
        $away = 0;
        $other = 0;
        $noMatch = 0;

        foreach ($thisWeek as $event) {
            $old = $previous->get($slot($event, 0));

            if ($old === null) {
                $noMatch++;
            }

            foreach ($old?->assignments ?? [] as $duty) {
                if ($duty->user !== null && $duty->user->isAdminRole()) {
                    continue;
                }

                if ($duty->user !== null && MemberUnavailability::blocks($duty->user, $event)) {
                    $away++;

                    continue;
                }

                try {
                    $duty->user_id !== null
                        ? $this->roster->assign($event, $duty->dutyRole, $duty->user, $admin, notify: false)
                        : $this->roster->assignGuest($event, $duty->dutyRole, (string) $duty->guest_name, $admin);
                    $filled++;
                } catch (RosterRuleViolation) {
                    // Full, busy or said no before: leave the seat for the admin to pick by hand.
                    $other++;
                }
            }
        }

        return new CopyWeekResult($filled, $away, $other, $noMatch);
    }

    /**
     * Takes back a seat the admin just filled. Only while it is fresh: not answered yet (or a guest), made by this
     * admin less than 10 minutes ago, and the member was not told yet.
     *
     * @throws RosterRuleViolation when it can no longer be undone
     */
    public function undoAssign(User $admin, DutyAssignment $assignment): void
    {
        $this->assertCanManage($admin, $assignment->event);

        // The freshness rules run again on the locked row, so a member answering or a send at the same moment wins.
        $this->roster->remove($assignment, function (DutyAssignment $current) use ($admin) {
            $fresh = $current->assigned_by !== null
                && (int) $current->assigned_by === (int) $admin->id
                && $current->notified_at === null
                && $current->created_at !== null
                && $current->created_at->gt(now()->subMinutes(10))
                && ($current->isUnanswered() || ($current->user_id === null && $current->status === DutyStatus::Accepted));

            if (! $fresh) {
                throw new RosterRuleViolation("This can't be undone any more.");
            }
        });
    }

    /**
     * Takes a person (member or guest) off a seat before the event starts. Uses DutyRosterService::remove, so the row is
     * locked and any open or claimed cover request on it goes with it (the duty_swaps FK cascades), and declined or
     * swapped rows stay as a record. A member who was already told gets a queued DutyRemoved notice; everyone else is silent.
     *
     * @throws AuthorizationException when the policy says no (members, another branch)
     * @throws ValidationException once the event has started
     * @throws RosterRuleViolation for a declined or swapped duty
     */
    public function removeSeat(User $admin, DutyAssignment $assignment): void
    {
        Gate::forUser($admin)->authorize('delete', $assignment);

        $told = false;
        $userId = null;

        $this->roster->remove($assignment, function (DutyAssignment $current) use (&$told, &$userId) {
            if ($current->event->hasStarted()) {
                throw ValidationException::withMessages(['seat' => __('roster.seat.started')]);
            }

            $told = $current->memberWasTold();
            $userId = $current->user_id;
        });

        if (! $told || ($member = User::query()->find($userId)) === null) {
            return;
        }

        $assignment->loadMissing('event', 'dutyRole');

        try {
            $member->notify(new DutyRemoved($assignment->dutyRole->name, $assignment->event->name, $assignment->event->starts_at, (int) $assignment->event_id));
        } catch (Throwable $e) {
            report($e); // The seat is already empty; a mail problem must not bring it back.
        }
    }

    /**
     * Tells members about this week's duties that they did not answer and were not told about yet,
     * through the existing DutyAssigned notification. One message per duty. Returns how many were sent.
     *
     * @throws RosterRuleViolation for a non-admin
     * @throws AuthorizationException for a branch-admin and a branch that is not theirs
     */
    public function sendToMembers(User $admin, Branch $branch, CarbonImmutable $monday): int
    {
        $this->assertOwnBranch($admin, $branch);

        $monday = $monday->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
        $lock = Cache::lock('week-board-send:'.$branch->id.':'.$monday->toDateString(), 30);

        if (! $lock->get()) {
            return 0; // Another admin is sending this same week right now.
        }

        try {
            $sent = 0;

            foreach ($this->unsentDuties($admin, $branch, $monday) as $duty) {
                // Claim the duty first: only the call that flips notified_at from NULL may notify.
                $claimed = DutyAssignment::query()->whereKey($duty->id)->whereNull('notified_at')
                    ->unanswered()->update(['notified_at' => now()]);

                if ($claimed !== 1) {
                    continue;
                }

                try {
                    $duty->user->notify(new DutyAssigned($duty));
                    $sent++;
                } catch (Throwable $e) {
                    report($e); // One bad address must not stop the others.
                }
            }

            return $sent;
        } finally {
            $lock->release();
        }
    }

    private function assertOwnBranch(User $admin, Branch $branch): void
    {
        if ((int) $this->branchFor($admin, $branch->id)->id !== (int) $branch->id) {
            throw new RosterRuleViolation('That branch is not yours to manage.');
        }
    }

    private function assertCanManage(User $admin, Event $event): void
    {
        if (! $admin->isAdminRole()) {
            throw new RosterRuleViolation('Only admins can manage the roster.');
        }

        if (! Event::query()->visibleTo($admin)->whereKey($event->id)->exists()) {
            throw new RosterRuleViolation('That service is not in your branch.');
        }
    }
}
