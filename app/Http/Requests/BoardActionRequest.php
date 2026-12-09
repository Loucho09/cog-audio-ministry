<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Week and branch carried by every week-board button. Authorization is the Policy in the controller. */
class BoardActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'week' => ['nullable', 'date_format:Y-m-d'],
            'branch' => ['nullable', 'integer'],
            // Seat sheet "Change person": after removing, open the picker on the same seat.
            'then' => ['nullable', 'in:change'],
        ];
    }
}
