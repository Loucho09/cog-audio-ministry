<?php

namespace App\Filament\Resources\Skills\Pages;

use App\Filament\Resources\Skills\SkillResource;
use App\Filament\Resources\TrainingRecords\TrainingRecordResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSkills extends ListRecords
{
    protected static string $resource = SkillResource::class;

    /** Exactly one filled button: "New skill" for whoever may add skills, otherwise "Add training". */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label(__('terms.skills_list.new'))->icon(null),
            Action::make('addTraining')
                ->label(__('terms.training_list.new'))
                ->url(fn () => TrainingRecordResource::getUrl('create'))
                ->visible(fn () => ! SkillResource::canCreate() && TrainingRecordResource::canCreate()),
        ];
    }
}
