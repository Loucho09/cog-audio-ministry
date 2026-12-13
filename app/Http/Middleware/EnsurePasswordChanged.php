<?php

namespace App\Http\Middleware;

use App\Services\AccountSecurity;
use App\Support\SignInAs;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Secure your account" gate (brain/Features/recovery-email.md). While AccountSecurity::nextStep()
 * has a step due (temporary password, missing recovery email), every page redirects to the
 * setup page and Livewire/JSON calls get a 403. Runs in the web group and the Filament panel.
 * (Name kept from the earlier temporary-password-only version so existing references stay valid.)
 */
class EnsurePasswordChanged
{
    /** Routes that must keep working while a step is due. */
    private const ALLOWED = [
        'security.setup',
        'security.setup.*',
        'security.recovery.verify',
        'logout',
        'filament.*.auth.logout',
        'sitemap',
        'robots',
    ];

    public function __construct(private readonly AccountSecurity $security) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // A super-admin signed in as a branch admin never sets that admin's password or recovery email (App\Support\SignInAs).
        if (! $user || $request->routeIs(...self::ALLOWED) || SignInAs::active($request) || $this->security->nextStep($user) === null) {
            return $next($request);
        }

        // Livewire/JSON callers cannot follow a page redirect; refuse them outright.
        if ($request->expectsJson() || $request->hasHeader('X-Livewire') || $request->is('livewire*', 'livewire*/*')) {
            abort(403, 'Please finish securing your account first.');
        }

        return redirect()->route('security.setup');
    }
}
