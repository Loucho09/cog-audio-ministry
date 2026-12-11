<?php

namespace App\Services;

use App\Enums\DutyStatus;
use App\Enums\EventKind;
use App\Exceptions\RosterRuleViolation;
use App\Exceptions\SpotAlreadyFilled;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\MemberUnavailability;
use App\Models\RegularDuty;
use App\Models\Service;
use App\Models\ServiceDutySlot;
use App\Models\User;
use App\Notifications\DutiesAssigned;
use App\Notifications\DutyAssigned;
use App\Support\FillResult;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Members who serve the same duty at the same weekly service, every week. Setting one fills the open spots already on the
 * calendar; new services are filled when they are created. A spot is filled once: a date an admin cleared stays clear.
 * The duties arrive accepted: the member is asked nothing and can still say "I can't" (DutyAssignment::isAutoAccepted).
 * Every duty goes through DutyRosterService, so its locks and rules stay in one place.
 * Leaving the branch or the member role removes them (User::booted, AssignRole).
 */
final class RegularVolunteers
{
    public function __construct(private readonly Gate $gate, private readonly DutyRosterService $roster) {}

    /**
     * Replace a member's regular duties. New ones also take open spots already on the calendar, and accept the duties there
     * that still wait for this member's answer.
     * A duty they already had is kept as it is, even when its service or spots are gone, so it never blocks a save.
     *
     * @param  list<array{service_id: int, duty_role_id: int}>  $duties
     *
     * @throws AuthorizationException when $admin may not manage this member, or they are not a plain member with a branch
     * @throws ValidationException keyed by duties.N.service_id, duties.N.duty_role_id
     */
    public function set(User $admin, User $member, array $duties, bool $tell = true): FillResult
    {
        $this->gate->forUser($admin)->authorize('update', $member);

        /** @var Collection<int, RegularDuty> $added */
        $added = DB::transaction(function () use ($admin, $member, $duties) {
            // Lock order: the member, then the services by id. Checked again on the locked row: they may have just moved.
            $member = User::query()->whereKey($member->id)->lockForUpdate()->firstOrFail();
            $this->gate->forUser($admin)->authorize('update', $member);

            if ($member->branch_id === null || ! $this->isPlainMember($member)) {
                throw new AuthorizationException(__('roster.regulars.members_only'));
            }

            $current = RegularDuty::query()->where('user_id', $member->id)->lockForUpdate()->get()->keyBy(fn (RegularDuty $r) => $this->key($r->service_id, $r->duty_role_id));
            $wanted = $this->check($member, array_values($duties), $current);

            RegularDuty::query()->whereKey($current->diffKeys($wanted)->pluck('id'))->delete();

            return $wanted->diffKeys($current)->map(fn (array $pair) => RegularDuty::query()->create([
                'user_id' => $member->id,
                'service_id' => $pair[0],
                'duty_role_id' => $pair[1],
                'assigned_by' => $admin->id,
            ]))->values();
        }, attempts: 3);

        if ($added->isEmpty()) {
            return new FillResult;
        }

        // After the save, so assign() takes its own locks in its own order (event, member, spot).
        return $this->place($admin, $this->fillable($admin)->whereIn('service_id', $added->pluck('service_id')->unique())->get(), $added, $tell);
    }

    /**
     * Fill services just put on the calendar with their regulars, the ones set first going first.
     *
     * @param  Collection<int, Event>  $events  events just created; only regular services $admin may manage are filled
     *
     * @throws AuthorizationException when $admin does not manage events
     */
    public function fill(User $admin, Collection $events, bool $tell): FillResult
    {
        $this->gate->forUser($admin)->authorize('create', Event::class);

        $events = $this->fillable($admin)->whereKey($events->pluck('id'))->get();

        if ($events->isEmpty()) {
            return new FillResult;
        }

        return $this->place($admin, $events, RegularDuty::query()->whereIn('service_id', $events->pluck('service_id')->unique())->orderBy('id')->get(), $tell);
    }

