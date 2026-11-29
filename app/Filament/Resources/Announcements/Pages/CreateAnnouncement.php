<?php

namespace App\Filament\Resources\Announcements\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Models\Announcement;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAnnouncement extends CreateRecord
{
    use ReturnsToResourceList;

    protected static string $resource = AnnouncementResource::class;

    /** Branch and author are decided here on the server, never taken from the form. */
    protected function handleRecordCreation(array $data): Model
    {
        $data = AnnouncementResource::forceBranch($data);

        $announcement = new Announcement($data);
        $announcement->user_id = auth()->id();
        $announcement->save();

        return $announcement;
    }
}
