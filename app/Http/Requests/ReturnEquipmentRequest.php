<?php

namespace App\Http\Requests;

use App\Enums\ReturnCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnEquipmentRequest extends FormRequest
{
    /** The service decides who may return; this only validates input. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'condition' => ['required', Rule::enum(ReturnCondition::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
