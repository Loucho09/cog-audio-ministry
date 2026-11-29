<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Strips the template indentation and blank lines from a public HTML page (about a third of the homepage bytes).
 * Line breaks stay, so the browser renders the same; <pre>, <textarea>, <script> and <style> are left untouched.
 * Applied per route (the homepage), not globally, so the admin panel and emails are never touched.
 */
class MinifyHtml
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $isHtml = str_contains((string) $response->headers->get('Content-Type'), 'text/html');
        $content = $response->getContent();

        if (! $isHtml || ! $response->isSuccessful() || ! is_string($content) || $content === '') {
            return $response;
        }

        $parts = preg_split('~(<(pre|textarea|script|style)\b[^>]*>.*?</\2>)~is', $content, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return $response;
        }

        $out = '';
        // preg_split with one capture group per pattern group: [text, block, tag, text, block, tag, ...]
        foreach ($parts as $i => $part) {
            $position = $i % 3;
            if ($position === 2) {
                continue; // the tag-name capture, already inside the block capture
            }
            $out .= $position === 1 ? $part : preg_replace(['~^[ \t]+~m', '~\n{2,}~'], ['', "\n"], $part);
        }

        $response->setContent($out);

        return $response;
    }
}
