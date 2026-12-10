<?php

namespace App\Http\Requests;

/**
 * One or more members for one spot on the week board: user_id (one tap) or user_ids[] (ticked, 1 to 20).
 * When both are sent, the tapped user_id wins (see userIds()).
 */
class AssignSeatRequest extends BoardActionRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return parent::rules() + [
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'duty_role_id' => ['required', 'integer', 'exists:duty_roles,id'],
            // No exists:users rule: the controller looks people up inside the event's branch only, so an unknown id
            // and another branch's member get the same "cannot be given duties" answer.
            'user_id' => ['required_without:user_ids', 'nullable', 'integer', 'min:1'],
            'user_ids' => ['required_without:user_id', 'nullable', 'array', 'min:1', 'max:20'],
            'user_ids.*' => ['integer', 'min:1', 'distinct'],
        ];
    }

    /** @return list<int> the people to add, in the order sent */
    public function userIds(): array
    {
        if ($this->filled('user_id')) {
            return [$this->integer('user_id')];
        }

        return array_values(array_map('intval', (array) $this->input('user_ids', [])));
    }
}
