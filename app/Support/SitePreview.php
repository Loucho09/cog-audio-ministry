<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Admin "View site as visitor" mode: a session flag that lasts 30 minutes.
 * While it is active an admin may open `/`, public pages render exactly as a guest sees them,
 * forms save and send nothing, and responses carry `X-Robots-Tag: noindex`.
 * Only users with admin access can hold it; for anyone else it is ignored.
 */
final class SitePreview
{
    public const SESSION_KEY = 'site_preview';

    public const MINUTES = 30;

    public const NOTHING_SENT = 'Preview mode: nothing was sent.';

    public static function start(Request $request): void
    {
        $request->session()->put(self::SESSION_KEY, now()->addMinutes(self::MINUTES)->getTimestamp());
    }

    public static function stop(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    public static function active(?Request $request = null): bool
    {
        $request ??= request();

        if (! $request->hasSession()) {
            return false;
        }

        // Session first: no role lookup for the (common) case of no flag.
        $until = $request->session()->get(self::SESSION_KEY);

        if (! is_int($until)) {
            return false;
        }

        if ($until <= now()->getTimestamp()) {
            self::stop($request);

            return false;
        }

        return (bool) $request->user()?->hasAdminAccess();
    }

    /** Public pages show the guest version to guests and to admins in preview. */
    public static function viewsAsGuest(?Request $request = null): bool
    {
        $request ??= request();

        return $request->user() === null || self::active($request);
    }
}
