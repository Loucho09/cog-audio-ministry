<?php

namespace App\Http\Middleware;

use App\Support\SitePreview;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pages served to an admin in "View site" preview are never indexed. */
class MarkSitePreview
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (SitePreview::active($request)) {
            $response->headers->set('X-Robots-Tag', 'noindex');
        }

        return $response;
    }
}
