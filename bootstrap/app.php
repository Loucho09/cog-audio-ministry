<?php

use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\MarkSitePreview;
use App\Http\Middleware\RedirectNonAdminsFromPanel;
use App\Http\Middleware\SecurityHeaders;
use App\Support\HomeRedirect;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind a load balancer/proxy: TRUSTED_PROXIES=* or a comma list of IPs (empty = trust none).
        $trusted = env('TRUSTED_PROXIES');
        if (filled($trusted)) {
            $middleware->trustProxies(at: $trusted === '*' ? '*' : array_map('trim', explode(',', $trusted)));
        }

        $middleware->web(append: [
            SecurityHeaders::class,
            AuthenticateSession::class,
            EnsurePasswordChanged::class,
            MarkSitePreview::class,
        ]);

        // Laravel sorts auth middleware first; the panel's member redirect must run before Filament's
        // Authenticate (which would answer a member with a raw 403).
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: RedirectNonAdminsFromPanel::class,
        );

        // Signed-in users who open /login (or any `guest` page) go to their own home, never `/`.
        $middleware->redirectUsersTo(fn (Request $request) => HomeRedirect::url($request->user()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
