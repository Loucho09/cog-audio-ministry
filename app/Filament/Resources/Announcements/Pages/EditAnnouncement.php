<?php

namespace App\Filament\Resources\Announcements\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\Announcements\AnnouncementResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAnnouncement extends EditRecord
{
    use ReturnsToResourceList;

    protected static string $resource = AnnouncementResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return AnnouncementResource::forceBranch($data);
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
