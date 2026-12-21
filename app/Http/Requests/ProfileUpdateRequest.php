<?php

namespace App\Http\Requests;

use App\Support\Input;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    private function emailChanged(): bool
    {
        return mb_strtolower(Input::text($this->input('email'))) !== mb_strtolower($this->user()->email);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'bail',
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                // Your own recovery email cannot also be your sign-in email. Another account's address
                // gets no error here: AccountSecurity::requestEmailChange answers it like a free one
                // and mails it nothing, so nobody can learn which addresses have accounts (QA M2/M6).
                function (string $attribute, mixed $value, Closure $fail): void {
                    $own = $this->user()->recovery_email;
                    if ($this->emailChanged() && is_string($value) && filled($own) && mb_strtolower(trim($value)) === mb_strtolower($own)) {
                        $fail(__('security.email_change.own_recovery'));
                    }
                },
            ],
            // Only needed when the email changes, so a stolen session cannot silently swap it.
            'current_password' => [
                Rule::requiredIf($this->emailChanged()),
                'nullable',
                Rule::when($this->emailChanged(), ['current_password']),
            ],
        ];
    }
}
