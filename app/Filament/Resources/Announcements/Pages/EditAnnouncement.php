<?php

namespace App\Filament\Resources\Announcements\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Jobs\NotifyAnnouncementRecipients;
use App\Models\Announcement;
use App\Services\AnnouncementPins;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditAnnouncement extends EditRecord
{
    use ReturnsToResourceList;

    protected static string $resource = AnnouncementResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return AnnouncementResource::applyWhen(AnnouncementResource::forceBranch($data), $this->record);
    }

    /** Save and pin/unpin succeed or fail together. */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data) {
            $wasPinned = (bool) $record->is_pinned;
            $oldBranchId = $record->branch_id;

            $record = parent::handleRecordUpdate($record, $data);

            $wantsPin = ! empty($this->data['is_pinned']);
            $pins = app(AnnouncementPins::class);

            if ($wantsPin && (! $wasPinned || $record->branch_id !== $oldBranchId)) {
                $record = $pins->pin(auth()->user(), $record);
            } elseif (! $wantsPin && $wasPinned) {
                $record = $pins->unpin(auth()->user(), $record);
            }

            return $record;
        });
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
