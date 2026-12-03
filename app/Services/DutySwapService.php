<?php

namespace App\Services;

use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Exceptions\CoverAlreadyTaken;
use App\Exceptions\RosterRuleViolation;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\Event;
use App\Models\MemberUnavailability;
use App\Models\User;
use App\Notifications\DutySwapUpdated;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class DutySwapService
{
    public function __construct(private DutyRosterService $roster) {}

    /**
     * "Ask someone to cover" in one step. An unanswered duty is accepted first (the member stays on duty until the
     * admin approves), then the cover request is posted: to everyone in the branch, or to one teammate.
     * Free teammates for the "one person" choice come from coverCandidates().
     *
     * @param  User|null  $target  null asks everyone; a User asks only them (they alone can say yes)
     * @param  string|null  $reason  optional, one of DutyRosterService::DECLINE_REASONS; shown to the person asked
     *
     * @throws RosterRuleViolation not their duty, event started, already has a request, bad reason,
     *                             target is themself, an admin, in another branch, away or busy
     */
    public function askForCover(DutyAssignment $assignment, User $member, ?User $target = null, ?string $reason = null): DutySwap
    {
        $reason = filled($reason) ? $reason : null;

        if ($reason !== null && ! in_array($reason, DutyRosterService::DECLINE_REASONS, true)) {
            throw new RosterRuleViolation('Please pick one of the reasons, or leave it empty.');
        }

        $swap = DB::transaction(function () use ($assignment, $member, $target) {
            $current = DutyAssignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();

            if ($current->user_id === null || (int) $current->user_id !== (int) $member->id) {
                throw new RosterRuleViolation('This duty is not yours.');
            }

            if ($current->status === DutyStatus::Assigned) {
                $this->roster->respond($current, $member, DutyStatus::Accepted);
            }

            return $this->offer($current->refresh(), $member, $target);
        });

        if ($target !== null) {
            $this->notifySwap($swap, DutySwapUpdated::REQUESTED, $member, $reason);
        }

        return $swap;
    }

    /**
     * Free teammates for "Ask one person": same branch, members only, not the asker, not away, busy or clashing then.
     *
     * @return Collection<int, User>
     *
     * @throws RosterRuleViolation when the duty is not theirs
     */
    public function coverCandidates(DutyAssignment $assignment, User $member): Collection
    {
        if ($assignment->user_id === null || (int) $assignment->user_id !== (int) $member->id) {
            throw new RosterRuleViolation('This duty is not yours.');
        }

        $event = $assignment->event;

        $people = User::query()
            ->where('branch_id', $event->branch_id)
            ->whereKeyNot($member->id)
            ->whereHas('roles', fn ($r) => $r->where('name', 'member'))
            ->whereDoesntHave('roles', fn ($r) => $r->whereIn('name', ['branch-admin', 'super-admin']))
            ->orderBy('name')
            ->get();

        $blocked = $this->roster->blockedIds($people->pluck('id'), $event);

        return $people->reject(fn (User $user) => $blocked->contains($user->id))->values();
    }

    public function offer(DutyAssignment $assignment, User $user, ?User $target = null): DutySwap
    {
        return DB::transaction(function () use ($assignment, $user, $target) {
            $current = DutyAssignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();

            if ($current->user_id === null || (int) $current->user_id !== (int) $user->id) {
                throw new RosterRuleViolation('This duty is not yours.');
            }

            if ($current->status !== DutyStatus::Accepted) {
                throw new RosterRuleViolation('Accept the duty first, or decline it.');
            }

            if ($current->event->hasStarted()) {
                throw new RosterRuleViolation('This event has already started, so the duty can no longer be covered.');
            }

            // The assignment row lock above serialises this check: a concurrent offer waits for our commit.
            if ($current->liveSwap()) {
                throw new RosterRuleViolation('You already asked someone to cover this duty.');
            }

            if ($target !== null) {
                $this->assertCanBeAsked($target, $user, $current->event);
            }

            $current->update(['status' => DutyStatus::SwapRequested]);

            return DutySwap::create([
                'branch_id' => $current->branch_id,
                'duty_assignment_id' => $current->id,
                'offered_by' => $user->id,
                'requested_user_id' => $target?->id,
                'status' => SwapStatus::Open,
            ]);
        });
    }

    /**
     * The person asked did not answer: cancel the request to one person and ask everyone in the branch instead.
     * The member stays on duty the whole time.
     *
     * @throws RosterRuleViolation when it is not their request or it can no longer be changed
     */
    public function askEveryoneInstead(DutySwap $swap, User $member): DutySwap
    {
        return DB::transaction(function () use ($swap, $member) {
            $this->cancel($swap, $member);

            return $this->offer(DutyAssignment::query()->findOrFail($swap->duty_assignment_id), $member);
        });
    }

    private function assertCanBeAsked(User $target, User $asker, Event $event): void
    {
        if ((int) $target->id === (int) $asker->id) {
            throw new RosterRuleViolation('Pick a teammate, not yourself.');
        }

        if ((int) $target->branch_id !== (int) $event->branch_id) {
            throw new RosterRuleViolation('That person belongs to a different branch.');
        }

        if ($target->isAdminRole() || ! $target->hasRole('member')) {
            throw new RosterRuleViolation('That person cannot be given duties.');
        }

        if ($this->roster->blockerFor($target, $event) !== null) {
            throw new RosterRuleViolation("{$target->name} is away or already serving then. Please pick someone else.");
        }
    }

    /**
     * Open cover requests this member could take, soonest first. The one place for the rule
     * "same branch, not mine, not clashing with my own duty, not on a day I can't serve".
     * claim() still runs its own locked checks when they tap the button.
     *
     * @return Collection<int, DutySwap>
     */
    public function coverableBy(User $member): Collection
    {
        if ($member->branch_id === null) {
            return collect();
        }

        $swaps = DutySwap::query()
            ->claimableBy($member)
            ->with(['assignment.event', 'assignment.dutyRole', 'offeredBy'])
            ->get();

        $blocked = $this->roster->blockedEventIds($member, $swaps->map(fn (DutySwap $swap) => $swap->assignment->event));

        return $swaps
            ->reject(fn (DutySwap $swap) => $blocked->contains($swap->assignment->event_id))
            ->sortBy(fn (DutySwap $swap) => $swap->assignment->event->starts_at)
            ->values();
    }

    public function cancel(DutySwap $swap, User $user): DutySwap
    {
        return DB::transaction(function () use ($swap, $user) {
            // Lock order: swap, then assignment.
            $swap = DutySwap::query()->whereKey($swap->id)->lockForUpdate()->firstOrFail();
            $assignment = DutyAssignment::query()->whereKey($swap->duty_assignment_id)->lockForUpdate()->firstOrFail();

            if ((int) $swap->offered_by !== (int) $user->id) {
                throw new RosterRuleViolation('Only the member who asked for cover can cancel it.');
            }

            if (! in_array($swap->status, [SwapStatus::Open, SwapStatus::Claimed], true) || $assignment->event->hasStarted()) {
                throw new RosterRuleViolation('This request can no longer be cancelled.');
            }

            $swap->update(['status' => SwapStatus::Cancelled]);
            $assignment->update(['status' => DutyStatus::Accepted]);

            return $swap;
        });
    }

    public function claim(DutySwap $swap, User $user): DutySwap
    {
        $swap = DB::transaction(function () use ($swap, $user) {
            // Lock order: swap, then user (the assignment is only read).
            $swap = DutySwap::query()->whereKey($swap->id)->lockForUpdate()->firstOrFail();
            $user = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $event = $swap->assignment->event;

            if ($swap->status === SwapStatus::Claimed) {
                throw new CoverAlreadyTaken('Someone already covered this. Thank you anyway!');
            }

            if ($swap->status !== SwapStatus::Open) {
                throw new RosterRuleViolation('This request is no longer available.');
            }

            if ($event->hasStarted()) {
                throw new RosterRuleViolation('This event has already started, so this request is closed.');
            }

            if ($swap->requested_user_id !== null && (int) $swap->requested_user_id !== (int) $user->id) {
                throw new RosterRuleViolation('This cover was asked of someone else.');
            }

            if ((int) $swap->offered_by === (int) $user->id) {
                throw new RosterRuleViolation('You cannot cover your own duty.');
            }

            if ($user->isAdminRole()) {
                throw new RosterRuleViolation('Admins manage the roster and cannot cover duties.');
            }

            if (! $user->hasRole('member')) {
                throw new RosterRuleViolation('This person cannot be given duties.');
            }

            if ((int) $user->branch_id !== (int) $event->branch_id) {
                throw new RosterRuleViolation('This request belongs to a different branch.');
            }

            if ($this->roster->isServingDuring($user, $event)) {
                throw new RosterRuleViolation('You are already serving at that time.');
            }

            if (MemberUnavailability::blocks($user, $event)) {
                throw new RosterRuleViolation('You marked this time as unavailable.');
            }

            $swap->update([
                'status' => SwapStatus::Claimed,
                'claimed_by' => $user->id,
                'claimed_at' => now(),
            ]);

            return $swap;
        });

        $this->notifySwap($swap, DutySwapUpdated::CLAIMED, $user);

        return $swap;
    }

    /**
     * Approves a claimed swap: the original duty becomes Swapped and the claimer gets a new Accepted duty.
     * Active slot count stays the same (Swapped is not active; the new row is).
     *
     * Lock order: swap, then event, then claimer user, then original assignment.
     * No cycle with claim (swap, user), cancel (swap, assignment), remove (swap, assignment)
     * or assign (event, user): every path takes these in the same relative order, and only
     * approve takes swap and event together.
     */
    public function approve(DutySwap $swap, User $admin): DutyAssignment
    {
        [$new, $swap] = DB::transaction(function () use ($swap, $admin) {
            $swap = DutySwap::query()->whereKey($swap->id)->lockForUpdate()->firstOrFail();
            $event = Event::query()->whereKey(DutyAssignment::query()->whereKey($swap->duty_assignment_id)->value('event_id'))->lockForUpdate()->firstOrFail();
            $claimer = $swap->claimed_by
                ? User::query()->whereKey($swap->claimed_by)->lockForUpdate()->first()
                : null;
            $assignment = DutyAssignment::query()->whereKey($swap->duty_assignment_id)->lockForUpdate()->firstOrFail();

            $this->assertDecidable($swap, $admin, $event);

            if ($swap->status !== SwapStatus::Claimed || $claimer === null) {
                throw new RosterRuleViolation('Only a request that someone offered to cover can be approved.');
            }

            if ($claimer->isAdminRole()) {
                throw new RosterRuleViolation('Admins manage the roster and cannot cover duties.');
            }

            if (! $claimer->hasRole('member')) {
                throw new RosterRuleViolation('This person cannot be given duties.');
            }

            if ((int) $claimer->branch_id !== (int) $event->branch_id) {
                throw new RosterRuleViolation('This request belongs to a different branch.');
            }

            if ($this->roster->isServingDuring($claimer, $event)) {
                throw new RosterRuleViolation("{$claimer->name} is already serving at that time.");
            }

            if (MemberUnavailability::blocks($claimer, $event)) {
                throw new RosterRuleViolation("{$claimer->name} marked this time as unavailable.");
            }

            $assignment->update(['status' => DutyStatus::Swapped]);

            $new = DutyAssignment::create([
                'branch_id' => $assignment->branch_id,
                'event_id' => $assignment->event_id,
                'duty_role_id' => $assignment->duty_role_id,
                'user_id' => $claimer->id,
                'assigned_by' => $admin->id,
                'status' => DutyStatus::Accepted,
                'responded_at' => now(),
            ]);

            $swap->update([
                'status' => SwapStatus::Approved,
                'decided_by' => $admin->id,
                'decided_at' => now(),
            ]);

            return [$new, $swap];
        });

        $this->notifySwap($swap, DutySwapUpdated::APPROVED, $admin);

        return $new;
    }

    /** Rejects an open or claimed swap; the duty goes back to Accepted. Lock order: swap, then assignment. */
    public function reject(DutySwap $swap, User $admin): DutySwap
    {
        $swap = DB::transaction(function () use ($swap, $admin) {
            $swap = DutySwap::query()->whereKey($swap->id)->lockForUpdate()->firstOrFail();
            $assignment = DutyAssignment::query()->whereKey($swap->duty_assignment_id)->lockForUpdate()->firstOrFail();

            $this->assertDecidable($swap, $admin, $assignment->event);

            $swap->update([
                'status' => SwapStatus::Rejected,
                'decided_by' => $admin->id,
                'decided_at' => now(),
            ]);
            $assignment->update(['status' => DutyStatus::Accepted]);

            return $swap;
        });

        $this->notifySwap($swap, DutySwapUpdated::REJECTED, $admin);

        return $swap;
    }

    /**
     * Single trigger point for swap messages, called after the transaction commits.
     * Claim: branch admins + super-admins + offerer. Approve/reject: offerer + claimer (a rejected open
     * swap has no claimer). The actor is never notified about their own action.
     * A notification problem is reported, never thrown: the swap action is already committed.
     */
    private function notifySwap(DutySwap $swap, string $type, User $actor, ?string $reason = null): void
    {
        try {
            $ids = $type === DutySwapUpdated::CLAIMED
                ? User::query()
                    // whereHas, not ->role(): the role scope throws if a role row does not exist.
                    ->whereHas('roles', fn ($r) => $r->where('name', 'super-admin'))
                    ->orWhere(fn ($q) => $q->where('branch_id', $swap->branch_id)
                        ->whereHas('roles', fn ($r) => $r->where('name', 'branch-admin')))
                    ->pluck('id')->push($swap->offered_by)
                : ($type === DutySwapUpdated::REQUESTED ? collect([$swap->requested_user_id]) : collect([$swap->offered_by, $swap->claimed_by]));

            $recipients = User::query()
                ->whereIn('id', $ids->filter()->unique()->reject(fn ($id) => (int) $id === (int) $actor->id)->values())
                ->get();

            $swap->load('assignment.event', 'assignment.dutyRole', 'offeredBy', 'claimedBy');

            foreach ($recipients as $recipient) {
                try {
                    $recipient->notify(new DutySwapUpdated($swap, $type, $reason));
                } catch (Throwable $e) {
                    report($e); // One bad recipient must not skip the others.
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Super-admin always; a branch-admin of the swap's branch, except self-approval unless they are the only admin. */
    public function canDecide(User $admin, DutySwap $swap): bool
    {
        return $this->decisionError($admin, $swap) === null;
    }

    private function decisionError(User $admin, DutySwap $swap): ?string
    {
        if ($admin->hasRole('super-admin')) {
            return null;
        }

        if (! $admin->hasRole('branch-admin') || (int) $admin->branch_id !== (int) $swap->branch_id) {
            return "You can't approve swaps for this branch.";
        }

        $involved = in_array((int) $admin->id, [(int) $swap->offered_by, (int) $swap->claimed_by], true);

        if ($involved) {
            $admins = User::query()->role('branch-admin')->where('branch_id', $swap->branch_id)->count();

            if ($admins > 1) {
                return 'Another admin of your branch needs to approve this.';
            }
        }

        return null;
    }

    private function assertDecidable(DutySwap $swap, User $admin, Event $event): void
    {
        if ($error = $this->decisionError($admin, $swap)) {
            throw new RosterRuleViolation($error);
        }

        if (! in_array($swap->status, [SwapStatus::Open, SwapStatus::Claimed], true)) {
            throw new RosterRuleViolation('This request was already decided or cancelled.');
        }

        if ($event->hasStarted()) {
            throw new RosterRuleViolation('This request expired because the service already started.');
        }
    }
}
