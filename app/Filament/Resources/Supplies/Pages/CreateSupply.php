<?php

namespace App\Filament\Resources\Supplies\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\Supplies\SupplyResource;
use App\Support\SupplyStock;
use Filament\Resources\Pages\CreateRecord;

class CreateSupply extends CreateRecord
{
    use ReturnsToResourceList;

    protected static string $resource = SupplyResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return SupplyResource::forceBranch($data);
    }

    protected function afterCreate(): void
    {
        SupplyStock::recheck($this->getRecord());
    }
}
