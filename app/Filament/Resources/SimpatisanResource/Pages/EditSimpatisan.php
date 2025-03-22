<?php

namespace App\Filament\Resources\SimpatisanResource\Pages;

use App\Filament\Resources\SimpatisanResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSimpatisan extends EditRecord
{
    protected static string $resource = SimpatisanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
