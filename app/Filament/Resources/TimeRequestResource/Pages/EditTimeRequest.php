<?php

namespace App\Filament\Resources\TimeRequestResource\Pages;

use App\Filament\Resources\TimeRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTimeRequest extends EditRecord
{
    protected static string $resource = TimeRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
