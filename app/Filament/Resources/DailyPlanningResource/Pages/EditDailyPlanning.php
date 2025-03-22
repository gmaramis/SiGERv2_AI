<?php

namespace App\Filament\Resources\DailyPlanningResource\Pages;

use App\Filament\Resources\DailyPlanningResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDailyPlanning extends EditRecord
{
    protected static string $resource = DailyPlanningResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
