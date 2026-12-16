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
use App\Models\User;
use Illuminate\Support\Collection;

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
            // One way to add an event: the week board's "Add event" sheet, opened on load.
            'event' => EventResource::addUrl($branch?->id),
            // The old Events page: everything it did is on the week board now.
            'events' => route('roster.board', array_filter(['branch' => $branch?->id])),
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

    /**
     * Branches for the super-admin branch switcher (id + name, by name). Empty for everyone else.
     *
     * @return Collection<int, Branch>
     */
    public static function switcherBranches(User $user): Collection
    {
        return $user->hasRole('super-admin')
            ? Branch::query()->orderBy('name')->get(['id', 'name'])
            : collect();
    }
}
