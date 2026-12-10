<?php

namespace App\Filament\Support;

use Closure;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;

/**
 * The photo of a gallery / team card: always 4:3, with the blue ring behind it. No photo, or a file that cannot be loaded, shows the
 * ring (initials or an icon), so a card never breaks. The state is the photo's address; look: admin-lists.css, "Photo cards".
 */
class PhotoColumn extends ImageColumn
{
    protected ?Closure $person = null;

    /** Ring with a person's initials; without it the ring has a photo icon. */
    public function person(Closure $name): static
    {
        $this->person = $name;

        return $this;
    }

    public function toEmbeddedHtml(): string
    {
        $url = $this->getState();
        $ring = $this->person ? Ring::person((string) $this->evaluate($this->person)) : Ring::icon(Heroicon::OutlinedPhoto);
        // A missing file: the picture removes itself and the ring behind it stays.
        $image = blank($url) ? '' : '<img src="'.e($url).'" alt="'.e((string) $this->getAlt($url)).'" loading="lazy" decoding="async" class="cog-thumb"'
            .' x-data x-init="$el.complete && ! $el.naturalWidth && $el.remove()" x-on:error="$el.remove()">';

        return '<div class="cog-photo">'.$ring.$image.'</div>';
    }
}
