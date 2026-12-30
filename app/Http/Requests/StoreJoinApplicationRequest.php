<?php

namespace App\Http\Requests;

use App\Enums\HeardFrom;
use App\Enums\JoinExperience;
use App\Enums\JoinRole;
use App\Models\JoinApplication;
use App\Models\User;
use App\Rules\FacebookProfileUrl;
use App\Support\FacebookUrl;
use App\Support\Input;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreJoinApplicationRequest extends FormRequest
{
    /** Neutral text for "already a member" and "already applied" (lang/en/join.php). */
    public static function duplicateMessage(): string
    {
        return __('join.duplicate');
    }

    public static function successMessage(): string
    {
        return __('join.success');
    }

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
                        'message' => self::successMessage(),
                        'first_name' => Str::before(trim(Input::text($this->input('full_name'))), ' '),
                        'contact_number' => self::displayNumber(self::normalizeNumber($this->input('contact_number'))),
                    ], 201)
                    : redirect()->route('join.thanks')
            );
        }

        $this->merge([
            'email' => mb_strtolower(trim(Input::text($this->input('email')))),
            'full_name' => trim((string) preg_replace('/\s+/u', ' ', Input::text($this->input('full_name')))),
            'contact_number' => self::normalizeNumber($this->input('contact_number')),
            'special_events' => $this->boolean('special_events'),
            // Stored as one clean link; anything that is not a Facebook profile stays as typed and fails the rule.
            'facebook_url' => FacebookUrl::normalize($this->input('facebook_url')) ?? Input::text($this->input('facebook_url')),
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
            'facebook_url' => ['required', 'string', 'max:255', new FacebookProfileUrl],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')],
            'roles' => ['required', 'array', 'min:1', 'max:5'],
            'roles.*' => ['required', 'distinct', Rule::enum(JoinRole::class)],
            'special_events' => ['boolean'],
            'experience' => ['required', Rule::enum(JoinExperience::class)],
            'available_services' => ['nullable', 'array', 'max:50'],
            'available_services.*' => ['integer', 'distinct', Rule::exists('services', 'id')->where('is_active', true)->where('branch_id', $this->integer('branch_id'))],
            // Try-a-Sunday: one active service of the chosen church to visit first (optional).
            'visit_service_id' => ['nullable', 'integer', Rule::exists('services', 'id')->where('is_active', true)->where('branch_id', $this->integer('branch_id'))],
            'message' => ['nullable', 'string', 'max:500'],
            'heard_from' => ['nullable', Rule::enum(HeardFrom::class)],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string'],
            // Invite link code; an unknown or tampered one is ignored, never an error.
            'ref' => ['nullable', 'string', 'max:32'],
            'inviter_id' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        $m = fn (string $key, array $replace = []): string => __('join.messages.'.$key, $replace);

        return [
            'full_name.required' => $m('full_name'),
            'full_name.regex' => $m('full_name'),
            'full_name.max' => $m('full_name_max', ['max' => 80]),
            'contact_number.required' => $m('contact_number'),
            'contact_number.regex' => $m('contact_number'),
            'email.required' => $m('email_required'),
            'email.email' => $m('email_invalid'),
            'email.max' => $m('email_max'),
            'age.integer' => $m('age'),
            'age.min' => $m('age'),
            'age.max' => $m('age'),
            'facebook_url.required' => $m('facebook_required'),
            'facebook_url.max' => $m('facebook_url'),
            'consent.accepted' => $m('consent'),
            'roles.required' => $m('roles'),
            'roles.min' => $m('roles'),
            'experience.required' => $m('experience'),
            'branch_id.required' => $m('branch_required'),
            'branch_id.exists' => $m('branch_exists'),
            'message.max' => $m('note_max', ['max' => 500]),
            'visit_service_id.integer' => $m('visit_service'),
            'visit_service_id.exists' => $m('visit_service'),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return __('join.attributes');
    }

    /**
     * No "email taken" error here: the form must answer the same for known and unknown emails,
     * so it cannot reveal who has an account. The controller quietly skips a taken email instead.
     */
    public function after(): array
    {
        return [function ($validator) {
            if (! $this->boolean('special_events') && blank(array_filter((array) $this->input('available_services')))) {
                $validator->errors()->add('availability', __('join.messages.availability'));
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
