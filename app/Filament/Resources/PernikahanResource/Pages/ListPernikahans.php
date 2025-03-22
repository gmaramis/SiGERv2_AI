<?php

namespace App\Filament\Resources\PernikahanResource\Pages;

use App\Filament\Resources\PernikahanResource;
use App\Filament\Widgets\KeluargaOverview;
use App\Models\Pernikahan;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Filament\Forms;

class ListPernikahans extends ListRecords
{
    protected static string $resource = PernikahanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('Cetak')
                ->color('success')
                // ->slideOver()
                ->action(function ($data) {
                    //'Single','Menikah','Duda/Janda'
                    redirect('/cetak/pernikahan?tgl_nikah=' . $data['tgl_nikah']);
                })
                ->form([
                    Forms\Components\Section::make('')
                        ->schema([
                            Forms\Components\Select::make('tgl_nikah')
                                ->label('Tgl. Pernikahan')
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
            ->label('Pernikahan Baru'),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'all';
    }

    public function getTabs(): array
    {
        $now = Carbon::now();

        // Menghitung jumlah pernikahan secara keseluruhan
        $jumlahSemua = Pernikahan::count();

        // Menghitung jumlah pernikahan yang sudah memasuki fase kawin perak (25 tahun)
        $batasPerkawinanPerak = $now->copy()->subYears(25);
        $jumlahKawinPerak = Pernikahan::where('tgl_nikah', '<=', $batasPerkawinanPerak)->count();

        // Menghitung jumlah pernikahan yang sudah memasuki fase kawin emas (50 tahun)
        $batasPerkawinanEmas = $now->copy()->subYears(50);
        $jumlahKawinEmas = Pernikahan::where('tgl_nikah', '<=', $batasPerkawinanEmas)->count();

        return [
            'all' => Tab::make('Semua')
                ->icon('heroicon-m-globe-asia-australia')
                ->badge($jumlahSemua)
                ->modifyQueryUsing(fn(Builder $query) => $query),
            'kawin_perak' => Tab::make('Kawin Perak')
                ->icon('heroicon-m-star')
                ->badge($jumlahKawinPerak)
                ->modifyQueryUsing(fn(Builder $query) => $query->where('tgl_nikah', '<=', $batasPerkawinanPerak)),

            'kawin_emas' => Tab::make('Kawin Emas')
                ->icon('heroicon-m-star')
                ->badge($jumlahKawinEmas)
                ->modifyQueryUsing(fn(Builder $query) => $query->where('tgl_nikah', '<=', $batasPerkawinanEmas)),
        ];
    }

    // protected function getHeaderWidgets(): array
    // {
    //     return [
    //         KeluargaOverview::class,
    //     ];
    // }
}
