<?php

namespace App\Filament\Resources\SimpatisanResource\Pages;

use App\Filament\Resources\SimpatisanResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewSimpatisan extends ViewRecord
{
    protected static string $resource = SimpatisanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
