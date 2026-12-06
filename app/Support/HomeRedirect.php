<?php

namespace App\Support;

use App\Filament\Pages\Overview;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

/**
 * The one place that decides where "home" is for a signed-in user.
 * Admins (panel access) land on the /admin home (App\Filament\Pages\Overview; changed 2026-12-03, see
 * brain/Features/admin-panel-restyle.md). /dashboard stays reachable for them and shows the same overview.
 * Everyone else signed in lands on /dashboard (the member home).
 * Guests' home is the public homepage. Used after login, by the `/` redirect, the `guest` middleware,
 * the headers and the email-verification flow (brain/Decisions/auth-dashboard-redirect.md).
 */
final class HomeRedirect
{
    private const KNOWN_ROLES = ['member', 'branch-admin', 'super-admin'];

    public static function url(?User $user): string
    {
        if (! $user) {
            return route('home');
        }

        if (! $user->hasAnyRole(self::KNOWN_ROLES)) {
            Log::warning('User without a known role sent to the member dashboard.', ['user_id' => $user->id]);
        }

        return $user->hasAdminAccess() ? Overview::getUrl() : route('dashboard');
    }

    /**
     * Back to the page that sent them to login, unless that page was the homepage
     * (signed-in users never land on `/`), another site (App\Support\SafeUrl), or, for non-admins, the admin panel;
     * otherwise their home. $suffix is appended to the home URL only.
     */
    public static function intended(User $user, string $suffix = ''): RedirectResponse
    {
        $intended = SafeUrl::sameSite(session()->pull('url.intended'));

        if ($intended !== null && ! self::isHomepage($intended)
            && ($user->hasAdminAccess() || ! self::isAdminPanel($intended))) {
            return redirect()->to($intended);
        }

        return redirect()->to(self::url($user).$suffix);
    }

    /** Non-admins are never sent back to the panel (they would only bounce off it with the "for admins" note). */
    private static function isAdminPanel(string $url): bool
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');

        return $path === 'admin' || str_starts_with($path, 'admin/');
    }

    public static function isHomepage(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH);

        return $path === null || $path === false || trim($path, '/') === '';
    }
}