    /**
     * The wanted duties as [service id, duty role id], by key. Only new ones are checked.
     *
     * @param  list<mixed>  $duties
     * @param  Collection<string, RegularDuty>  $current
     * @return Collection<string, array{0: int, 1: int}>
     *
     * @throws ValidationException
     */
    private function check(User $member, array $duties, Collection $current): Collection
    {
        $pairs = array_map(fn ($duty) => [self::id($duty['service_id'] ?? null), self::id($duty['duty_role_id'] ?? null)], $duties);

        // Locked so two admins saving at once cannot go over the spots.
        $services = Service::query()->whereKey(array_filter(array_column($pairs, 0)))
            ->where('branch_id', $member->branch_id)->active()
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        // Locking reads: inside the transaction a plain read could miss what the other admin just saved.
        $slots = ServiceDutySlot::query()->whereIn('service_id', $services->keys())
            ->whereHas('dutyRole', fn ($q) => $q->where('branch_id', $member->branch_id)->active())
            ->with('dutyRole')->sharedLock()->get();
        $others = RegularDuty::query()->whereIn('service_id', $services->keys())->whereKeyNot($current->pluck('id'))
            ->whereHas('user', fn ($q) => $q->where('branch_id', $member->branch_id))
            ->sharedLock()->get()->countBy(fn (RegularDuty $r) => $this->key($r->service_id, $r->duty_role_id));

        $wanted = collect();
        $errors = [];

        foreach ($pairs as $i => [$serviceId, $roleId]) {
            $key = $this->key($serviceId, $roleId);
            $service = $services->get($serviceId);
            $spots = $slots->where('service_id', $serviceId);
            $slot = $spots->firstWhere('duty_role_id', $roleId);

            $error = match (true) {
                $serviceId === null => ['service_id', __('roster.regulars.pick_service')],
                $wanted->has($key) => ['duty_role_id', __('roster.regulars.twice')],
                $current->has($key) => null,
                $service === null => ['service_id', __('roster.events.service')],
                $spots->isEmpty() => ['service_id', __('roster.regulars.no_spots', ['service' => $service->name])],
                $roleId === null => ['duty_role_id', __('roster.regulars.pick_role')],
                $slot === null => ['duty_role_id', __('roster.regulars.role_gone')],
                $others->get($key, 0) >= $slot->quantity => ['duty_role_id', trans_choice('roster.regulars.limit', $slot->quantity, [
                    'count' => $slot->quantity, 'service' => $service->name, 'role' => $slot->dutyRole->name,
                ])],
                default => null,
            };

            if ($error !== null) {
                $errors["duties.$i.{$error[0]}"] = $error[1];
            } else {
                $wanted->put($key, [$serviceId, $roleId]);
            }
        }

        return $errors === [] ? $wanted : throw ValidationException::withMessages($errors);
    }

    /** Upcoming regular services $admin may manage, with what place() reads. */
    private function fillable(User $admin): Builder
    {
        return Event::query()->visibleTo($admin)
            ->where('kind', EventKind::Regular->value)
            ->where('starts_at', '>', now())
            ->whereHas('service', fn ($q) => $q->active())
            ->with(['dutySlots', 'assignments'])
            ->orderBy('starts_at')->orderBy('id');
    }

    /**
     * @param  EloquentCollection<int, Event>  $events
     * @param  Collection<int, RegularDuty>  $regulars  in the order they go first
     */
    private function place(User $admin, EloquentCollection $events, Collection $regulars, bool $tell): FillResult
    {
        $byService = EloquentCollection::make($regulars)->load(['user.roles', 'dutyRole'])->groupBy('service_id');
        $made = [];
        $accepted = [];
        $skipped = [];

        foreach ($events as $event) {
            foreach ($byService->get($event->service_id, []) as $regular) {
                $mine = $event->assignments->where('user_id', $regular->user_id)->where('duty_role_id', $regular->duty_role_id);

                $serves = $this->isPlainMember($regular->user) && (int) $regular->user->branch_id === (int) $event->branch_id;
                $current = $mine->first(fn (DutyAssignment $duty) => ! in_array($duty->status, [DutyStatus::Declined, DutyStatus::Swapped], true));

                if ($current !== null) { // already on this spot
                    if ($serves && $current->status === DutyStatus::Assigned) {
                        $this->accept($current, $regular, $accepted);
                    }

                    continue;
                }

                $reason = match (true) {
                    ! $serves => 'not_member',
                    ! $regular->dutyRole->is_active || ! $event->dutySlots->contains('duty_role_id', $regular->duty_role_id) => 'no_spot',
                    $mine->contains('status', DutyStatus::Declined) => 'declined',
                    default => $this->assign($admin, $event, $regular, $made),
                };

                if ($reason !== null) {
                    $skipped[] = [
                        'user_id' => $regular->user_id,
                        'name' => $regular->user->name,
                        'role' => $regular->dutyRole->name,
                        'starts_at' => $event->starts_at,
                        'reason' => $reason,
                    ];
                }
            }
        }

        return new FillResult(array_column($made, 'id'), $tell ? $this->tell($made, $accepted) : 0, $skipped, count($accepted));
    }

