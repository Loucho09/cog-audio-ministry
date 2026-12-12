<?php

namespace App\Filament\Resources\MemberStories\Pages;

use App\Filament\Resources\MemberStories\MemberStoryResource;
use Filament\Resources\Pages\EditRecord;

class EditMemberStory extends EditRecord
{
    protected static string $resource = MemberStoryResource::class;
}
