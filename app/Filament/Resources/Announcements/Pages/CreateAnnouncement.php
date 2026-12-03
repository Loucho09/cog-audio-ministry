<?php

namespace App\Filament\Resources\Announcements\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Jobs\NotifyAnnouncementRecipients;
use App\Models\Announcement;
use App\Services\AnnouncementPins;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateAnnouncement extends CreateRecord
{
    use ReturnsToResourceList;

    protected static string $resource = AnnouncementResource::class;

    /** Branch and author are decided here on the server, never taken from the form. */
    protected function handleRecordCreation(array $data): Model
    {
        $data = AnnouncementResource::applyWhen(AnnouncementResource::forceBranch($data));

        return DB::transaction(function () use ($data) {
            $announcement = new Announcement($data);
            $announcement->user_id = auth()->id();
            $announcement->save();

            if (! empty($this->data['is_pinned'])) {
                $announcement = app(AnnouncementPins::class)->pin(auth()->user(), $announcement);
            }

            return $announcement;
        });
    }

    /** Published now: send the bell/email fan-out. Scheduled posts are picked up by announcements:publish-due. */
    protected function afterCreate(): void
    {
        if ($this->record->status() === Announcement::STATUS_LIVE) {
            NotifyAnnouncementRecipients::dispatch($this->record->id);
        }
    }
}
