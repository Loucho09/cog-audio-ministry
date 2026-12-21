<?php

namespace App\Http\Requests;

use App\Enums\EquipmentCheckResult;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarkEquipmentCheckedRequest extends FormRequest
{
    /** Admins of the item's branch, or the super-admin (EquipmentItemPolicy::check). */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('check', $this->route('item'));
    }

    public function rules(): array
    {
        return [
            'result' => ['required', Rule::enum(EquipmentCheckResult::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
