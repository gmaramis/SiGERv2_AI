<?php

namespace App\Filament\Resources\OikosResource\Pages;

use App\Filament\Resources\OikosResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewOikos extends ViewRecord
{
    protected static string $resource = OikosResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
