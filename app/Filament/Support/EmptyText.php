<?php

namespace App\Filament\Support;

use Closure;

/** Words of an empty list. While someone searches, "No members yet" would be wrong, so every list says that nothing matches instead. */
class EmptyText
{
    public static function heading(string|Closure $text): Closure
    {
        return self::unlessSearching($text, 'terms.lists.no_match');
    }

    public static function body(string|Closure $text): Closure
    {
        return self::unlessSearching($text, 'terms.lists.no_match_body');
    }

    private static function unlessSearching(string|Closure $text, string $searching): Closure
    {
        return fn ($livewire): string => filled(trim((string) $livewire->getTableSearch()))
            ? __($searching)
            : ($text instanceof Closure ? $text($livewire) : $text);
    }
}
