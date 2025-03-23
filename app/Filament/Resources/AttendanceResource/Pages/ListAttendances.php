<?php

namespace App\Filament\Resources\AttendanceResource\Pages;

use App\Filament\Resources\AttendanceResource;
use App\Models\Anggota;
use App\Models\Attendance;
use App\Models\AttendanceType;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Forms;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

class ListAttendances extends ListRecords
{
    protected static string $resource = AttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('Ketidak Hadiran')
                ->slideOver()
                ->action(function ($data) {
                    redirect('/laporan_ketidakhadiran/jemaat?id_attendance_type=' . $data['id_attendance_type'] . '&tanggal=' . $data['tanggal'] . '&tanggal_akhir=' . $data['tanggal_akhir']);
                })
                ->form([
                    Forms\Components\Select::make('id_attendance_type')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->label('Absen')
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
                ->slideOver()
                ->action(function ($data) {
                    redirect('/laporan_absensi/jemaat?id_attendance_type=' . $data['id_attendance_type'] . '&tanggal=' . $data['tanggal'] . '&tanggal_akhir=' . $data['tanggal_akhir'] . '&id_anggota=' . $data['id_anggota'] . '&kehadiran=' . $data['kehadiran'] . '');
                })
                ->form([
                    Forms\Components\Select::make('id_anggota')
                        ->label('Anggota')
                        ->searchable()
                        ->preload()
                        ->relationship('anggota', 'nama'),
                    Forms\Components\Select::make('id_attendance_type')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->label('Absen')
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
                ])
                ->icon('heroicon-o-printer'),
            Actions\Action::make('absen-baru')
                ->icon('heroicon-s-plus')
                ->label('Absen Baru')
                ->slideOver()
                ->action(function ($data) {
                    $attendance = Attendance::where('id_anggota', $data['id_anggota'])
                        ->where('id_attendance_type', $data['id_attendance_type'])
                        ->where('attendance_date', $data['attendance_date'])
                        ->first();
                    if ($attendance) {
                        Notification::make()
                            ->danger()
                            ->title('Absen sudah ada')
                            ->body('Sudah absen sebelumnya')
                            ->send();
                    } else {
                        Attendance::create($data);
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
                            ->required()
                            ->preload()
                            ->searchable()
                            ->relationship('anggota', 'nama'),
                        Forms\Components\Select::make('id_attendance_type')
                            ->label('Jenis')
                            ->required()
                            ->preload()
                            ->searchable()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->required()
                                    ->live(debounce: 500)
                                    ->afterStateUpdated(fn(callable $set, Get $get) => $set('slug', Str::slug($get('name'))))
                                    ->maxLength(255),
                                Forms\Components\Hidden::make('slug')
                                    ->required(),
                            ])
                            ->relationship('attendance_type', 'name'),
                        Forms\Components\Hidden::make('status')
                            ->default('Present'),
                    ])->columns(2),
                ]),
        ];
    }
}
