<?php

namespace App\Filament\Resources\Announcements\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Jobs\NotifyAnnouncementRecipients;
use App\Models\Announcement;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAnnouncement extends EditRecord
{
    use ReturnsToResourceList;

    protected static string $resource = AnnouncementResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return AnnouncementResource::applyWhen(AnnouncementResource::forceBranch($data), $this->record);
    }

    /** A draft or scheduled post saved as live is announced; the job's atomic claim makes edits of notified posts a no-op. */
    protected function afterSave(): void
    {
        $this->record->refresh();

        if ($this->record->status() === Announcement::STATUS_LIVE && $this->record->notified_at === null) {
            NotifyAnnouncementRecipients::dispatch($this->record->id);
        }
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
