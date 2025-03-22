<?php

namespace App\Filament\Resources\OikosResource\Pages;

use App\Filament\Resources\OikosResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateOikos extends CreateRecord
{
    protected static string $resource = OikosResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['id_user'] = auth()->id();
        return $data;
    }
}
