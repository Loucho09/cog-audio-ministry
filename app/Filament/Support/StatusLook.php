<?php

namespace App\Filament\Support;

use Closure;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;

/**
 * The look of a status word in the admin panel (pick 13.3: outline pill, icon and word). Every list, summary and detail page asks this
 * enum, so the same kind of status looks the same on every page and never depends on color alone.
 */
enum StatusLook
{
    case Good; // done, active, ready
    case Waiting; // on its way, nothing to do for the admin now
    case NeedsYou; // an admin should act
    case Late; // past its date
    case Problem; // no, broken, rejected
    case Off; // turned off, over, cancelled

    public function color(): string
    {
        return match ($this) {
            self::Good => 'primary',
            self::NeedsYou => 'warning',
            self::Late, self::Problem => 'danger',
            self::Waiting, self::Off => 'gray',
        };
    }

    public function icon(): Heroicon
    {
        return match ($this) {
            self::Good => Heroicon::OutlinedCheck,
            self::Waiting => Heroicon::OutlinedClock,
            self::NeedsYou, self::Late => Heroicon::OutlinedExclamationCircle,
            self::Problem, self::Off => Heroicon::OutlinedXMark,
        };
    }

    /**
     * Turns a text column or entry into a status pill.
     *
     * @template T of TextColumn|TextEntry
     *
     * @param  T  $component
     * @param  Closure  $look  gets ($state, $record), returns a StatusLook
     * @return T
     */
    public static function pill(TextColumn|TextEntry $component, Closure $look): TextColumn|TextEntry
    {
        return $component
            ->badge()
            ->color(fn ($state, $record) => $look($state, $record)->color())
            ->icon(fn ($state, $record) => $look($state, $record)->icon());
    }
}
