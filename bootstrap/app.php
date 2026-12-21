<?php

use App\Http\Controllers\SharedSongController;
use App\Http\Middleware\BlockWhileSignedInAs;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\ForwardOldAddress;
use App\Http\Middleware\KeepAppVersionOnRedirect;
use App\Http\Middleware\MarkSitePreview;
use App\Http\Middleware\NotifyMissingPhoto;
use App\Http\Middleware\RedirectNonAdminsFromPanel;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetUserLocale;
use App\Http\Middleware\TrackSignedInDevice;
use App\Http\Middleware\TrustHostsExceptHealthCheck;
use App\Support\HomeRedirect;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // For the Android app and for Android itself: no session, cookies or CSRF.
        then: fn () => Route::middleware(SecurityHeaders::class)->group(__DIR__.'/../routes/app.php'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only the APP_URL host (and its www./apex twin) is accepted (Host header attacks, poisoned
        // absolute URLs in mails). Laravel skips this check in the local environment and while running tests.
        $middleware->trustHosts(
            at: fn () => ($host = parse_url((string) config('app.url'), PHP_URL_HOST))
                ? ['^(www\.)?'.preg_quote(preg_replace('/^www\./i', '', $host)).'$']
                : [],
            subdomains: false,
        );

        // Laravel Cloud's health check hits /up on the internal address, so /up skips the host check.
        $middleware->replace(TrustHosts::class, TrustHostsExceptHealthCheck::class);

        // Links in emails from before the domain move: forwarded before the host check would refuse them.
        $middleware->prepend(ForwardOldAddress::class);

        // Before the rest of the web group, so it also sees their redirects.
        $middleware->web(prepend: [KeepAppVersionOnRedirect::class]);

        $middleware->web(append: [
            SecurityHeaders::class,
            AuthenticateSession::class,
            SetUserLocale::class,
            EnsurePasswordChanged::class,
            MarkSitePreview::class,
            BlockWhileSignedInAs::class,
            NotifyMissingPhoto::class,
            TrackSignedInDevice::class,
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
            fn (Request $request) => $request->is('app/*', 'api/*') || $request->expectsJson(),
        );

        // A shared song bigger than the server takes fails before any route: the share fallback still sends the member to the mixer.
        $exceptions->render(fn (PostTooLargeException $e, Request $request) => $request->is('training/simulator/share') ? SharedSongController::backToMixer() : null);
    })->create();
