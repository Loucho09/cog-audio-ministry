<?php

namespace App\Filament\Resources\Supplies\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\Supplies\SupplyResource;
use App\Support\SupplyStock;
use Filament\Resources\Pages\EditRecord;

class EditSupply extends EditRecord
{
    use ReturnsToResourceList;

    protected static string $resource = SupplyResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return SupplyResource::forceBranch($data);
    }

    protected function afterSave(): void
    {
        SupplyStock::recheck($this->getRecord());
    }
}
