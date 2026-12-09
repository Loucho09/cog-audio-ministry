<?php

namespace App\Support;

/**
 * Shows an email without giving it away: "juan@gmail.com" -> "j***@gmail.com".
 * Used on screens and in security emails (brain/Features/recovery-email.md).
 */
final class MaskedEmail
{
    public static function mask(?string $email): string
    {
        $email = trim((string) $email);
        $at = strrpos($email, '@');

        if ($at === false || $at === 0) {
            return $email === '' ? '' : '***';
        }

        return mb_substr($email, 0, 1).'***'.substr($email, $at);
    }
}
