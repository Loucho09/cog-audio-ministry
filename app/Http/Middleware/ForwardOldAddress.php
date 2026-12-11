<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Emails sent before the domain move link to the old address, which TrustHosts answers with a 400.
 * Forward that one address to the same page on APP_URL. Runs before TrustHosts; every other unknown host still gets its 400.
 * The target host always comes from config, never from the request, so this cannot send anyone to another site.
 */
class ForwardOldAddress
{
    public function handle(Request $request, Closure $next): Response
    {
        $old = strtolower((string) config('ministry.old_host'));
        $site = rtrim((string) config('app.url'), '/');
        $siteHost = strtolower((string) parse_url($site, PHP_URL_HOST));
        // The raw header: getHost() throws once a trusted host list is set.
        $host = strtolower((string) preg_replace('/:\d+$/', '', (string) $request->headers->get('HOST')));

        if ($old === '' || $host !== $old || $siteHost === '' || $old === $siteHost || ! $request->isMethodSafe()) {
            return $next($request);
        }

        // Exactly one leading slash, so the path can never change the host.
        return new RedirectResponse($site.'/'.ltrim($request->getRequestUri(), '/\\'));
    }
}
