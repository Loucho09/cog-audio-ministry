<?php

namespace App\Http\Requests;

use App\Services\DutyRosterService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** "I can't" on a duty, with an optional reason. Authorization is the `respond` Policy in the controller. */
class DeclineDutyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', Rule::in(DutyRosterService::DECLINE_REASONS)],
        ];
    }
}
