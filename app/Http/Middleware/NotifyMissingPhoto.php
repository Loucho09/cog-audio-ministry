<?php

namespace App\Http\Middleware;

use App\Support\PhotoReminder;
use App\Support\SignInAs;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signed-in people without a profile photo get the one "add your photo" notice in Alerts on their next page visit, not only
 * at their next sign-in (most stay signed in). Checked once per session, on page loads only, and never while a super admin
 * is signed in as someone else.
 */
class NotifyMissingPhoto
{
    public const CHECKED = 'photo_notice_checked';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && config('ministry.photo_notice_on_visit') && $request->isMethod('GET') && ! $request->expectsJson() && $request->hasSession()
            && ! $request->session()->get(self::CHECKED) && ! SignInAs::active($request)) {
            $request->session()->put(self::CHECKED, true);
            PhotoReminder::notifyOnce($user);
        }

        return $next($request);
    }
}
