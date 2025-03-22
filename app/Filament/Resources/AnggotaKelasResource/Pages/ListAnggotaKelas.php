<?php

namespace App\Filament\Resources\AnggotaKelasResource\Pages;

use App\Filament\Resources\AnggotaKelasResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAnggotaKelas extends ListRecords
{
    protected static string $resource = AnggotaKelasResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
