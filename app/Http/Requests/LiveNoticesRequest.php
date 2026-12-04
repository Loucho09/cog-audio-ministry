<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LiveNoticesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'after' => ['nullable', 'uuid'],
        ];
    }
}
