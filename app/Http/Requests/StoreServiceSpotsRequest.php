<?php

namespace App\Http\Requests;

use App\Services\RosterEvents;

/** "Spots" sheet on the week board. Shape only; ServiceSpots::save() checks the rules (branch, roles, 1 to 20 people). */
class StoreServiceSpotsRequest extends BoardActionRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return parent::rules() + [
            'service_id' => ['required', 'integer'],
            'slots' => ['nullable', 'array', 'max:50'],
            'slots.*' => ['integer'],
            'also_for' => ['nullable', 'array', 'max:100'],
            'also_for.*' => ['integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'service_id.*' => __('roster.spots.service_gone'),
            'slots.*' => __('roster.spots.role_gone'),
            'slots.*.integer' => __('roster.spots.people', ['max' => RosterEvents::MAX_PER_ROLE]),
            'also_for.*' => __('roster.spots.other_gone'),
            'also_for.*.integer' => __('roster.spots.other_gone'),
        ];
    }

    /** @return array<int, int> duty role id => people */
    public function slots(): array
    {
        $slots = [];

        foreach ($this->input('slots') ?? [] as $roleId => $people) {
            $slots[(int) $roleId] = (int) $people;
        }

        return array_filter($slots); // 0 people = this role is not needed
    }

    /** @return list<int> */
    public function alsoFor(): array
    {
        return array_map('intval', array_values($this->input('also_for') ?? []));
    }
}
