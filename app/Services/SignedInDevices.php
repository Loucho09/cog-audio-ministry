<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserDevice;
use App\Support\DeviceLabel;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * "Where you're signed in" (Profile). Each browser gets a random key in a long-lived cookie and one row per account
 * (user_devices). Signing a device out marks its row; that device is signed out on its next request (TrackSignedInDevice).
 * Only the browser and system names, the country and the last visit are kept: no address and no full user agent.
 */
class SignedInDevices
{
    public const COOKIE = 'cog_device';

    /** Session keys: when this session signed in, and when this device was last checked. */
    public const LOGIN_AT = 'device_login_at';

    public const CHECKED_AT = 'device_checked_at';

    public const CHECKED_KEY = 'device_checked_key';

    /** A device is looked up at most once a minute per session; its "last active" is saved at most every 5 minutes. */
    public const CHECK_SECONDS = 60;

    public const TOUCH_MINUTES = 5;

    /** Same as Laravel's "remember me" cookie: 400 days. */
    public const COOKIE_MINUTES = 576000;

    public static function enabled(): bool
    {
        return (bool) config('ministry.device_list');
    }

    /** Called on every sign-in (Login event): a fresh sign-in is never caught by an earlier "sign out all other devices". */
    public static function markLogin(Request $request): void
    {
        if ($request->hasSession()) {
            $request->session()->put(self::LOGIN_AT, now()->getTimestamp());
            $request->session()->forget([self::CHECKED_AT, self::CHECKED_KEY]);
        }
    }

    /** Log out: this browser leaves the list. Never stops the log out. */
    public static function forgetCurrent(Request $request, mixed $user): void
    {
        $key = self::currentKey($request);

        if ($key === null || ! $user instanceof User) {
            return;
        }

        rescue(fn () => UserDevice::query()->where('user_id', $user->getKey())->where('key', $key)->delete());
    }

    public static function currentKey(Request $request): ?string
    {
        $key = $request->cookie(self::COOKIE);

        return is_string($key) && preg_match('/^[A-Za-z0-9]{40}$/', $key) ? $key : null;
    }

    /** False when this device was signed out from another device and must sign in again. */
    public function check(Request $request, User $user): bool
    {
        $session = $request->session();
        $key = self::currentKey($request);

        $checkedAt = (int) $session->get(self::CHECKED_AT, 0);
        if ($key !== null && $session->get(self::CHECKED_KEY) === $key && now()->getTimestamp() - $checkedAt < self::CHECK_SECONDS) {
            return true;
        }

        $device = $key === null ? null : UserDevice::query()->where('user_id', $user->getKey())->where('key', $key)->first();

        if ($device?->revoked_at !== null) {
            $device->delete();

            return false;
        }

        $country = self::country($request);
        $agent = (string) $request->userAgent();
        $agentHash = sha1($agent);

        if ($device === null) {
            $cutoff = $user->devices_signed_out_at;
            $loginAt = (int) $session->get(self::LOGIN_AT, 0);
            if ($cutoff !== null && $loginAt < $cutoff->getTimestamp()) {
                return false;
            }

            $key ??= Str::random(40);
            $label = DeviceLabel::parse($agent);
            $user->devices()->create([
                'key' => $key,
                'browser' => $label['browser'],
                'platform' => $label['platform'],
                'kind' => $label['kind'],
                'agent_hash' => $agentHash,
                'country' => $country,
                'last_active_at' => now(),
            ]);
            Cookie::queue(Cookie::make(self::COOKIE, $key, self::COOKIE_MINUTES, httpOnly: true, sameSite: 'lax'));
        } elseif ($device->last_active_at === null || $device->last_active_at->lt(now()->subMinutes(self::TOUCH_MINUTES))
            || $device->agent_hash !== $agentHash || ($country !== null && $device->country !== $country)) {
            $changes = ['last_active_at' => now(), 'country' => $country ?? $device->country];
            if ($device->agent_hash !== $agentHash) {
                $changes += DeviceLabel::parse($agent) + ['agent_hash' => $agentHash];
            }
            $device->forceFill($changes)->save();
        }

        $session->put([self::CHECKED_AT => now()->getTimestamp(), self::CHECKED_KEY => $key]);

        return true;
    }

    /** @return Collection<int, UserDevice> signed-in devices, this one first, then the most recently used. */
    public function listFor(User $user, ?string $currentKey): Collection
    {
        return UserDevice::query()
            ->where('user_id', $user->getKey())
            ->whereNull('revoked_at')
            ->orderByDesc('last_active_at')
            ->limit(50)
            ->get()
            ->sortByDesc(fn (UserDevice $device) => $device->key === $currentKey)
            ->values();
    }

    public function signOut(UserDevice $device): void
    {
        $device->forceFill(['revoked_at' => now()])->save();
    }

    /**
     * Signs out every other device: the listed ones, ones not seen since this list started (the cutoff time) and
     * "remember me" on other browsers (a new remember token; this browser gets a new cookie). The password stays the same.
     */
    public function signOutOthers(Request $request, User $user): void
    {
        $key = self::currentKey($request);

        UserDevice::query()
            ->where('user_id', $user->getKey())
            ->whereNull('revoked_at')
            ->when($key !== null, fn ($q) => $q->where('key', '!=', $key))
            ->update(['revoked_at' => now()]);

        $user->forceFill([
            'devices_signed_out_at' => now(),
            'remember_token' => Str::random(60),
        ])->save();

        $guard = Auth::guard('web');
        if (method_exists($guard, 'getRecallerName') && $request->cookies->has($guard->getRecallerName())) {
            Cookie::queue(Cookie::make(
                $guard->getRecallerName(),
                $user->getAuthIdentifier().'|'.$user->getRememberToken().'|'.$guard->hashPasswordForCookie($user->getAuthPassword()),
                self::COOKIE_MINUTES,
            ));
        }
    }

    /** Country from the hosting edge (Cloudflare's CF-IPCountry), when it sends one. */
    private static function country(Request $request): ?string
    {
        $country = strtoupper((string) $request->header('CF-IPCountry'));

        return preg_match('/^[A-Z]{2}$/', $country) && ! in_array($country, ['XX', 'T1'], true) ? $country : null;
    }
}
