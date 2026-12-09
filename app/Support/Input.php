<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Safe reads of request input that a script may send as an array instead of text. */
final class Input
{
    /** Scalar input as a string; an array (or null) becomes '' so validation answers instead of a 500. */
    public static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /** The login throttle bucket: one per email and IP. Shared by the route limiter and LoginRequest. */
    public static function loginThrottleKey(mixed $email, ?string $ip): string
    {
        return Str::transliterate(Str::lower(self::text($email)).'|'.$ip);
    }

    /**
     * The forgot-password bucket: one per address. Transliterated like the login key, because MySQL's default
     * collation matches "jüan@" to the "juan@" account, so accented variants must share one bucket (run-5 audit).
     */
    public static function resetEmailThrottleKey(mixed $email): string
    {
        return sha1(Str::transliterate(mb_strtolower(trim(self::text($email)))));
    }
}
