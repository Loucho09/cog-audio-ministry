<?php

namespace App\Filament\Resources\PracticeSongs\Pages;

use App\Filament\Resources\PracticeSongs\PracticeSongResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPracticeSongs extends ListRecords
{
    protected static string $resource = PracticeSongResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('practice_songs.new'))->icon(null)];
    }
}
