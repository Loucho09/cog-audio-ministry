<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Http\Request;

/**
 * Same host allow-list as Laravel's TrustHosts, except for the /up health route.
 *
 * Laravel Cloud's startup health check calls GET /up on the instance's internal
 * address (port 8080), so its Host header never matches APP_URL. Without this
 * exemption the check gets a 400 and every deploy is restarted before it boots.
 * /up returns a static page, so skipping the host check there is safe.
 */
class TrustHostsExceptHealthCheck extends TrustHosts
{
    public function handle(Request $request, $next)
    {
        if ($request->is('up')) {
            // Clear any list a previous request left behind (long-lived workers keep statics).
            Request::setTrustedHosts([]);

            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
