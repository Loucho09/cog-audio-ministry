<?php

namespace App\Support;

/**
 * Turns what people paste for "your Facebook profile" into one clean link, or null when it is not a Facebook
 * profile or page link. Accepts links with or without https://, from the app or the phone site (m., web., mbasic.)
 * and fb.com. Tracking parameters are dropped; only profile.php?id= keeps its id.
 */
final class FacebookUrl
{
    private const HOSTS = ['facebook.com', 'fb.com'];

    private const SUBDOMAINS = ['', 'www.', 'm.', 'web.', 'mbasic.', 'touch.'];

    /** Paths that are Facebook screens, not someone's profile. */
    private const NOT_PROFILES = ['login', 'login.php', 'home.php', 'help', 'policies', 'privacy', 'settings', 'watch', 'marketplace', 'groups', 'events', 'search', 'notifications', 'messages', 'reg', 'recover'];

    public static function normalize(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '' || strlen($value) > 255 || preg_match('/\s/u', $value)) {
            return null;
        }

        if (! preg_match('~^https?://~i', $value)) {
            $value = 'https://'.$value;
        }

        $parts = parse_url($value);

        if ($parts === false || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        $host = strtolower($parts['host']);

        if (! self::allowedHost($host)) {
            return null;
        }

        $path = '/'.trim((string) ($parts['path'] ?? ''), '/');

        if ($path === '/' || ! preg_match('~^/[A-Za-z0-9._\-/%]+$~', $path)) {
            return null;
        }

        $first = strtolower(explode('/', ltrim($path, '/'))[0]);

        if (in_array($first, self::NOT_PROFILES, true)) {
            return null;
        }

        if ($first === 'profile.php') {
            parse_str((string) ($parts['query'] ?? ''), $query);
            $id = $query['id'] ?? null;

            return is_string($id) && preg_match('/^\d{1,25}$/', $id) ? 'https://www.facebook.com/profile.php?id='.$id : null;
        }

        return 'https://www.facebook.com'.$path;
    }

    private static function allowedHost(string $host): bool
    {
        foreach (self::HOSTS as $base) {
            foreach (self::SUBDOMAINS as $sub) {
                if ($host === $sub.$base) {
                    return true;
                }
            }
        }

        return false;
    }
}
