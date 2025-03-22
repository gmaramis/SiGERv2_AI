<?php

namespace App\Filament\Resources\EventScheduleAttendanceResource\Pages;

use App\Filament\Resources\EventScheduleAttendanceResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;

class CreateEventScheduleAttendance extends CreateRecord
{
    protected static string $resource = EventScheduleAttendanceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        Arr::forget($data, 'event_id');

        return $data;
    }
}
