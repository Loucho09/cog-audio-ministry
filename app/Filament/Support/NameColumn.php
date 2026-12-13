<?php

namespace App\Filament\Support;

use Closure;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\HtmlString;

/**
 * The first column of every admin list: blue ring, name, muted second line (pick 11.1; look: resources/css/filament/admin-lists.css).
 * Still a TextColumn, so search, sort and formatting work as usual.
 *
 *   NameColumn::make('name')->person()                       ring with the initials of the name
 *   ->person()->photo(fn (User $record) => ProfilePhoto::url($record))  their photo in the ring, initials when there is none
 *   NameColumn::make('name')->ringIcon(Heroicon::OutlinedX)  ring with an icon
 *   ->details(fn (User $record) => [$record->email, ['lg', $record->branch?->name]])
 *
 * details() is the second line. A string is always shown. ['lg', $text] is shown only below that size: use it when the column with the
 * same information has ->visibleFrom('lg'), so nothing is lost on small screens. ['lg', $text, 'md'] is not shown below md either.
 * A part with a lower limit needs a part that is always shown before it. Every text is escaped.
 */
class NameColumn extends TextColumn
{
    private const SIZES = ['sm' => 1, 'md' => 2, 'lg' => 3, 'xl' => 4];

    protected ?Heroicon $ringIcon = null;

    protected ?Closure $person = null;

    protected ?Closure $photo = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->weight(FontWeight::SemiBold)->wrap();
    }

    /** @param  Closure|null  $name  the person in the ring; the column's own text when left out */
    public function person(?Closure $name = null): static
    {
        $this->person = $name ?? fn (mixed $state) => $state;

        return $this;
    }

    /** @param  Closure  $url  the person's photo address, or null to keep the initials */
    public function photo(Closure $url): static
    {
        $this->photo = $url;

        return $this;
    }

    public function ringIcon(Heroicon $icon): static
    {
        $this->ringIcon = $icon;

        return $this;
    }

    /** @param  Closure  $details  returns array<int, string|null|array{0: string, 1: ?string, 2?: string}> */
    public function details(Closure $details): static
    {
        return $this->description(fn (NameColumn $column): ?HtmlString => self::line($column->evaluate($details)));
    }

    public function toEmbeddedHtml(): string
    {
        $ring = match (true) {
            $this->ringIcon !== null => Ring::icon($this->ringIcon),
            $this->person !== null && $this->photo !== null => Ring::photo($this->evaluate($this->photo), (string) $this->evaluate($this->person)),
            $this->person !== null => Ring::person((string) $this->evaluate($this->person)),
            default => '',
        };

        return '<div class="cog-name">'.$ring.parent::toEmbeddedHtml().'</div>';
    }

    /** Parts seen at more sizes come first, so the first part on screen never starts with a dot. */
    private static function line(array $details): ?HtmlString
    {
        $html = collect($details)
            ->map(fn (string|array|null $part) => is_array($part) ? $part : [null, $part])
            ->filter(fn (array $part) => filled($part[1]))
            ->sortByDesc(fn (array $part) => match (true) {
                $part[0] === null => 9,
                isset($part[2]) => 0,
                default => self::SIZES[$part[0]],
            })
            ->map(fn (array $part) => '<span class="'.trim('cog-detail'
                .($part[0] === null ? '' : ' cog-below-'.$part[0])
                .(isset($part[2]) ? ' cog-from-'.$part[2] : '')).'">'.e($part[1]).'</span>')
            ->implode('');

        return $html === '' ? null : new HtmlString($html);
    }
}
