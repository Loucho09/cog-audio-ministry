<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $m = fn (string $key, array $replace = []): string => __('auth.messages.'.$key, $replace);

        return [
            'current_password.required' => $m('current_required'),
            'current_password.current_password' => $m('current_wrong'),
            'password.required' => $m('password_required'),
            'password.confirmed' => $m('password_confirmed'),
            'password.different' => $m('password_different'),
            'password.min' => $m('password_min', ['min' => config('ministry.password_min')]),
            'password.letters' => $m('password_letters'),
            'password.numbers' => $m('password_numbers'),
        ];
    }
}
