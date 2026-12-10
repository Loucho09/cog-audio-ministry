<?php

namespace App\Support;

/** The one or two letters shown in a person's ring: first and last word of the name ("Ana de la Cruz" = AC). */
class Initials
{
    public static function of(?string $name): string
    {
        // A note in brackets is not part of the name: "Ana Cruz (Guest)" = AC.
        $plain = preg_replace('/\([^)]*\)/u', ' ', (string) $name);
        $words = preg_split('/\s+/u', trim((string) $plain), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        // Letters and digits only, so a nickname in quotes or brackets does not put a quote in the ring.
        $letters = array_values(array_filter(array_map(
            fn (string $word) => preg_match('/[\p{L}\p{N}]/u', $word, $match) ? $match[0] : '',
            $words,
        ), fn (string $letter) => $letter !== ''));

        return mb_strtoupper(($letters[0] ?? '').(count($letters) > 1 ? end($letters) : ''));
    }
}
