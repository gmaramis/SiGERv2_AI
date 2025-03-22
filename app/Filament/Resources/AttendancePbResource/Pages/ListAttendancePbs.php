<?php

namespace App\Filament\Resources\AttendancePbResource\Pages;

use App\Filament\Resources\AttendancePbResource;
use App\Models\AttendanceType;
use App\Models\NewCommers;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Forms;
use Barryvdh\DomPDF\Facade\Pdf;


class ListAttendancePbs extends ListRecords
{
    protected static string $resource = AttendancePbResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('Cetak Laporan')
                ->color('success')
                // ->slideOver()
                ->action(function ($data) {
                    redirect('/laporan_absensi/pb?id_attendance_type=' . $data['id_attendance_type'] . '&tanggal=' . $data['tanggal'] . '&tanggal_akhir=' . $data['tanggal_akhir'] . '&nama_lengkap=' . $data['nama_lengkap'] . '&kehadiran=' . $data['kehadiran'] . '');
                })
                ->form([
                    Forms\Components\Section::make('')
                        ->schema([
                            Forms\Components\TextInput::make('nama_lengkap')
                                ->label('Nama'),
                            Forms\Components\Select::make('id_attendance_type')
                                ->searchable()
                                ->preload()
                                ->label('Jenis Absen')
                                ->relationship('attendance_type', 'name'),
                            Forms\Components\DatePicker::make('tanggal')
                                ->label('Dari Tanggal')
                                ->required(),
                            Forms\Components\DatePicker::make('tanggal_akhir')
                                ->label('s/d Tanggal')
                                ->required(),
                            Forms\Components\Radio::make('kehadiran')
                                ->label('Rekap jumlah kehadiran')
                                ->options([
                                    '0' => 'Bukan',
                                    '1' => 'Ya'
                                ])
                                ->default('0'),
                        ])->columns(2)
                ])
                ->icon('heroicon-o-printer'),
            Actions\CreateAction::make()
                ->icon('heroicon-s-plus')
                ->label('Absen Baru'),
        ];
    }
}
