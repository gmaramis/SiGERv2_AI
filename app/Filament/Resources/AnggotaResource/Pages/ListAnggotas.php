<?php

namespace App\Filament\Resources\AnggotaResource\Pages;

use App\Filament\Resources\AnggotaResource;
use App\Filament\Widgets\StatsOverview;
use App\Models\Anggota;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;
use Filament\Forms;

class ListAnggotas extends ListRecords
{
    protected static string $resource = AnggotaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('Cetak')
                ->color('success')
                // ->slideOver()
                ->action(function ($data) {
                    //'Single','Menikah','Duda/Janda'
                    redirect('/cetak/jemaat_tetap?pend_akhir=' . $data['pend_akhir'] . '&status_nikah=' . $data['status_nikah'] . '&tgl_lahir=' . $data['tgl_lahir']);
                })
                ->form([
                    Forms\Components\Section::make('')
                        ->schema([
                            Forms\Components\Select::make('status_nikah')
                                ->searchable()
                                ->preload()
                                ->label('Status Nikah')
                                ->options([
                                    'Menikah' => 'Menikah',
                                    'Belum Menikah' => 'Belum Menikah',
                                    'Duda/Janda' => 'Duda/Janda',
                                ]),
                            Forms\Components\Select::make('pend_akhir')
                                ->searchable()
                                ->preload()
                                ->label('Pendidikan Akhir')
                                ->options([
                                    'Belum / Tidak Bersekolah' => 'Belum / Tidak Bersekolah',
                                    'TK' => 'TK',
                                    'SD' => 'SD',
                                    'SMP' => 'SMP',
                                    'SMA/SMK' => 'SMA/SMK',
                                    'D1' => 'D1',
                                    'D2' => 'D2',
                                    'D3' => 'D3',
                                    'D4' => 'D4',
                                    'S-1' => 'S-1',
                                    'S-2' => 'S-2',
                                    'S-3' => 'S-3'
                                ]),
                            Forms\Components\Select::make('tgl_lahir')
                                ->label('Tgl. Lahir')
                                ->options([
                                    '01' => 'Januari',
                                    '02' => 'Februari',
                                    '03' => 'Maret',
                                    '04' => 'April',
                                    '05' => 'Mei',
                                    '06' => 'Juni',
                                    '07' => 'Juli',
                                    '08' => 'Agustus',
                                    '09' => 'September',
                                    '10' => 'Oktober',
                                    '11' => 'November',
                                    '12' => 'Desember'
                                ]),
                        ])->columns(2)
                ])
                ->icon('heroicon-o-printer'),
            Actions\CreateAction::make()
                ->label(label: 'Jemaat Baru'),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'Semua';
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),
            'ulang_tahun_bulan_lalu' => Tab::make('Bulan Lalu')
                ->icon('heroicon-m-cake')
                ->badge(Anggota::query()
                    ->where('stat_anggota', 'Jemaat Tetap')
                    ->whereMonth('tgl_lahir', '=', date('m', strtotime('last month')))
                    ->count())
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('stat_anggota', 'Jemaat Tetap')
                        ->whereMonth('tgl_lahir', '=', date('m', strtotime('last month')));
            }),
            'ulang_tahun_bulan_ini' => Tab::make('Bulan ini')
                ->icon('heroicon-m-cake')
                ->badge(Anggota::query()
                    ->where('stat_anggota', 'Jemaat Tetap')
                    ->whereMonth('tgl_lahir', '=', date('m'))
                    ->count())
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('stat_anggota', 'Jemaat Tetap')->whereMonth('tgl_lahir', '=', date('m'));
                }),
        ];
    }

    // protected function getHeaderWidgets(): array
    // {
    //     return [
    //         StatsOverview::class,
    //     ];
    // }
}
