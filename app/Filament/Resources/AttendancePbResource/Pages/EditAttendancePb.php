<?php

namespace App\Filament\Resources\AttendancePbResource\Pages;

use App\Filament\Resources\AttendancePbResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAttendancePb extends EditRecord
{
    protected static string $resource = AttendancePbResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
