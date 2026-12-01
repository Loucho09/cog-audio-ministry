<?php

namespace App\Http\Requests;

/** One member for one empty spot on the week board. */
class AssignSeatRequest extends BoardActionRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return parent::rules() + [
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'duty_role_id' => ['required', 'integer', 'exists:duty_roles,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }
}
