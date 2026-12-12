<?php

namespace App\Support;

use App\Models\User;

/**
 * "Invite a friend" links (brain/Features/invite-a-friend.md). The code is the member's id plus a short signature,
 * so nobody can make a link that credits someone else, and no extra column is needed.
 */
final class Referral
{
    public static function codeFor(User $user): string
    {
        return $user->getKey().'-'.self::sign((string) $user->getKey());
    }

    public static function linkFor(User $user): string
    {
        return route('join.create', ['ref' => self::codeFor($user)]);
    }

    /** The inviting member's id, or null for a missing, tampered or unknown code. */
    public static function resolve(mixed $code): ?int
    {
        if (! is_string($code) || ! preg_match('/^(\d{1,10})-([a-f0-9]{8})$/', $code, $m)) {
            return null;
        }

        if (! hash_equals(self::sign($m[1]), $m[2])) {
            return null;
        }

        return User::query()->whereKey((int) $m[1])->exists() ? (int) $m[1] : null;
    }

    private static function sign(string $id): string
    {
        return substr(hash_hmac('sha256', 'referral:'.$id, (string) config('app.key')), 0, 8);
    }
}
