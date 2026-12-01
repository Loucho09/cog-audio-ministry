<?php

namespace App\Http\Requests;

/** A guest name for one empty spot on the week board (the roster service checks length and clashes). */
class AssignGuestSeatRequest extends BoardActionRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return parent::rules() + [
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'duty_role_id' => ['required', 'integer', 'exists:duty_roles,id'],
            'guest_name' => ['required', 'string', 'max:100'],
        ];
    }
}
