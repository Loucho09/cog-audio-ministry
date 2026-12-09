<?php

namespace App\Enums;

enum EventKind: string
{
    case Regular = 'regular';
    case Special = 'special';
    case Ministry = 'ministry';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Regular service',
            self::Special => 'Special service',
            self::Ministry => 'Ministry event',
        };
    }

    /** [value => label] for selects and filters. */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $kind) => [$kind->value => $kind->label()])->all();
    }
}
