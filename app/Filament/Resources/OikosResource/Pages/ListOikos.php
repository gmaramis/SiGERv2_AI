<?php

namespace App\Filament\Resources\OikosResource\Pages;

use App\Filament\Resources\OikosResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListOikos extends ListRecords
{
    protected static string $resource = OikosResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
