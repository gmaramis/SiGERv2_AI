<?php

namespace App\Filament\Resources\EventScheduleAttendanceResource\Pages;

use App\Filament\Resources\EventScheduleAttendanceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEventScheduleAttendances extends ListRecords
{
    protected static string $resource = EventScheduleAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
