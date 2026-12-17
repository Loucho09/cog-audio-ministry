<?php

namespace App\Http\Requests\Security;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** Step 1 of "Secure your account": replace the temporary password (brain/Features/recovery-email.md). */
class SetOwnPasswordRequest extends FormRequest
{
    /** Long passphrases beat clever symbols: 15+ characters, nothing seen in a leak (owner, 2026-12-17; racket string card). */
    public const MIN_LENGTH = 15;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required', 'confirmed', 'different:current_password',
                Password::min(self::MIN_LENGTH)->uncompromised(),
            ],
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
            'password.min' => $m('password_min', ['min' => self::MIN_LENGTH]),
            'password.password.uncompromised' => __('security.password.uncompromised'),
        ];
    }
}
