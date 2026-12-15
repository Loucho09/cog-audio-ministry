<?php

namespace App\Filament\Resources\MemberStories\Pages;

use App\Filament\Resources\MemberStories\MemberStoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMemberStory extends CreateRecord
{
    protected static string $resource = MemberStoryResource::class;
}
