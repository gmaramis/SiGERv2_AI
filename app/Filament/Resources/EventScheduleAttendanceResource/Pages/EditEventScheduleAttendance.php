<?php

namespace App\Filament\Resources\EventScheduleAttendanceResource\Pages;

use App\Filament\Resources\EventScheduleAttendanceResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEventScheduleAttendance extends EditRecord
{
    protected static string $resource = EventScheduleAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
