<?php

namespace App\Filament\Resources\MemberStories\Pages;

use App\Filament\Resources\MemberStories\MemberStoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMemberStories extends ListRecords
{
    protected static string $resource = MemberStoryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New story')->icon(null)];
    }
}
