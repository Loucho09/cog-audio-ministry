<?php

namespace App\Http\Requests;

use App\Enums\EventKind;
use App\Support\NewEvent;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

/**
 * "Add event" sheet on the week board. Shape only (types, lengths, the kind); RosterEvents::create() checks the rules
 * (branch service and roles, future start, length, spots).
 */
class StoreRosterEventRequest extends BoardActionRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return parent::rules() + [
            'kind' => ['required', Rule::enum(EventKind::class)],
            'service_id' => ['nullable', 'integer'],
            'name' => ['nullable', 'string', 'max:255'],
            'preacher' => ['nullable', 'string', 'max:60'],
            'slot_label' => ['nullable', 'string', 'max:30'],
            'host_ministry' => ['nullable', 'string', 'max:60'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'minutes' => ['required', 'integer'],
            'slots' => ['nullable', 'array', 'max:50'],
            'slots.*' => ['integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** The typed answers for RosterEvents::create(). */
    public function newEvent(): NewEvent
    {
        $slots = [];

        foreach ((array) $this->input('slots', []) as $roleId => $quantity) {
            if ((int) $quantity > 0) {
                $slots[(int) $roleId] = (int) $quantity;
            }
        }

        return new NewEvent(
            kind: EventKind::from($this->string('kind')->toString()),
            date: CarbonImmutable::createFromFormat('!Y-m-d', $this->string('date')->toString(), config('app.timezone')),
            serviceId: $this->filled('service_id') ? $this->integer('service_id') : null,
            name: $this->filled('name') ? $this->string('name')->toString() : null,
            hostMinistry: $this->filled('host_ministry') ? $this->string('host_ministry')->toString() : null,
            startTime: $this->string('start_time')->toString(),
            minutes: $this->integer('minutes'),
            slots: $slots === [] ? null : $slots, // none sent: a regular event takes the service's spots
            notes: $this->filled('notes') ? $this->string('notes')->toString() : null,
            preacher: $this->filled('preacher') ? $this->string('preacher')->trim()->toString() : null,
            slotLabel: $this->filled('slot_label') ? $this->string('slot_label')->trim()->toString() : null,
        );
    }
}
