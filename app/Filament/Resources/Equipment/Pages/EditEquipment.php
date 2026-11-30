<?php

namespace App\Filament\Resources\Equipment\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\Equipment\EquipmentItemResource;
use Filament\Resources\Pages\EditRecord;

class EditEquipment extends EditRecord
{
    use ReturnsToResourceList;

    protected static string $resource = EquipmentItemResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return EquipmentItemResource::guardStatus($this->getRecord(), EquipmentItemResource::forceBranch($data));
    }
}
