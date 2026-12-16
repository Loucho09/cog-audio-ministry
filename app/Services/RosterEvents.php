<?php

namespace App\Services;

use App\Enums\EventKind;
use App\Exceptions\RosterRuleViolation;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\EventDutySlot;
use App\Models\Service;
use App\Models\User;
use App\Support\BranchSlots;
use App\Support\NewEvent;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Adds one event (regular, special or ministry) with its duty spots from the roster, and removes it again for Undo.
 * A regular service is filled with its regular volunteers. Sends nothing: members hear about duties only when they are
 * assigned or the board is sent.
 */
class RosterEvents
{
    /** Same length as the weekly generator gives a service. */
    public const DEFAULT_MINUTES = 120;

    public const MAX_PER_ROLE = 20;

    /** Longest event: a week, so a 2- or 3-day camp fits. */
    public const MAX_MINUTES = 7 * 24 * 60;

    public function __construct(
        private readonly Gate $gate,
        private readonly RegularVolunteers $regulars,
        private readonly DutyRosterService $roster,
    ) {}

    /**
     * @throws AuthorizationException when $admin may not add events to $branch
     * @throws ValidationException keyed by kind, service_id, name, preacher, slot_label, host_ministry, date, start_time, minutes, slots, notes
     */
    public function create(User $admin, Branch $branch, NewEvent $data): Event
    {
        $this->authorizeBranch($admin, $branch);

        ['service' => $service, 'name' => $name, 'preacher' => $preacher, 'slotLabel' => $slotLabel,
            'startsAt' => $startsAt, 'minutes' => $minutes, 'slots' => $slots] = $this->checked($branch, $data);

        try {
            $event = DB::transaction(function () use ($branch, $data, $service, $name, $preacher, $slotLabel, $startsAt, $minutes, $slots) {
                $event = Event::create([
                    'branch_id' => $branch->id,
                    'service_id' => $service?->id,
                    'name' => $name,
                    'preacher' => $preacher !== '' ? $preacher : null,
                    'slot_label' => $slotLabel !== '' ? $slotLabel : null,
                    'kind' => $data->kind,
                    'host_ministry' => $data->kind === EventKind::Ministry ? $data->hostMinistry : null,
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->addMinutes($minutes),
                    'notes' => filled($data->notes) ? $data->notes : null,
                ]);

                foreach ($slots as $roleId => $quantity) {
                    $event->dutySlots()->create(['duty_role_id' => (int) $roleId, 'quantity' => (int) $quantity]);
                }

                return $event;
            });
        } catch (UniqueConstraintViolationException) {
            // Two admins saved the same service time at once: the unique index caught the second.
            throw ValidationException::withMessages(['start_time' => __('roster.events.duplicate')]);
        }

        if ($event->kind === EventKind::Regular) {
            $this->fillRegulars($admin, $event);
        }

        return $event;
    }

    /**
     * "Edit event" on the week board: the same answers and rules as "Add event", saved through DutyRosterService::updateEvent
     * (only before it starts; spots can't drop below the people already on them; reminders start again when the time moves).
     * Sends nothing.
     *
     * @throws AuthorizationException when $admin may not change this event
     * @throws ValidationException keyed like create(), plus "event" for a rule the saved duties break
     */
    public function update(User $admin, Event $event, NewEvent $data): Event
    {
        $this->gate->forUser($admin)->authorize('update', $event);

        ['service' => $service, 'name' => $name, 'preacher' => $preacher, 'slotLabel' => $slotLabel,
            'startsAt' => $startsAt, 'minutes' => $minutes, 'slots' => $slots] = $this->checked($event->branch, $data, $event);

        try {
            return $this->roster->updateEvent($event, [
                'service_id' => $service?->id,
                'name' => $name,
                'preacher' => $preacher !== '' ? $preacher : null,
                'slot_label' => $slotLabel !== '' ? $slotLabel : null,
                'kind' => $data->kind,
                'host_ministry' => $data->kind === EventKind::Ministry ? $data->hostMinistry : null,
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->addMinutes($minutes),
                'notes' => filled($data->notes) ? $data->notes : null,
            ], array_map('intval', $slots));
        } catch (RosterRuleViolation $e) {
            throw ValidationException::withMessages(['event' => $e->getMessage()]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['start_time' => __('roster.events.duplicate')]);
        }
    }

