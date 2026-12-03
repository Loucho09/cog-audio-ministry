<?php

namespace App\Http\Middleware;

use App\Services\AccountSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signed-in pages speak the account's language (users.locale). Visitors and every default stay English.
 * Emails use the recipient's language through User::preferredLocale(), not this middleware.
 */
class SetUserLocale
{
    public function __construct(private AccountSettings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            app()->setLocale($this->settings->for($user)['locale']);
        }

        return $next($request);
    }
}
