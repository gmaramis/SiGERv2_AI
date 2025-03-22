<?php

namespace App\Filament\Resources\DailyPlanningResource\Pages;

use App\Filament\Resources\DailyPlanningResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateDailyPlanning extends CreateRecord
{
    protected static string $resource = DailyPlanningResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['id_user'] = auth()->id();

        return $data;
    }
}
