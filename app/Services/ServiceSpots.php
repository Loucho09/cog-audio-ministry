<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\DutyRole;
use App\Models\Service;
use App\Models\User;
use App\Support\SpotsChange;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The spots a regular service asks for every week, set from the week board. Events already on the calendar never change
 * and nobody is told. Only active roles count as spots; rows of an inactive role are left alone.
 */
final class ServiceSpots
{
    public function __construct(private readonly Gate $gate) {}

    /**
     * Set the weekly spots of one service, and give the same spots to others that have none. All or nothing.
     *
     * @param  array<int, int>  $slots  duty role id => people (1-20); [] removes the service's spots
     * @param  list<int>  $alsoFor  other services of $branch that have no spots yet
     *
     * @throws AuthorizationException when $admin may not update these services
     * @throws ValidationException keyed by service_id, slots, also_for
     */
    public function save(User $admin, Branch $branch, int $serviceId, array $slots, array $alsoFor = []): SpotsChange
    {
        $this->gate->forUser($admin)->authorize('viewAny', Service::class);

        $others = array_values(array_diff(array_unique($alsoFor), [$serviceId]));

        try {
            return DB::transaction(function () use ($admin, $branch, $serviceId, $slots, $others) {
                $services = $this->lockServices($admin, [$serviceId, ...$others]);
                $usable = $services->filter(fn (Service $service) => $service->is_active && $service->belongsToBranch($branch));
                $roleIds = $this->activeRoleIds($branch->id);

                $this->check($usable, $serviceId, $slots, $others, $roleIds);

                $before = [];

                foreach ([$serviceId, ...$others] as $id) {
                    $before[$id] = $this->spots($usable[$id], $roleIds);
                    $this->write($usable[$id], $slots, $roleIds);
                }

                return new SpotsChange($usable[$serviceId]->name, $before, $slots);
            }, attempts: 3); // try again when the admin panel writes the same rows at that moment
        } catch (UniqueConstraintViolationException) {
            // The admin panel added a spot to one of these services at the same moment.
            throw ValidationException::withMessages(['slots' => __('roster.spots.just_changed')]);
        }
    }

    /**
     * Put back what save() replaced.
     *
     * @throws AuthorizationException
     * @throws ValidationException (spots) when the spots were changed again since, or a service or role is gone
     */
    public function undo(User $admin, SpotsChange $change): void
    {
        $this->gate->forUser($admin)->authorize('viewAny', Service::class);

        DB::transaction(function () use ($admin, $change) {
            $services = $this->lockServices($admin, $change->serviceIds());
            $roleIds = $this->activeRoleIds($services->first()?->branch_id);

            foreach ($change->before as $id => $before) {
                $same = $services->has($id) && $this->spots($services[$id], $roleIds) == $change->after; // == : any order

                if (! $same || array_diff(array_keys($before), $roleIds) !== []) {
                    throw ValidationException::withMessages(['spots' => __('roster.spots.undo_changed')]);
                }
            }

            foreach ($change->before as $id => $before) {
                $this->write($services[$id], $before, $roleIds);
            }
        }, attempts: 3);
    }

    /**
     * The services by id, locked until the transaction ends so two saves never mix. Every one found must be $admin's to update.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Service>
     */
    private function lockServices(User $admin, array $ids): Collection
    {
        $services = Service::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $services->each(fn (Service $service) => $this->gate->forUser($admin)->authorize('update', $service));

        return $services->load('dutySlots');
    }

    /**
     * @param  Collection<int, Service>  $usable  active services of the branch, by id
     * @param  array<int, int>  $slots
     * @param  list<int>  $others
     * @param  list<int>  $roleIds
     */
    private function check(Collection $usable, int $serviceId, array $slots, array $others, array $roleIds): void
    {
        $errors = [];

        if (! $usable->has($serviceId)) {
            $errors['service_id'] = __('roster.spots.service_gone');
        }

        if ($slots === [] && $others !== []) {
            $errors['slots'] = __('roster.spots.none_for_others');
        } elseif (collect($slots)->contains(fn (int $people) => $people < 1 || $people > RosterEvents::MAX_PER_ROLE)) {
            $errors['slots'] = __('roster.spots.people', ['max' => RosterEvents::MAX_PER_ROLE]);
        } elseif (array_diff(array_keys($slots), $roleIds) !== []) {
            $errors['slots'] = __('roster.spots.role_gone');
        }

        if ($usable->only($others)->count() !== count($others)) {
            $errors['also_for'] = __('roster.spots.other_gone');
        } else {
            $filled = $usable->only($others)->filter(fn (Service $service) => $this->spots($service, $roleIds) !== []);

            if ($filled->isNotEmpty()) {
                $errors['also_for'] = __('roster.spots.other_filled', ['names' => $filled->pluck('name')->unique()->join(', ', ' '.__('roster.spots.and').' ')]);
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @return list<int> */
    private function activeRoleIds(?int $branchId): array
    {
        return DutyRole::query()->where('branch_id', $branchId)->active()->pluck('id')->all();
    }

    /**
     * @param  list<int>  $roleIds  active roles
     * @return array<int, int> duty role id => people, active roles only (the same spots the week board lists)
     */
    private function spots(Service $service, array $roleIds): array
    {
        return $service->dutySlots->whereIn('duty_role_id', $roleIds)->pluck('quantity', 'duty_role_id')->all();
    }

    /**
     * @param  array<int, int>  $slots
     * @param  list<int>  $roleIds  active roles
     */
    private function write(Service $service, array $slots, array $roleIds): void
    {
        $service->dutySlots()->whereIn('duty_role_id', array_diff($roleIds, array_keys($slots)))->delete();

        foreach ($slots as $roleId => $people) {
            $service->dutySlots()->updateOrCreate(['duty_role_id' => $roleId], ['quantity' => $people]);
        }
    }
}
