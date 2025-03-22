<?php

namespace App\Filament\Resources\BaptisanResource\Pages;

use App\Filament\Resources\BaptisanResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBaptisans extends ListRecords
{
    protected static string $resource = BaptisanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
