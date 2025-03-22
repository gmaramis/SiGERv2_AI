<?php

namespace App\Filament\Resources\LaporanAjResource\Pages;

use App\Filament\Resources\LaporanAjResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLaporanAjs extends ListRecords
{
    protected static string $resource = LaporanAjResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }
}
