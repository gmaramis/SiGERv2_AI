<?php

namespace App\Filament\Resources\DailyPlanningResource\Pages;

use App\Filament\Resources\DailyPlanningResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDailyPlannings extends ListRecords
{
    protected static string $resource = DailyPlanningResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Buat Rencana Baru'),
        ];
    }
}
