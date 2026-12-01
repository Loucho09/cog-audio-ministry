<?php

namespace App\Http\Middleware;

use App\Support\HomeRedirect;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signed-in users without panel access are sent to their dashboard with a friendly note
 * instead of Filament's raw 403. Guests fall through to Filament's own login redirect.
 */
class RedirectNonAdminsFromPanel
{
    public const MESSAGE = 'That area is for admins.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $panel = Filament::getCurrentPanel();

        if ($user && $panel && ! $user->canAccessPanel($panel)) {
            if ($request->expectsJson() || $request->hasHeader('X-Livewire')) {
                abort(403);
            }

            return redirect()->to(HomeRedirect::url($user))->with('status', self::MESSAGE);
        }

        return $next($request);
    }
}
