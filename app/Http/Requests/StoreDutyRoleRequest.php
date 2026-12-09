<?php

namespace App\Http\Requests;

/** "Missing a role? Add one" in the Add event sheet. DutyRoles::addForBranch() tidies and checks the name. */
class StoreDutyRoleRequest extends BoardActionRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return parent::rules() + [
            'name' => ['required', 'string', 'max:100'],
        ];
    }
}
