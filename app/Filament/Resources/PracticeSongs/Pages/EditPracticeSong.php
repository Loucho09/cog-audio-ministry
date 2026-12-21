<?php

namespace App\Filament\Resources\PracticeSongs\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\PracticeSongs\PracticeSongResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPracticeSong extends EditRecord
{
    use ReturnsToResourceList;

    protected static string $resource = PracticeSongResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
