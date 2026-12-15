<?php

namespace App\Http\Middleware;

use App\Services\SignedInDevices;
use App\Support\SignInAs;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Keeps "Where you're signed in" up to date and signs this device out when it was signed out from another one.
 * Never while a super admin is signed in as someone else. If the check itself fails, the visit goes on as before.
 */
class TrackSignedInDevice
{
    public function __construct(private readonly SignedInDevices $devices) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! SignedInDevices::enabled() || ! $request->hasSession() || SignInAs::active($request)) {
            return $next($request);
        }

        try {
            $allowed = $this->devices->check($request, $user);
        } catch (Throwable $e) {
            report($e);
            $allowed = true;
        }

        if ($allowed) {
            return $next($request);
        }

        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Cookie::queue(Cookie::forget(SignedInDevices::COOKIE));

        if ($request->expectsJson()) {
            abort(401);
        }

        return redirect()->route('login')->with('status', __('terms.devices.signed_out_here'));
    }
}
