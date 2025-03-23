<?php

namespace App\Filament\Resources\AttendancePbResource\Pages;

use App\Filament\Resources\AttendancePbResource;
use App\Models\AttendancePb;
use App\Models\AttendanceType;
use App\Models\NewCommers;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Forms;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Notifications\Notification;

class ListAttendancePbs extends ListRecords
{
    protected static string $resource = AttendancePbResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('Ketidak hadiran')
                // ->color('success')
                ->slideOver()
                ->action(function ($data) {
                    redirect('/laporan_ketidakhadiran/pb?id_attendance_type=' . $data['id_attendance_type'] . '&tanggal=' . $data['tanggal'] . '&tanggal_akhir=' . $data['tanggal_akhir']);
                })
                ->form([
                    Forms\Components\Select::make('id_attendance_type')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->label('Jenis Absen')
                        ->relationship('attendance_type', 'name'),
                    Forms\Components\DatePicker::make('tanggal')
                        ->label('Dari Tanggal')
                        ->required(),
                    Forms\Components\DatePicker::make('tanggal_akhir')
                        ->label('s/d Tanggal')
                        ->required(),
                ])
                ->icon('heroicon-o-printer'),
            Actions\Action::make('Kehadiran')
                // ->color('success')
                ->slideOver()
                ->action(function ($data) {
                    redirect('/laporan_absensi/pb?id_attendance_type=' . $data['id_attendance_type'] . '&tanggal=' . $data['tanggal'] . '&tanggal_akhir=' . $data['tanggal_akhir'] . '&id_anggota=' . $data['id_anggota'] . '&kehadiran=' . $data['kehadiran'] . '');
                })
                ->form([
                    Forms\Components\Select::make('id_anggota')
                        ->label('Pendatang Baru')
                        ->searchable()
                        ->preload()
                        ->relationship('newcomers', 'nama_lengkap'),
                    Forms\Components\Select::make('id_attendance_type')
                        ->searchable()
                        ->preload()
                        ->required()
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
                        ->inline()
                        ->inlineLabel(false)
                        ->default('0'),
                ])
                ->icon('heroicon-o-printer'),
            Actions\Action::make('absen-baru')
                ->icon('heroicon-s-plus')
                ->label('Absen Baru')
                ->slideOver()
                ->action(function ($data) {
                    $attendance = AttendancePb::where('id_anggota', $data['id_anggota'])
                        ->where('id_attendance_type', $data['id_attendance_type'])
                        ->where('attendance_date', $data['attendance_date'])
                        ->first();

                    if ($attendance) {
                        Notification::make()
                            ->danger()
                            ->title('Gagal')
                            ->body('Sudah absen sebelumnya')
                            ->send();
                    } else {
                        AttendancePb::create($data);
                        Notification::make()
                            ->success()
                            ->title('Berhasil')
                            ->body('Anda berhasil absen')
                            ->send();
                    }
                })
                ->form([
                    Forms\Components\Section::make('')
                    ->schema([
                        Forms\Components\DatePicker::make('attendance_date')
                            ->label('Tanggal')
                            ->required(),
                        Forms\Components\TimePicker::make('attendance_time')
                            ->label('Waktu')
                            ->required(),
                        Forms\Components\Select::make('id_anggota')
                            ->label('Pendatang Baru')
                            ->required()
                            ->preload()
                            ->relationship('newcomers', 'nama_lengkap')
                            ->searchable(),
                        Forms\Components\Select::make('id_attendance_type')
                            ->label('Jenis Absen')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->relationship('attendance_type', 'name'),
                        Forms\Components\Hidden::make('status')
                            ->default('Present'),
                    ])->columns(2)
                ]),
        ];
    }
}
