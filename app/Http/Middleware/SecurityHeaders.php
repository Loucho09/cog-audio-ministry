<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Camera is for the equipment QR scanner; the hero console only plays audio out.
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');

        // Signed-in pages are personal: without this the browser Back button can show a dashboard after logout
        // on a shared phone. Visitors keep the normal cache rules.
        // Downloads (files, CSV streams) keep their own cache headers, and an existing no-store is left as is.
        if ($request->user() !== null
            && ! $response instanceof BinaryFileResponse
            && ! $response instanceof StreamedResponse
            && ! str_contains((string) $response->headers->get('Cache-Control'), 'no-store')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