    /**
     * "Delete event" on the week board, as the old Events page did: only before it starts, and it also removes every duty on it.
     *
     * @throws AuthorizationException when $admin may not delete this event
     * @throws ValidationException when it has started
     */
    public function remove(User $admin, Event $event): void
    {
        $this->gate->forUser($admin)->authorize('delete', $event);

        DB::transaction(function () use ($event) {
            $current = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($current->hasStarted()) {
                throw ValidationException::withMessages(['event' => __('roster.events.started')]);
            }

            $current->delete(); // duties and spots go with it (cascade), as on the old Events page
        });
    }

    /**
     * Every rule for the sheet's answers. $current is the event being edited: its own time is not a duplicate,
     * and an unchanged start may be today.
     *
     * @return array{service: ?Service, name: string, preacher: string, slotLabel: string, startsAt: CarbonImmutable, minutes: int, slots: array<int, int>}
     */
    private function checked(Branch $branch, NewEvent $data, ?Event $current = null): array
    {
        $errors = [];
        $tz = config('app.timezone');
        $service = null;
        $day = CarbonImmutable::parse($data->date->format('Y-m-d'), $tz); // the calendar day as given, in app time
        $name = trim((string) $data->name);
        $startTime = $data->startTime;
        $minutes = $data->minutes;
        $slots = $data->slots;

        if ($data->kind === EventKind::Regular) {
            $service = $data->serviceId === null ? null
                : Service::query()->where('branch_id', $branch->id)->whereKey($data->serviceId)->first();

            if ($service === null) {
                $errors['service_id'] = __($data->serviceId === null ? 'roster.events.service_needed' : 'roster.events.service');
            } else {
                if ($day->dayOfWeek !== (int) $service->day_of_week || ! $service->runsOn($day)) {
                    $errors['date'] = __('roster.events.service_day');
                }

                $name = $name !== '' ? $name : $service->name;
                $startTime ??= substr((string) $service->start_time, 0, 5);
                $minutes ??= self::DEFAULT_MINUTES;
                $slots ??= $this->serviceSlots($service, $branch);
            }
        } else {
            if ($data->serviceId !== null) {
                $errors['service_id'] = __('roster.events.service_not_allowed');
            }

            if ($data->kind === EventKind::Ministry && ! in_array($data->hostMinistry, config('ministry.host_ministries', []), true)) {
                $errors['host_ministry'] = __('roster.events.host');
            }
        }

        // A regular event without a valid service has no name to fall back on; the service error says enough.
        $nameFromService = $data->kind === EventKind::Regular && isset($errors['service_id']);

        if (($name === '' && ! $nameFromService) || mb_strlen($name) > 255) {
            $errors['name'] = __('roster.events.name');
        }

        $preacher = trim(strip_tags((string) $data->preacher));

        if (mb_strlen($preacher) > 60) {
            $errors['preacher'] = __('roster.events.preacher');
        }

        $slotLabel = trim(strip_tags((string) $data->slotLabel));

        if (mb_strlen($slotLabel) > 30) {
            $errors['slot_label'] = __('roster.events.slot_label');
        }

        if ($data->notes !== null && mb_strlen($data->notes) > 2000) {
            $errors['notes'] = __('roster.events.notes');
        }

        if ($minutes === null || $minutes < 30 || $minutes > self::MAX_MINUTES) {
            $errors['minutes'] = __('roster.events.minutes');
        }

        $startsAt = null;

        if ($startTime === null || ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $startTime)) {
            $errors['start_time'] = __('roster.events.start_time');
        } else {
            $startsAt = $day->setTimeFromTimeString($startTime);

            $moved = $current === null || ! $startsAt->equalTo($current->starts_at);

            if ($moved && $startsAt->lessThanOrEqualTo(now())) {
                $errors['start_time'] = __('roster.events.future');
            } elseif ($service !== null && Event::serviceStartTaken($service->id, $startsAt, $current?->id)) {
                $errors['start_time'] = __('roster.events.duplicate');
            }
        }

        if (! isset($errors['service_id']) && ($slotError = $this->slotError($slots ?? [], $branch, $current)) !== null) {
            $errors['slots'] = $slotError;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return ['service' => $service, 'name' => $name, 'preacher' => $preacher, 'slotLabel' => $slotLabel,
            'startsAt' => $startsAt, 'minutes' => $minutes, 'slots' => $slots];
    }

