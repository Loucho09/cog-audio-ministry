<?php

namespace App\Support;

use App\Models\Branch;
use Illuminate\Support\Str;

/**
 * Search wording for each church page: the town and the short names people search for.
 * Facts come from config('ministry.church_pages'), keyed by branch slug and taken from the branch addresses;
 * a branch that is not listed still gets a page with its own name only (no invented town).
 */
final class ChurchPages
{
    public static function city(Branch $church): ?string
    {
        return config('ministry.church_pages.'.$church->slug.'.city');
    }

    /** @return list<string> */
    public static function alsoKnownAs(Branch $church): array
    {
        $names = (array) config('ministry.church_pages.'.$church->slug.'.also', []);

        return array_values(array_unique(array_filter($names, fn ($name) => is_string($name) && $name !== $church->name)));
    }

    public static function title(Branch $church): string
    {
        $city = self::city($church);

        // Short enough for Google to show whole; the town is left out when the name already says it.
        $place = ($city && ! str_contains(Str::ascii($church->name), Str::ascii($city))) ? $city : 'Cavite';

        return $church->name.' Audio Ministry in '.$place;
    }

    public static function description(Branch $church): string
    {
        $city = self::city($church);
        $where = $city ? ' in '.$city.', Cavite' : '';

        return 'The COG Audio Ministry serves the sound, stage, and livestream at '.$church->name.$where
            .'. See the address, service times, and how to join the audio team.';
    }
}
