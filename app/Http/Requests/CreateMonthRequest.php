<?php

namespace App\Http\Requests;

/** "Create this month's services" sheet on the week board. Dates only; EventGenerator checks the 3-month limit. */
class CreateMonthRequest extends BoardActionRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $today = today(config('app.timezone'))->toDateString();

        return parent::rules() + [
            'from' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'tell_regulars' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['from.*' => __('roster.month.bad_dates'), 'to.*' => __('roster.month.bad_dates')];
    }
}
