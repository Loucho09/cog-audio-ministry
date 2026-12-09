<?php

namespace App\Http\Requests\Security;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

/**
 * A new recovery email (setup step 2 and the Security section in /settings). One shared rule set:
 * not the user's own sign-in email, not any account's sign-in email, not another account's
 * recovery email, not the current one. Comparisons ignore letter case.
 * The current password is also required, except right after choosing a new password in setup step 1.
 */
class RecoveryEmailRequest extends FormRequest
{
    /** Session key set by the setup password step; lets the next step skip the password prompt for a few minutes. */
    public const PASSWORD_SET_KEY = 'security.password_just_set';

    private const PASSWORD_SET_MINUTES = 15;

    /** True when the user chose a new password a moment ago in this session (setup step 1). */
    public static function passwordJustSet(Request $request): bool
    {
        $at = $request->session()->get(self::PASSWORD_SET_KEY);

        return is_int($at) && $at >= now()->subMinutes(self::PASSWORD_SET_MINUTES)->timestamp;
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['recovery_email' => trim((string) $this->input('recovery_email'))]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = [
            'recovery_email' => ['required', 'string', 'email', 'max:255', $this->notTakenRule()],
        ];

        if ($this->routeIs('settings.recovery-email.update') || ! self::passwordJustSet($this)) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'recovery_email.required' => __('security.validation.required'),
            'recovery_email.email' => __('security.validation.email'),
            'recovery_email.max' => __('security.validation.max'),
            'current_password.required' => __('auth.messages.current_required_own'),
            'current_password.current_password' => __('auth.messages.current_wrong_own'),
        ];
    }

    private function notTakenRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $user = $this->user();
            $email = mb_strtolower((string) $value);

            if ($email === mb_strtolower($user->email)) {
                $fail(__('security.validation.same_as_main'));

                return;
            }

            if ($user->recovery_email !== null && $email === mb_strtolower($user->recovery_email)) {
                $fail(__('security.validation.same_as_current'));

                return;
            }

            $taken = User::query()->whereKeyNot($user->id)
                ->where(fn ($q) => $q->whereRaw('LOWER(email) = ?', [$email])
                    ->orWhereRaw('LOWER(recovery_email) = ?', [$email]))
                ->exists();

            if ($taken) {
                $fail(__('security.validation.taken'));
            }
        };
    }
}
