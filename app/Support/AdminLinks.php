<?php

namespace App\Support;

use App\Filament\Pages\Reports;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\DutySwaps\DutySwapResource;
use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Filament\Resources\TrainingRecords\TrainingRecordResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Branch;

/**
 * The admin menu links (sidebar, tablet rail, phone bottom menu and "More" sheet), shared by the admin home and the week board
 * so both pages print the same menu.
 */
final class AdminLinks
{
    /** @return array<string, string> */
    public static function for(?Branch $branch): array
    {
        return [
            'board' => route('roster.board', array_filter(['branch' => $branch?->id])),
            'event' => EventResource::getUrl('create'),
            'events' => EventResource::getUrl('index'),
            'announcement' => AnnouncementResource::getUrl('create'),
            'announcements' => AnnouncementResource::getUrl('index'),
            'members' => UserResource::getUrl('index'),
            'applications' => JoinApplicationResource::getUrl('index'),
            'swaps' => DutySwapResource::getUrl('index'),
            'gear' => EquipmentItemResource::getUrl('index'),
            'training' => TrainingRecordResource::getUrl('index'),
            'reports' => Reports::getUrl(),
        ];
    }
}
