<?php

namespace App\Filament\Resources\AttendanceUserResource\Pages;

use App\Filament\Resources\AttendanceUserResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateAttendanceUser extends CreateRecord
{
    protected static string $resource = AttendanceUserResource::class;
}