    /** The event is already saved, so a problem here is reported and the spots stay open. */
    private function fillRegulars(User $admin, Event $event): void
    {
        try {
            $filled = $this->regulars->fill($admin, collect([$event]), tell: false)->assignmentIds;

            if ($filled !== []) {
                Cache::put(self::filledKey($event), $filled, now()->addDay());
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Which duties the regular fill made on this event, so Undo can tell them from people added by hand. */
    private static function filledKey(Event $event): string
    {
        return 'roster-events.regular-fill:'.$event->id;
    }

    /**
     * Undo for "Add event": only before it starts, and while the only people on it are the regulars create() filled in,
     * who were not told and have not answered. Anyone added by hand stops it (also when the cached fill is gone).
     *
     * @throws AuthorizationException when $admin may not manage this event's branch
     * @throws ValidationException when the event has started or has anyone else on it
     */
    public function delete(User $admin, Event $event): void
    {
        $this->gate->forUser($admin)->authorize('create', Event::class);
        $this->gate->forUser($admin)->authorize('view', $event);

        DB::transaction(function () use ($event) {
            $current = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($current->hasStarted()) {
                throw ValidationException::withMessages(['event' => __('roster.events.started')]);
            }

            $filled = Cache::get(self::filledKey($current), []);
            // Locked, so a send or an answer at the same moment either wins or finds the duty gone.
            $duties = $current->assignments()->lockForUpdate()->get();

            if ($duties->contains(fn (DutyAssignment $duty) => ! in_array($duty->id, $filled, true)
                || $duty->notified_at !== null || ! $duty->isUnanswered())) {
                throw ValidationException::withMessages(['event' => __('roster.events.has_people')]);
            }

            DutyAssignment::query()->whereKey($duties->modelKeys())->delete();
            EventDutySlot::query()->where('event_id', $current->id)->delete();
            $current->delete();
        });
    }

    /**
     * What the "Add event" sheet offers for $branch: its active weekly services (with the spots each one asks for,
     * active roles only) and its active duty roles, in list order.
     *
     * @return array{services: list<array{id: int, name: string, day: int, time: string, slots: array<int, int>}>, roles: list<array{id: int, name: string}>}
     *
     * @throws AuthorizationException when $admin may not add events to $branch
     */
    public function choices(User $admin, Branch $branch): array
    {
        $this->authorizeBranch($admin, $branch);

        $roles = DutyRole::query()->where('branch_id', $branch->id)->active()->ordered()->get(['id', 'name']);
        $activeIds = $roles->pluck('id')->all();

        $services = $branch->activeServices()
            ->with('dutySlots:id,service_id,duty_role_id,quantity')
            ->get()
            ->map(fn (Service $service) => [
                'id' => $service->id,
                'name' => $service->name,
                'day' => (int) $service->day_of_week,
                'time' => substr((string) $service->start_time, 0, 5),
                'slots' => $service->dutySlots
                    ->filter(fn ($slot) => in_array($slot->duty_role_id, $activeIds, true))
                    ->mapWithKeys(fn ($slot) => [$slot->duty_role_id => (int) $slot->quantity])
                    ->all(),
            ])
            ->values()
            ->all();

        return [
            'slotPresets' => BranchSlots::presets($branch),
            'services' => $services,
            'roles' => $roles->map(fn (DutyRole $role) => ['id' => $role->id, 'name' => $role->name])->values()->all(),
        ];
    }

    /** Branch-admin: own branch only. Super-admin: any branch (Gate::before). Members: never. */
    private function authorizeBranch(User $admin, Branch $branch): void
    {
        $this->gate->forUser($admin)->authorize('create', Event::class);
        $this->gate->forUser($admin)->authorize('view', $branch);
    }

    /** @return array<int, int> the service's spots, keeping only roles still active in the branch */
    private function serviceSlots(Service $service, Branch $branch): array
    {
        return $service->dutySlots()
            ->whereHas('dutyRole', fn ($q) => $q->where('branch_id', $branch->id)->active())
            ->pluck('quantity', 'duty_role_id')
            ->map(fn ($qty) => (int) $qty)
            ->all();
    }

    /** @param  array<int, int>  $slots */
    private function slotError(array $slots, Branch $branch, ?Event $current = null): ?string
    {
        if ($slots === []) {
            return __('roster.events.slots');
        }

        foreach ($slots as $qty) {
            if ((int) $qty < 1 || (int) $qty > self::MAX_PER_ROLE) {
                return __('roster.events.slots');
            }
        }

        $ids = array_map('intval', array_keys($slots));
        // Editing: a role the event already uses may stay even if it was switched off since.
        $kept = $current?->dutySlots()->pluck('duty_role_id')->all() ?? [];
        $valid = DutyRole::query()->where('branch_id', $branch->id)->whereKey($ids)
            ->where(fn ($q) => $q->active()->orWhereIn('id', $kept))->count();

        return $valid === count($ids) ? null : __('roster.events.role');
    }
}
