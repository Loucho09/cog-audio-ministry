<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\AccountSecurity;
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
                Rule::unique(User::class)->ignore($this->user()->id),
                // A recovery email (anyone's, your own too) cannot become a sign-in email.
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($this->emailChanged() && is_string($value) && app(AccountSecurity::class)->emailIsTaken($value, $this->user())) {
                        $fail(__('security.email_change.taken'));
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
