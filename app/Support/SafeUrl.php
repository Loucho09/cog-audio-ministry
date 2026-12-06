<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The one same-site URL rule: a relative path (not protocol-relative, no backslash trick) or a URL under APP_URL.
 * Used for redirect targets that come from stored data or the session (notification links, "back to where you were").
 */
final class SafeUrl
{
    public static function sameSite(mixed $url): ?string
    {
        if (! is_string($url) || $url === '' || preg_match('/[\x00-\x20\x7f]/', $url)) {
            return null;
        }

        if (preg_match('#^/(?![/\\\\])#', $url)) {
            return $url;
        }

        $base = rtrim((string) config('app.url'), '/');

        if ($base !== '' && (Str::startsWith($url, $base.'/') || $url === $base)) {
            return $url;
        }

        return null;
    }
}
