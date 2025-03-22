<?php

namespace App\Filament\Resources\AttendanceUserResource\Pages;

use App\Filament\Resources\AttendanceUserResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAttendanceUser extends EditRecord
{
    protected static string $resource = AttendanceUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
