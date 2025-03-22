<?php

namespace App\Filament\Resources\TimeRequestResource\Pages;

use App\Filament\Resources\TimeRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTimeRequests extends ListRecords
{
    protected static string $resource = TimeRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }
}
