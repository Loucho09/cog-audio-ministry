<?php

namespace App\Filament\Resources\TrainingRecords\Pages;

use App\Filament\Resources\TrainingRecords\TrainingRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTrainingRecords extends ListRecords
{
    protected static string $resource = TrainingRecordResource::class;

    public function getTitle(): string
    {
        return __('terms.admin_home.training');
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('terms.training_list.new'))->icon(null)];
    }
}
