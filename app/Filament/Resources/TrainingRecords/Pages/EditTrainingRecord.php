<?php

namespace App\Filament\Resources\TrainingRecords\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\TrainingRecords\TrainingRecordResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTrainingRecord extends EditRecord
{
    use ReturnsToResourceList;

    protected static string $resource = TrainingRecordResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return TrainingRecordResource::updateViaService($record, $data);
    }
}
