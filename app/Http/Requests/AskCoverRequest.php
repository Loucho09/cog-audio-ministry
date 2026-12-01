<?php

namespace App\Http\Requests;

use App\Services\DutyRosterService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** "Send request" on the cover form: everyone in the branch, or one person, plus an optional reason. */
class AskCoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'who' => ['required', Rule::in(['everyone', 'one'])],
            'person' => ['required_if:who,one', 'nullable', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', Rule::in(DutyRosterService::DECLINE_REASONS)],
        ];
    }
}
