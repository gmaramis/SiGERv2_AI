<?php

namespace App\Filament\Resources\FonnteResource\Pages;

use App\Filament\Resources\FonnteResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFonnte extends EditRecord
{
    protected static string $resource = FonnteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
