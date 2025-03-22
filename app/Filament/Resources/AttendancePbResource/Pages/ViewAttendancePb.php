<?php

namespace App\Filament\Resources\AttendancePbResource\Pages;

use App\Filament\Resources\AttendancePbResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewAttendancePb extends ViewRecord
{
    protected static string $resource = AttendancePbResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
