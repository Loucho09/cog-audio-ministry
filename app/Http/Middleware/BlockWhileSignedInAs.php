<?php

namespace App\Http\Middleware;

use App\Support\SignInAs;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** While a super-admin is signed in as a branch admin, that admin's own password, email and recovery settings stay theirs. */
class BlockWhileSignedInAs
{
    private const BLOCKED = [
        'password.change.store',
        'password.update',
        'profile.update',
        'profile.photo.*',
        'profile.devices.*',
        'profile.destroy',
        'settings.recovery-email.*',
        'security.setup.*',
        'verification.send',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs(...self::BLOCKED) && SignInAs::active($request)) {
            abort(403, __('sign_in_as.blocked'));
        }

        return $next($request);
    }
}
