<?php

namespace App\Filament\Resources\AttendanceUserResource\Pages;

use App\Filament\Resources\AttendanceUserResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewAttendanceUser extends ViewRecord
{
    protected static string $resource = AttendanceUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
