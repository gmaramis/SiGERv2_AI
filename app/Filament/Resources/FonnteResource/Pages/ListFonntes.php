<?php

namespace App\Filament\Resources\FonnteResource\Pages;

use App\Filament\Resources\FonnteResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFonntes extends ListRecords
{
    protected static string $resource = FonnteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->visible(false),
        ];
    }
}
