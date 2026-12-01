<?php

namespace App\Http\Requests;

use App\Services\EquipmentLookup;
use Illuminate\Foundation\Http\FormRequest;

class ScanCodeRequest extends FormRequest
{
    /** Any logged-in user; the branch rule lives in EquipmentLookup. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => trim((string) $this->input('code'))]);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', 'regex:'.EquipmentLookup::CODE_PATTERN],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Enter the code printed on the label, like EQ-0012.',
        ];
    }
}
