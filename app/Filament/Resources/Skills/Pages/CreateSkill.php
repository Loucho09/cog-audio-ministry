<?php

namespace App\Filament\Resources\Skills\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\Skills\SkillResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSkill extends CreateRecord
{
    use ReturnsToResourceList;

    protected static string $resource = SkillResource::class;
}
