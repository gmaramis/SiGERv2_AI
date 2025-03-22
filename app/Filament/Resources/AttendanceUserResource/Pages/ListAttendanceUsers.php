<?php

namespace App\Filament\Resources\AttendanceUserResource\Pages;

use App\Filament\Resources\AttendanceUserResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAttendanceUsers extends ListRecords
{
    protected static string $resource = AttendanceUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->icon('heroicon-s-plus')
                ->label('Absen Baru'),
        ];
    }
}
