<?php

namespace App\Support;

/**
 * Philippine mobile numbers. Accepts 09XXXXXXXXX, 639XXXXXXXXX or +639XXXXXXXXX
 * (spaces and dashes allowed), stores +639XXXXXXXXX, shows "0917 123 4567".
 */
final class PhilippinePhone
{
    /** The stored form, or null when the input is not a Philippine mobile number. */
    public static function normalize(?string $input): ?string
    {
        $compact = preg_replace('/[\s\-]+/', '', trim((string) $input));

        if (! is_string($compact) || ! preg_match('/^(?:\+?63|0)(9\d{9})$/', $compact, $m)) {
            return null;
        }

        return '+63'.$m[1];
    }

    /** "+639171234567" becomes "0917 123 4567". Anything else is returned as is. */
    public static function format(?string $stored): string
    {
        if ($stored === null || ! preg_match('/^\+63(9\d{2})(\d{3})(\d{4})$/', $stored, $m)) {
            return (string) $stored;
        }

        return "0{$m[1]} {$m[2]} {$m[3]}";
    }
}
