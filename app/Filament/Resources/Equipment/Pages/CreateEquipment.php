<?php

namespace App\Filament\Resources\Equipment\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\Equipment\EquipmentItemResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEquipment extends CreateRecord
{
    use ReturnsToResourceList;

    protected static string $resource = EquipmentItemResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return EquipmentItemResource::forceBranch($data);
    }
}
