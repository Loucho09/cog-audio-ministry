<?php

namespace App\Filament\Resources\Skills\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\Skills\SkillResource;
use App\Models\Skill;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSkill extends EditRecord
{
    use ReturnsToResourceList;

    protected static string $resource = SkillResource::class;

    protected function getHeaderActions(): array
    {
        // Hidden when the skill has records (SkillResource::canDelete); retire it with Active instead.
        return [DeleteAction::make()->visible(fn (Skill $record) => SkillResource::canDelete($record))];
    }
}
