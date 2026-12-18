<?php

namespace App\Filament\Resources\ThankYouNotes\Pages;

use App\Filament\Resources\ThankYouNotes\ThankYouNoteResource;
use Filament\Resources\Pages\ListRecords;

class ListThankYouNotes extends ListRecords
{
    protected static string $resource = ThankYouNoteResource::class;

    public function getTitle(): string
    {
        return 'Thank-you notes';
    }
}
