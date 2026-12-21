<?php

namespace App\Filament\Resources\PracticeSongs\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\PracticeSongs\PracticeSongResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePracticeSong extends CreateRecord
{
    use ReturnsToResourceList;

    protected static string $resource = PracticeSongResource::class;

    /** Always the signed-in admin and their branch, never form input. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'uploaded_by' => auth()->id(), 'branch_id' => auth()->user()->branch_id];
    }
}
