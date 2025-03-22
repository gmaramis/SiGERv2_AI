<?php

namespace App\Filament\Resources\LaporanAjResource\Pages;

use App\Filament\Resources\LaporanAjResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLaporanAj extends EditRecord
{
    protected static string $resource = LaporanAjResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
