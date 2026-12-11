<?php

namespace App\Services;

use App\Enums\AvailabilityPart;
use App\Enums\DutyStatus;
use App\Exceptions\RosterRuleViolation;
use App\Exceptions\SpotAlreadyFilled;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\DutySwap;
use App\Models\Event;
use App\Models\EventDutySlot;
use App\Models\MemberUnavailability;
use App\Models\User;
use App\Notifications\DutyAccepted;
use App\Notifications\DutyAssigned;
use App\Notifications\DutyDeclined;
use App\Support\Seat;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class DutyRosterService
{
    /**
     * An admin gives one member one spot. Serving another service at the same time does NOT block (owner decision
     * 2026-12-10, see roster-export-decisions); away, "said no to this duty", a full spot and the same spot twice do.
     * Member swaps keep the overlap rule (DutySwapService uses isServingDuring / blockerFor).
     * Pass $notify = false for seeders/bulk code that must not message members.
     * Pass $accepted = true for a regular volunteer: the duty is saved as accepted without an answer (DutyAssignment::isAutoAccepted).
     */
    public function assign(Event $event, DutyRole $role, User $member, ?User $by = null, bool $notify = true, bool $accepted = false): DutyAssignment
    {
        $assignment = DB::transaction(function () use ($event, $role, $member, $by, $accepted) {
            // Lock order everywhere: event, then users, then slots. Re-read fresh values inside the locks.
            $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $member = User::query()->whereKey($member->id)->lockForUpdate()->firstOrFail();

            $slot = EventDutySlot::query()
                ->where('event_id', $event->id)
                ->where('duty_role_id', $role->id)
                ->lockForUpdate()
                ->first();

            return $this->createMemberDuty($event, $role, $slot, $member, $by, $accepted ? DutyStatus::Accepted : DutyStatus::Assigned);
        });

        if ($notify) {
            $this->tellAssigned($member, $assignment);
        }

        return $assignment;
    }

    /**
     * A duty that still waits for its answer became a regular one: accept it, like the ones the regular fill makes.
     * Nobody is told here, and notified_at stays as it is.
     *
     * @return DutyAssignment|null the fresh duty, or null when it was left alone: answered meanwhile, started, or the member is away
     */
    public function acceptForRegular(DutyAssignment $assignment): ?DutyAssignment
    {
        return DB::transaction(function () use ($assignment) {
            // Locked and read again, so an "I can't" tapped at the same moment wins.
            $current = DutyAssignment::query()->whereKey($assignment->id)->whereNotNull('user_id')
                ->where('status', DutyStatus::Assigned->value)->lockForUpdate()->first();

            if ($current === null || $current->event->hasStarted() || MemberUnavailability::blocks($current->user, $current->event)) {
                return null;
            }

            $current->update(['status' => DutyStatus::Accepted]);

            return $current;
        });
    }

    /**
     * An admin gives several members the same spot at once: all of them or none (one transaction, same locks as
     * assign()). The first rule that fails names the person; too many people for the open spots fails up front.
     *
     * @param  iterable<User>  $members
     * @return Collection<int, DutyAssignment>
     *
     * @throws RosterRuleViolation
     */
    public function assignMany(Event $event, DutyRole $role, iterable $members, ?User $by = null, bool $notify = false): Collection
    {
        $members = collect($members)->unique(fn (User $u) => $u->id)->values();

        if ($members->isEmpty()) {
            throw new RosterRuleViolation('Pick at least one person.');
        }

        $assignments = DB::transaction(function () use ($event, $role, $members, $by) {
            $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            // Users in id order so two admins never lock the same people in a different order.
            $locked = User::query()->whereIn('id', $members->pluck('id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $slot = EventDutySlot::query()
                ->where('event_id', $event->id)
                ->where('duty_role_id', $role->id)
                ->lockForUpdate()
                ->first();

            // Branch rules first, so the open-spots count is never told about a spot the admin may not fill.
            if ((int) $role->branch_id !== (int) $event->branch_id) {
                throw new RosterRuleViolation('That duty belongs to a different branch.');
            }

            foreach ($members as $member) {
                $fresh = $locked->get($member->id);

                if ($fresh === null || (int) $fresh->branch_id !== (int) $event->branch_id) {
                    throw new RosterRuleViolation('This person cannot be given duties.');
                }
            }

            if ($slot !== null && ! $event->hasStarted()) {
                $open = max(0, $slot->quantity - DutyAssignment::query()->active()
                    ->where('event_id', $event->id)->where('duty_role_id', $role->id)->count());

                if ($members->count() > $open) {
                    throw new RosterRuleViolation(trans_choice('terms.board.spots_open', $open, ['count' => $open]));
                }
            }

            return $members->map(fn (User $member) => $this->createMemberDuty($event, $role, $slot, $locked->get($member->id), $by));
        });

        if ($notify) {
            foreach ($assignments as $assignment) {
                $this->tellAssigned($assignment->user, $assignment);
            }
        }

        return $assignments;
    }

    /** The locked rule checks and insert shared by assign() and assignMany(). Run inside their transaction. */
    private function createMemberDuty(Event $event, DutyRole $role, ?EventDutySlot $slot, User $member, ?User $by, DutyStatus $status = DutyStatus::Assigned): DutyAssignment
    {

        if ($event->hasStarted()) {
            throw new RosterRuleViolation('This event has already started, so duties can no longer be assigned.');
        }

        if ((int) $member->branch_id !== (int) $event->branch_id) {
            throw new RosterRuleViolation('This member belongs to a different branch.');
        }

        if ($member->isAdminRole()) {
            throw new RosterRuleViolation('Admins manage the roster and are not given duties.');
        }

        if (! $member->hasRole('member')) {
            throw new RosterRuleViolation('This person cannot be given duties.');
        }

        if ((int) $role->branch_id !== (int) $event->branch_id) {
            throw new RosterRuleViolation('That duty belongs to a different branch.');
        }

        if (! $slot) {
            throw new RosterRuleViolation('This event has no slot for that duty.');
        }

        $declined = DutyAssignment::query()
            ->where('event_id', $event->id)
            ->where('duty_role_id', $role->id)
            ->where('user_id', $member->id)
            ->where('status', DutyStatus::Declined)
            ->exists();

        if ($declined) {
            throw new RosterRuleViolation("{$member->name} declined this duty, so it cannot be assigned again.");
        }

        $sameSpot = DutyAssignment::query()->active()
            ->where('event_id', $event->id)
            ->where('duty_role_id', $role->id)
            ->where('user_id', $member->id)
            ->exists();

        if ($sameSpot) {
            throw new RosterRuleViolation("{$member->name} is already serving in this spot.");
        }

        if (MemberUnavailability::blocks($member, $event)) {
            throw new RosterRuleViolation("{$member->name} marked this time as unavailable.");
        }

        $filled = DutyAssignment::query()
            ->active()
            ->where('event_id', $event->id)
            ->where('duty_role_id', $role->id)
            ->count();

        if ($filled >= $slot->quantity) {
            throw new SpotAlreadyFilled;
        }

        return DutyAssignment::create([
            'branch_id' => $event->branch_id,
            'event_id' => $event->id,
            'duty_role_id' => $role->id,
            'user_id' => $member->id,
            'assigned_by' => $by?->id,
            'status' => $status,
        ]);
    }

    /** Single trigger point: only a fresh admin assignment of a real member. Guests and swaps never come through here. */
    private function tellAssigned(User $member, DutyAssignment $assignment): void
    {
        try {
            $member->notify(new DutyAssigned($assignment));
            $assignment->forceFill(['notified_at' => now()])->saveQuietly(); // the board's "Send to members" must not tell them again
        } catch (Throwable $e) {
            report($e); // The assignment is already committed; a notification problem must not undo it.
        }
    }

    /**
     * The one place that decides which seats are filled, waiting, declined or empty.
     * Scoped with Event::visibleTo($admin), so a branch-admin only ever gets their own branch.
     * Admins never serve: legacy rows held by an admin do not fill a seat. Guests (no user) do.
     * A declined seat is counted per short seat (event + role), never per declined row.
     *
     * @return Collection<int, Seat> ordered by event start, then role order
     */
    public function seatsBetween(User $admin, CarbonInterface $from, CarbonInterface $to): Collection
    {
        // Fail closed: only admins see the roster (members and branch-less users get nothing).
        if (! $admin->isAdminRole()) {
            return collect();
        }

        $events = Event::query()->visibleTo($admin)
            ->where('starts_at', '>=', $from)->where('starts_at', '<', $to)
            ->with(['dutySlots.dutyRole', 'assignments.user.roles'])
            ->orderBy('starts_at')->orderBy('id')
            ->get();

        $seats = collect();

        foreach ($events as $event) {
            $slots = $event->dutySlots->filter(fn (EventDutySlot $slot) => $slot->dutyRole !== null)
                ->sortBy(fn (EventDutySlot $slot) => [$slot->dutyRole->sort_order, $slot->dutyRole->id]);

            foreach ($slots as $slot) {
                $rows = $event->assignments->where('duty_role_id', $slot->duty_role_id)
                    ->reject(fn (DutyAssignment $a) => $a->user !== null && $a->user->isAdminRole());

                $filled = $rows->filter(fn (DutyAssignment $a) => in_array($a->status, [DutyStatus::Accepted, DutyStatus::Assigned, DutyStatus::SwapRequested], true))
                    ->sortBy(fn (DutyAssignment $a) => [$a->status === DutyStatus::Accepted ? 0 : 1, $a->id])->values();
                $declined = $rows->where('status', DutyStatus::Declined)->sortBy('id')->values();

                $short = max(0, $slot->quantity - $filled->count());
                $declinedSeats = min($short, $declined->count());
                $index = 0;

                foreach ($filled as $row) {
                    $seats->push(new Seat($event, $slot->dutyRole, $index++, $row->status === DutyStatus::Accepted ? Seat::YES : Seat::WAITING, $row));
                }

                for ($i = 0; $i < $declinedSeats; $i++) {
                    $seats->push(new Seat($event, $slot->dutyRole, $index++, Seat::DECLINED, $declined[$i]));
                }

                for ($i = 0; $i < $short - $declinedSeats; $i++) {
                    $seats->push(new Seat($event, $slot->dutyRole, $index++, Seat::EMPTY));
                }
            }
        }

        return $seats;
    }

    /**
     * Why this member should not be given (or cover) this event: declined | serving | away, or null when free.
     * Advisory and unlocked, for lists and buttons. assign() and claim() still run their own locked checks.
     */
    public function blockerFor(User $member, Event $event, ?DutyRole $role = null): ?string
    {
        if ($role !== null && DutyAssignment::query()
            ->where('event_id', $event->id)->where('duty_role_id', $role->id)
            ->where('user_id', $member->id)->where('status', DutyStatus::Declined)->exists()) {
            return 'declined';
        }

        if ($this->isServingDuring($member, $event)) {
            return 'serving';
        }

        return MemberUnavailability::blocks($member, $event) ? 'away' : null;
    }

    /**
     * Batch form of blockerFor() for lists: why each blocked user is blocked (declined | serving | away).
     * Free users are not in the result. Three queries for any number of users.
     *
     * @param  Collection<int, int>  $userIds
     * @return Collection<int, string> reason keyed by user id
     */
    public function blockersFor(Collection $userIds, Event $event, ?DutyRole $role = null): Collection
    {
        if ($userIds->isEmpty()) {
            return collect();
        }

        $declined = $role === null ? collect() : DutyAssignment::query()
            ->where('event_id', $event->id)->where('duty_role_id', $role->id)
            ->whereIn('user_id', $userIds)->where('status', DutyStatus::Declined)->pluck('user_id');

        $serving = DutyAssignment::query()->active()
            ->whereIn('user_id', $userIds)
            ->whereHas('event', fn ($q) => $q->where('starts_at', '<', $event->ends_at)->where('ends_at', '>', $event->starts_at))
            ->pluck('user_id');

        $away = MemberUnavailability::query()->whereIn('user_id', $userIds)->blocking($event)->pluck('user_id');

        // Order of importance: declined, then away, then serving (serving no longer blocks an admin pick, so a
        // member who is both away and serving must show as away). Swaps only use the keys (blockedIds).
        $reasons = collect();
        foreach ([['serving', $serving], ['away', $away], ['declined', $declined]] as [$reason, $ids]) {
            foreach ($ids as $id) {
                $reasons[$id] = $reason;
            }
        }

        return $reasons;
    }

    /**
     * Which of these users are already serving then, or marked the day (no role: the declined check is skipped).
     *
     * @param  Collection<int, int>  $userIds
     * @return Collection<int, int> the blocked ids
     */
    public function blockedIds(Collection $userIds, Event $event): Collection
    {
        return $this->blockersFor($userIds, $event)->keys()->values();
    }

    /**
     * Batch form of blockerFor() for one member across many events: which of these events they cannot take
     * (already serving then, or marked the day). Two queries for any number of events.
     *
     * @param  Collection<int, Event>  $events
     * @return Collection<int, int> blocked event ids
     */
    public function blockedEventIds(User $member, Collection $events): Collection
    {
        if ($events->isEmpty()) {
            return collect();
        }

        $duties = DutyAssignment::query()->active()->where('user_id', $member->id)
            ->whereHas('event', fn ($q) => $q->where('ends_at', '>', now()))
            ->with('event')->get();
        $away = MemberUnavailability::query()->where('user_id', $member->id)->upcoming()->get();
        $tz = config('app.timezone');

        return $events->filter(function (Event $event) use ($duties, $away, $tz) {
            if ($duties->contains(fn (DutyAssignment $d) => $d->event->starts_at->lt($event->ends_at) && $d->event->ends_at->gt($event->starts_at))) {
                return true;
            }

            $date = $event->starts_at->copy()->setTimezone($tz)->toDateString();

            return $away->contains(fn (MemberUnavailability $a) => $a->date->toDateString() === $date
                && in_array($a->part, [AvailabilityPart::WholeDay, $event->block()], true));
        })->pluck('id')->values();
    }

    /** True when the member has an active duty on an event overlapping this one. */
    public function isServingDuring(User $member, Event $event): bool
    {
        return DutyAssignment::query()
            ->active()
            ->where('user_id', $member->id)
            ->whereHas('event', fn ($q) => $q
                ->where('starts_at', '<', $event->ends_at)
                ->where('ends_at', '>', $event->starts_at))
            ->exists();
    }

    public function assignGuest(Event $event, DutyRole $role, string $name, ?User $by = null): DutyAssignment
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        $length = mb_strlen($name);

        if ($length < 2 || $length > 100) {
            throw new RosterRuleViolation('Please enter the name of the guest (2 to 100 characters).');
        }

        return DB::transaction(function () use ($event, $role, $name, $by) {
            // Branch lock is taken first (before event/slot locks) so two admins adding guests to one branch
            // are serialized. An event never changes branch.
            Branch::query()->whereKey($event->branch_id)->lockForUpdate()->first();

            $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            $slot = EventDutySlot::query()
                ->where('event_id', $event->id)
                ->where('duty_role_id', $role->id)
                ->lockForUpdate()
                ->first();

            if ($event->hasStarted()) {
                throw new RosterRuleViolation('This event has already started, so duties can no longer be assigned.');
            }

            if ((int) $role->branch_id !== (int) $event->branch_id) {
                throw new RosterRuleViolation('That duty belongs to a different branch.');
            }

            if (! $slot) {
                throw new RosterRuleViolation('This event has no slot for that duty.');
            }

            // Same rule as members: another service at the same time does not block an admin (owner decision
            // 2026-12-10), but the same guest twice in one spot does. Name match is case-insensitive, and on MySQL
            // also accent-insensitive via collation (José = Jose). That is intended: treat them as the same person.
            $sameSpot = DutyAssignment::query()
                ->active()
                ->whereNull('user_id')
                ->where('event_id', $event->id)
                ->where('duty_role_id', $role->id)
                ->whereRaw('LOWER(guest_name) = ?', [mb_strtolower($name)])
                ->exists();

            if ($sameSpot) {
                throw new RosterRuleViolation('A guest with this name is already serving in this spot.');
            }

            $filled = DutyAssignment::query()
                ->active()
                ->where('event_id', $event->id)
                ->where('duty_role_id', $role->id)
                ->count();

            if ($filled >= $slot->quantity) {
                throw new SpotAlreadyFilled;
            }

            return DutyAssignment::create([
                'branch_id' => $event->branch_id,
                'event_id' => $event->id,
                'duty_role_id' => $role->id,
                'user_id' => null,
                'guest_name' => $name,
                'assigned_by' => $by?->id,
                'status' => DutyStatus::Accepted,
                'responded_at' => now(),
            ]);
        });
    }

    /** @param  Closure(DutyAssignment): void|null  $guard  runs on the locked, fresh row; throw to stop the removal */
    public function remove(DutyAssignment $assignment, ?Closure $guard = null): void
    {
        DB::transaction(function () use ($assignment, $guard) {
            // Lock order: swaps, then assignment (same as DutySwapService::cancel).
            DutySwap::query()->where('duty_assignment_id', $assignment->id)->lockForUpdate()->get();
            $current = DutyAssignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();

            if ($guard !== null) {
                $guard($current);
            }

            if ($current->event->hasStarted()) {
                throw new RosterRuleViolation('This event has already started, so its duties are kept as a record.');
            }

            if ($current->status === DutyStatus::Declined) {
                throw new RosterRuleViolation('A declined duty is kept as a record and cannot be removed.');
            }

            if ($current->status === DutyStatus::Swapped) {
                throw new RosterRuleViolation("This duty was swapped and can't be removed.");
            }

            // The duty_swaps FK cascades on delete, so open/claimed swap rows vanish with the assignment;
            // marking them Cancelled first would only write rows that are deleted right after.
            $current->delete();
        });
    }

    /** Why a member can't serve. Keys only; the words live in lang/en/terms.php (terms.duty_card.reason). */
    public const DECLINE_REASONS = ['work', 'sick', 'travel', 'family', 'other'];

    /**
     * The member's answer. A duty that waits takes yes or "I can't"; one that was accepted automatically only takes "I can't".
     *
     * @param  string|null  $reason  optional, one of DECLINE_REASONS; only used when declining. It goes to the admins in the
     *                               DutyDeclined message and is not stored.
     */
    public function respond(DutyAssignment $assignment, User $member, DutyStatus $answer, ?string $reason = null): DutyAssignment
    {
        if (! in_array($answer, [DutyStatus::Accepted, DutyStatus::Declined], true)) {
            throw new RosterRuleViolation('You can only accept or decline a duty.');
        }

        $reason = filled($reason) ? $reason : null;

        if ($reason !== null && ! in_array($reason, self::DECLINE_REASONS, true)) {
            throw new RosterRuleViolation('Please pick one of the reasons, or leave it empty.');
        }

        $current = $this->saveResponse($assignment, $member, $answer);

        $this->tellAdmins($current, fn () => $answer === DutyStatus::Declined
            ? new DutyDeclined($current, $reason)
            : new DutyAccepted($current));

        return $current;
    }

    /**
     * Branch admins and super-admins hear about an answer (accept or "I can't") at once.
     * A notification problem never undoes the answer.
     *
     * @param  Closure(): Notification  $make
     */
    private function tellAdmins(DutyAssignment $duty, Closure $make): void
    {
        try {
            // Recipients: every super-admin, plus branch-admins of THIS duty's branch only (grouped orWhere, so no other
            // branch's admin and no plain member is ever included). whereHas, not ->role(): the scope throws if a role row is missing.
            $admins = User::query()
                ->whereHas('roles', fn ($r) => $r->where('name', 'super-admin'))
                ->orWhere(fn ($q) => $q->where('branch_id', $duty->branch_id)
                    ->whereHas('roles', fn ($r) => $r->where('name', 'branch-admin')))
                ->get();

            foreach ($admins as $admin) {
                try {
                    $admin->notify($make());
                } catch (Throwable $e) {
                    report($e);
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function saveResponse(DutyAssignment $assignment, User $member, DutyStatus $answer): DutyAssignment
    {
        return DB::transaction(function () use ($assignment, $member, $answer) {
            $current = DutyAssignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();

            if ($current->user_id === null || (int) $current->user_id !== (int) $member->id) {
                throw new RosterRuleViolation('This duty is not yours to answer.');
            }

            if ($current->status !== DutyStatus::Assigned && ! ($answer === DutyStatus::Declined && $current->isAutoAccepted())) {
                throw new RosterRuleViolation('You have already responded to this duty.');
            }

            if ($current->event->hasStarted()) {
                throw new RosterRuleViolation('This event has already started, so you can no longer respond.');
            }

            $current->update(['status' => $answer, 'responded_at' => now()]);

            return $current;
        });
    }

    /**
     * Saves event details, times and the full desired slot set atomically.
     * Locks the event row, then the active members' user rows (by id), then checks the rules.
     * Use this instead of calling the assert methods yourself.
     *
     * @param  array<string, mixed>  $attributes  name, starts_at, ends_at, notes, service_id
     * @param  array<int, int>  $quantitiesByRoleId  [dutyRoleId => quantity]; roles left out are removed.
     */
    public function updateEvent(Event $event, array $attributes, array $quantitiesByRoleId): Event
    {
        $attributes = Arr::only($attributes, ['name', 'preacher', 'slot_label', 'kind', 'host_ministry', 'starts_at', 'ends_at', 'notes', 'service_id']);

        return DB::transaction(function () use ($event, $attributes, $quantitiesByRoleId) {
            $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($event->hasStarted()) {
                throw new RosterRuleViolation('This event has already started and can no longer be changed.');
            }

            $memberIds = DutyAssignment::query()->active()->where('event_id', $event->id)
                ->whereNotNull('user_id')->pluck('user_id')->unique()->sort()->values();
            User::query()->whereIn('id', $memberIds)->orderBy('id')->lockForUpdate()->get();

            $startsAt = Carbon::parse($attributes['starts_at'] ?? $event->starts_at);
            $endsAt = Carbon::parse($attributes['ends_at'] ?? $event->ends_at);

            if ($startsAt->notEqualTo($event->starts_at) && $startsAt->lessThanOrEqualTo(now())) {
                throw new RosterRuleViolation('Pick a start time in the future.');
            }

            $this->assertTimeChangeAllowed($event, $startsAt, $endsAt);
            $this->assertSlotChangesAllowed($event, $quantitiesByRoleId);

            $event->update($attributes);

            // A moved start time means reminders must be sent again for the new time.
            if ($event->wasChanged('starts_at')) {
                DutyAssignment::query()->where('event_id', $event->id)
                    ->update(['reminded_day_at' => null, 'reminded_soon_at' => null]);
            }

            foreach ($quantitiesByRoleId as $roleId => $quantity) {
                EventDutySlot::query()->updateOrCreate(
                    ['event_id' => $event->id, 'duty_role_id' => $roleId],
                    ['quantity' => $quantity],
                );
            }

            EventDutySlot::query()
                ->where('event_id', $event->id)
                ->whereNotIn('duty_role_id', array_keys($quantitiesByRoleId))
                ->delete();

            return $event->fresh();
        });
    }

    /**
     * Does not lock on its own; call it through updateEvent() so the check and save are atomic.
     *
     * @param  array<int, int>  $quantitiesByRoleId  [dutyRoleId => quantity]; a missing role id means the slot is removed.
     */
    public function assertSlotChangesAllowed(Event $event, array $quantitiesByRoleId): void
    {
        $filled = DutyAssignment::query()
            ->active()
            ->where('event_id', $event->id)
            ->selectRaw('duty_role_id, count(*) as total')
            ->groupBy('duty_role_id')
            ->pluck('total', 'duty_role_id');

        foreach ($filled as $roleId => $total) {
            $newQuantity = (int) ($quantitiesByRoleId[$roleId] ?? 0);

            if ($newQuantity < (int) $total) {
                throw new RosterRuleViolation('A duty already filled by members cannot be reduced below the number of people serving. Remove them first.');
            }
        }
    }

    /**
     * The only time rule left: the end must be after the start. Owner decision 2026-12-10: admins are never blocked
     * by overlapping duty times; member swaps keep their own overlap rule in DutySwapService.
     * $event is kept so callers do not change if an event-specific time rule comes back.
     */
    public function assertTimeChangeAllowed(Event $event, CarbonInterface $startsAt, CarbonInterface $endsAt): void
    {
        if (! $endsAt->greaterThan($startsAt)) {
            throw new RosterRuleViolation('The end time must be after the start time.');
        }
    }
}
