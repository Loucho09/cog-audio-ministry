<?php

namespace App\Filament\Resources\DutySwaps\Pages;

use App\Filament\Resources\DutySwaps\DutySwapResource;
use Filament\Resources\Pages\ListRecords;

class ListDutySwaps extends ListRecords
{
    protected static string $resource = DutySwapResource::class;

    public function getTitle(): string
    {
        return 'Covers & swaps';
    }
}
