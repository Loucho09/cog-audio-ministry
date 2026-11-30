<?php

namespace App\Http\Requests;

use App\Enums\JoinExperience;
use App\Enums\JoinRole;
use App\Models\JoinApplication;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Str;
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
                    // Same shape as a real success, so a bot cannot tell the two apart.
                    ? response()->json([
                        'ok' => true,
                        'message' => self::SUCCESS_MESSAGE,
                        'first_name' => Str::before(trim((string) $this->input('full_name')), ' '),
                        'contact_number' => self::displayNumber(self::normalizeNumber($this->input('contact_number'))),
                    ], 201)
                    : redirect()->route('join.thanks')
            );
        }

        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'full_name' => trim((string) preg_replace('/\s+/u', ' ', (string) $this->input('full_name'))),
            'contact_number' => self::normalizeNumber($this->input('contact_number')),
            'special_events' => $this->boolean('special_events'),
        ]);
    }

    /** Returns the 10 digits after +63 (e.g. 9171234567) when the input looks like a PH mobile; otherwise the digits as typed. */
    public static function normalizeNumber(mixed $value): string
    {
        $digits = preg_replace('/\D+/', '', is_scalar($value) ? (string) $value : '');

        if (str_starts_with($digits, '63') && strlen($digits) === 12) {
            return substr($digits, 2);
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            return substr($digits, 1);
        }

        return $digits;
    }

    /** "+639171234567" for storage. */
    public static function storedNumber(string $ten): string
    {
        return '+63'.$ten;
    }

    /** "+63 917 123 4567" for display. */
    public static function displayNumber(string $ten): string
    {
        return '+63 '.substr($ten, 0, 3).' '.substr($ten, 3, 3).' '.substr($ten, 6);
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
            'full_name' => ['required', 'string', 'max:80', 'regex:/^\S+\s+\S+/u'],
            'age' => ['nullable', 'integer', 'min:1', 'max:120'],
            // Normalised in prepareForValidation to the 10 digits after +63.
            'contact_number' => ['required', 'string', 'regex:/^9\d{9}$/D'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'facebook_url' => ['nullable', 'url:https', 'max:255'],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')],
            'roles' => ['required', 'array', 'min:1', 'max:5'],
            'roles.*' => ['required', 'distinct', Rule::enum(JoinRole::class)],
            'special_events' => ['boolean'],
            'experience' => ['required', Rule::enum(JoinExperience::class)],
            'available_services' => ['nullable', 'array', 'max:50'],
            'available_services.*' => ['integer', 'distinct', Rule::exists('services', 'id')->where('is_active', true)->where('branch_id', $this->integer('branch_id'))],
            'message' => ['nullable', 'string', 'max:500'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.regex' => 'Please add your first and last name.',
            'full_name.required' => 'Please add your first and last name.',
            'contact_number.regex' => 'Use a PH mobile number like 917 123 4567.',
            'contact_number.required' => 'Use a PH mobile number like 917 123 4567.',
            'email.email' => 'That email looks incomplete.',
            'consent.accepted' => 'Please tick the box to let us contact you about your application.',
            'roles.required' => 'Please choose where you would like to serve.',
            'roles.min' => 'Please choose where you would like to serve.',
            'experience.required' => 'Please tell us your experience level.',
            'branch_id.required' => 'Please choose a branch.',
            'branch_id.exists' => 'Please choose a branch from the list.',
        ];
    }

    /** One generic message for "already a member" and "already pending" so neither case is revealed. */
    public function after(): array
    {
        return [function ($validator) {
            if (! $this->boolean('special_events') && blank(array_filter((array) $this->input('available_services')))) {
                $validator->errors()->add('availability', 'Please pick at least one time you are free.');
            }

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
