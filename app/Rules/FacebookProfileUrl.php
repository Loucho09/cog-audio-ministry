<?php

namespace App\Rules;

use App\Support\FacebookUrl;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A Facebook profile or page link (see App\Support\FacebookUrl). */
class FacebookProfileUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (FacebookUrl::normalize($value) === null) {
            $fail(__('join.messages.facebook_url'));
        }
    }
}
