<?php

namespace App\Filament\Resources\TrainingRecords\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\TrainingRecords\TrainingRecordResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTrainingRecord extends CreateRecord
{
    use ReturnsToResourceList;

    protected static string $resource = TrainingRecordResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return TrainingRecordResource::createViaService($data);
    }
}