    /**
     * @param  list<DutyAssignment>  $made  the new duty is added here
     * @return string|null why it could not be given, or null when it was
     */
    private function assign(User $admin, Event $event, RegularDuty $regular, array &$made): ?string
    {
        try {
            $made[] = $this->roster->assign($event, $regular->dutyRole, $regular->user, $admin, notify: false, accepted: true)->setRelation('user', $regular->user);

            return null;
        } catch (SpotAlreadyFilled) {
            return 'full';
        } catch (RosterRuleViolation) {
            return MemberUnavailability::blocks($regular->user, $event) ? 'away' : 'problem';
        } catch (Throwable $e) {
            report($e); // One failed spot must not stop the others or lose the service that was just created.

            return 'problem';
        }
    }

    /** @param  list<DutyAssignment>  $accepted  the duty is added here when it was still waiting for an answer */
    private function accept(DutyAssignment $duty, RegularDuty $regular, array &$accepted): void
    {
        try {
            if (($fresh = $this->roster->acceptForRegular($duty)) !== null) {
                $accepted[] = $fresh->setRelation('user', $regular->user);
            }
        } catch (Throwable $e) {
            report($e); // It keeps waiting for an answer, like before.
        }
    }

    /**
     * One message per person with all their dates.
     *
     * @param  list<DutyAssignment>  $made
     * @param  list<DutyAssignment>  $accepted  duties they already had. One told earlier with "please reply" is told again in
     *                                          this message, because now there is nothing to reply to.
     * @return int people told
     */
    private function tell(array $made, array $accepted): int
    {
        $told = 0;

        foreach (collect([...$made, ...$accepted])->groupBy('user_id') as $duties) {
            $claimed = [];

            try {
                [$toldBefore, $new] = $duties->partition(fn (DutyAssignment $duty) => $duty->notified_at !== null);
                $claimed = $this->claim($new->pluck('id')->all());
                $ids = [...$toldBefore->pluck('id')->all(), ...$claimed];

                if ($ids === []) {
                    continue; // "Send to members" told them first
                }

                $duties->first()->user->notify(count($ids) === 1
                    ? new DutyAssigned($duties->firstWhere('id', $ids[0]))
                    : new DutiesAssigned($ids));
                $told++;
            } catch (Throwable $e) {
                report($e); // The duties are saved; one bad address must not stop the others.
                // The new ones are not told after all, so "Send to members" can still reach them.
                DutyAssignment::query()->whereKey($claimed)->update(['notified_at' => null]);
            }
        }

        return $told;
    }

    /**
     * Marks the duties as told before the message goes out, like WeekBoard::sendToMembers: only the call that flips
     * notified_at from NULL may notify, so nobody is told twice.
     *
     * @param  list<int>  $ids
     * @return list<int> the ones this call may tell
     */
    private function claim(array $ids): array
    {
        return DB::transaction(function () use ($ids) {
            $mine = DutyAssignment::query()->whereKey($ids)->whereNull('notified_at')
                ->autoAccepted()
                ->orderBy('id')->lockForUpdate()->pluck('id')->all();
            DutyAssignment::query()->whereKey($mine)->update(['notified_at' => now()]);

            return $mine;
        });
    }

    private function isPlainMember(User $user): bool
    {
        return $user->hasRole('member') && ! $user->isAdminRole();
    }

    private function key(?int $serviceId, ?int $roleId): string
    {
        return $serviceId.':'.$roleId;
    }

    private static function id(mixed $value): ?int
    {
        return is_int($value) || (is_string($value) && ctype_digit($value)) ? (int) $value : null;
    }
}
