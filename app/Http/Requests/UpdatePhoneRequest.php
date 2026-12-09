<?php

namespace App\Http\Requests;

use App\Support\PhilippinePhone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/** Own contact number on /settings (brain/Features/member-phone.md). Errors go to their own "phone" bag. */
class UpdatePhoneRequest extends FormRequest
{
    protected $errorBag = 'phone';

    /** On error, land back on the contact card so the message is in view (not the top of /settings). */
    protected function getRedirectUrl(): string
    {
        return route('settings.edit').'#contact';
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Empty clears the number. Otherwise it must be a Philippine mobile number.
            'phone' => [
                'bail', 'nullable', 'string', 'max:25',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (PhilippinePhone::normalize((string) $value) === null) {
                        $fail(__('settings.contact.invalid'));
                    }
                },
            ],
        ];
    }

    /** The stored form (+639XXXXXXXXX), or null to clear. */
    public function normalizedPhone(): ?string
    {
        return PhilippinePhone::normalize($this->validated('phone'));
    }
}
