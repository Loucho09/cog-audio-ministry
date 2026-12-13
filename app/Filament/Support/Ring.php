<?php

namespace App\Filament\Support;

use App\Support\Initials;
use Filament\Support\Enums\IconSize;
use Filament\Support\Icons\Heroicon;

use function Filament\Support\generate_icon_html;

/** The blue ring in lists and photo cards (pick 14.4): a person's initials or an icon. Decorative, the name stands beside it. */
class Ring
{
    public static function person(?string $name): string
    {
        return self::html(e(Initials::of($name)), 'cog-ring cog-ring-text');
    }

    /** A member's profile photo in the same ring; their initials when there is no photo. */
    public static function photo(?string $url, ?string $name): string
    {
        if (blank($url)) {
            return self::person($name);
        }

        return self::html('<img src="'.e($url).'" alt="" loading="lazy" decoding="async">', 'cog-ring cog-ring-photo');
    }

    public static function icon(Heroicon $icon): string
    {
        return self::html((string) generate_icon_html($icon, size: IconSize::Medium)?->toHtml(), 'cog-ring');
    }

    private static function html(string $inside, string $class): string
    {
        return '<span class="'.$class.'" aria-hidden="true">'.$inside.'</span>';
    }
}
