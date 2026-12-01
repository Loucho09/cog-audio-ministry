<?php

namespace App\Http\Middleware;

use App\Support\HomeRedirect;
use App\Support\SitePreview;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * On `/` only: signed-in users are sent to their home (302); guests and admins in preview see the page.
 * `no-store` keeps the browser from showing a cached homepage on Back after login.
 */
class RedirectAuthenticatedFromHome
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $response = $user && ! SitePreview::active($request)
            ? redirect()->to(HomeRedirect::url($user))
            : $next($request);

        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
