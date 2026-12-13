<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * "Stay signed in on my other devices" after a password change.
 *
 * Laravel signs a device out when its saved password fingerprint no longer matches (AuthenticateSession).
 * When the user chooses to stay signed in, the old fingerprint is kept here and still accepted.
 * Any later password change clears the list (User::booted), so a normal change signs everything else out again.
 * Kept in the cache, not a column: if the cache is ever cleared, other devices simply sign in again (the safe way).
 */
class KeptSessions
{
    /** At most this many older fingerprints are kept. */
    public const MAX = 5;

    /** @return list<string> */
    public static function for(User $user): array
    {
        try {
            $hashes = Cache::get(self::key($user), []);
        } catch (Throwable $e) {
            report($e);

            return [];
        }

        return array_values(array_filter((array) $hashes, 'is_string'));
    }

    /** @param list<string> $hashes */
    public static function put(User $user, array $hashes): void
    {
        $hashes = array_slice(array_values(array_unique(array_filter($hashes, 'is_string'))), -self::MAX);

        try {
            Cache::forever(self::key($user), $hashes);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function forget(User $user): void
    {
        try {
            Cache::forget(self::key($user));
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function accepts(?User $user, mixed $storedValue): bool
    {
        if (! $user || ! is_string($storedValue) || $storedValue === '') {
            return false;
        }

        foreach (self::for($user) as $hash) {
            if (hash_equals($hash, $storedValue)) {
                return true;
            }
        }

        return false;
    }

    private static function key(User $user): string
    {
        return 'kept-session-hashes:'.$user->getKey();
    }
}
