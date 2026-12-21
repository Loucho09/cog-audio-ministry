<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Android app opens the site with ?cog_app_version=N (x-app-version-check). When the first page redirects
 * (/login for a signed-in member goes to their home page), the number is carried to the next page on this site,
 * so the update check knows the real version. Other sites never get it.
 */
class KeepAppVersionOnRedirect
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $version = $request->query('cog_app_version');

        if (! $response instanceof RedirectResponse || ! is_string($version) || ! preg_match('/^\d{1,10}$/', $version)) {
            return $response;
        }

        $target = $response->getTargetUrl();
        $host = parse_url($target, PHP_URL_HOST);
        if (($host !== null && strcasecmp($host, $request->getHost()) !== 0) || str_contains($target, 'cog_app_version=')) {
            return $response;
        }

        [$base, $hash] = array_pad(explode('#', $target, 2), 2, null);
        $response->setTargetUrl($base.(str_contains($base, '?') ? '&' : '?').'cog_app_version='.$version.($hash !== null ? '#'.$hash : ''));

        return $response;
    }
}
