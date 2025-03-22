<?php

namespace App\Filament\Resources\KunjunganAjResource\Pages;

use App\Filament\Resources\KunjunganAjResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListKunjunganAjs extends ListRecords
{
    protected static string $resource = KunjunganAjResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
