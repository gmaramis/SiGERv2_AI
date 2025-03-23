<?php

namespace App\Filament\Resources\AttendancePbResource\Pages;

use App\Filament\Resources\AttendancePbResource;
use App\Models\AttendancePb;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateAttendancePb extends CreateRecord
{
    protected static string $resource = AttendancePbResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $attendance = AttendancePb::where('id_anggota', $data['id_anggota'])
            ->where('id_attendance_type', $data['id_attendance_type'])
            ->where('attendance_date', $data['attendance_date'])
            ->first();
        if ($attendance) {
            Notification::make()
                ->title('Saved successfully')
                ->success()
                ->send();
            // unset($data['id_attendance_type']);
        }
        return $data;
    }
}
