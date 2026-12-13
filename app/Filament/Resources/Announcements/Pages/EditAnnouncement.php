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

    /** The editor opens with the saved formatting, or an older plain-text post as paragraphs with its line breaks. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['body'] = $this->record->body_html ?? AnnouncementResource::editorState((string) ($data['body'] ?? ''));

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return AnnouncementResource::applyWhen(AnnouncementResource::forceBranch(AnnouncementResource::splitBody($data)), $this->record);
    }

    /** Save, recipient and pin/unpin succeed or fail together. */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data) {
            $wasPinned = (bool) $record->is_pinned;
            $oldBranchId = $record->branch_id;
            $oldRecipientId = $record->recipient_id;

            // Recipient is set on the server (applyRecipient checks the branch), never mass-assigned.
            $record->fill($data);
            AnnouncementResource::applyRecipient($record, $this->data['recipient_id'] ?? null);
            $record->save();

            $wantsPin = ! empty($this->data['is_pinned']);
            $pins = app(AnnouncementPins::class);
            $scopeChanged = $record->branch_id !== $oldBranchId || $record->recipient_id !== $oldRecipientId;

            if ($wantsPin && (! $wasPinned || $scopeChanged)) {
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
