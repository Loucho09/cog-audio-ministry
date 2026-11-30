<?php

namespace App\Http\Requests;

use App\Enums\JoinExperience;
use App\Enums\JoinRole;
use App\Models\JoinApplication;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreJoinApplicationRequest extends FormRequest
{
    public const DUPLICATE_MESSAGE = 'We could not accept an application with this email. If you have already applied or have an account, please wait for our reply or contact us.';

    public const SUCCESS_MESSAGE = "Salamat! We'll message you within the week.";

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Honeypot first: bots get the thank-you page before any validation or database lookup.
        if ($this->isBot()) {
            throw new HttpResponseException(
                $this->expectsJson()
                    ? response()->json(['ok' => true, 'message' => self::SUCCESS_MESSAGE], 201)
                    : redirect()->route('join.thanks')
            );
        }

        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'full_name' => trim((string) $this->input('full_name')),
        ]);
    }

    /**
     * available_services must belong to the chosen branch (the form only lists the main branch's services, and hides
     * the field for other branches, so a service id from another branch is a tampered request).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:120'],
            'age' => ['nullable', 'integer', 'min:1', 'max:120'],
            // Philippine mobile: 09XX XXX XXXX or +63 9XX XXX XXXX, spaces or dashes optional (same rule as join-form.js).
            'contact_number' => ['required', 'string', 'max:30', 'regex:/^(?:09\d{2}|\+63[\s-]?9\d{2})[\s-]?\d{3}[\s-]?\d{4}$/D'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'facebook_url' => ['nullable', 'url:https', 'max:255'],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')],
            'role' => ['required', Rule::enum(JoinRole::class)],
            'experience' => ['required', Rule::enum(JoinExperience::class)],
            'available_services' => ['nullable', 'array', 'max:50'],
            'available_services.*' => ['integer', 'distinct', Rule::exists('services', 'id')->where('is_active', true)->where('branch_id', $this->integer('branch_id'))],
            'message' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'contact_number.regex' => 'Please use a PH mobile number, e.g. 0917 123 4567 or +63 917 123 4567.',
            'consent.accepted' => 'Please tick the box to let us contact you about your application.',
            'role.required' => 'Please choose where you would like to serve.',
            'experience.required' => 'Please tell us your experience level.',
            'branch_id.required' => 'Please choose a branch.',
            'branch_id.exists' => 'Please choose a branch from the list.',
        ];
    }

    /** One generic message for "already a member" and "already pending" so neither case is revealed. */
    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->has('email')) {
                return;
            }

            if (self::emailTaken($this->input('email'))) {
                $validator->errors()->add('email', self::DUPLICATE_MESSAGE);
            }
        }];
    }

    /** Email is stored lowercase and MySQL collation is case-insensitive, so a plain match is enough. */
    public static function emailTaken(string $email): bool
    {
        return User::where('email', $email)->exists()
            || JoinApplication::pending()->where('email', $email)->exists();
    }

    public function isBot(): bool
    {
        return filled($this->input('website'));
    }
}
