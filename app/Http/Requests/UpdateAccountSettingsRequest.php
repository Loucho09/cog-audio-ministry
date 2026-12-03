<?php

namespace App\Http\Requests;

use App\Services\AccountSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The signed-in user's own settings. Every field is optional so one section (or the navbar theme toggle)
 * can be saved alone. Only these keys reach AccountSettings; role, branch and user ids are never read.
 */
class UpdateAccountSettingsRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'locale' => ['sometimes', 'string', Rule::in(AccountSettings::LOCALES)],
            'theme' => ['sometimes', 'string', Rule::in(AccountSettings::THEMES)],
            'emails' => ['sometimes', 'array:'.implode(',', AccountSettings::EMAIL_TYPES)],
            'emails.*' => ['boolean'],
        ];
    }

    /** @return array{locale?: string, theme?: string, emails?: array<string, bool>} */
    public function settings(): array
    {
        $data = $this->safe()->only(['locale', 'theme', 'emails']);

        if (isset($data['emails'])) {
            $data['emails'] = array_map(fn ($on) => filter_var($on, FILTER_VALIDATE_BOOLEAN), $data['emails']);
        }

        return $data;
    }
}
