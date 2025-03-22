<?php

namespace App\Filament\Widgets;

use App\Models\Pernikahan;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class KeluargaOverview extends BaseWidget
{
    protected static ?int $sort = 3;
    protected function getStats(): array
    {
        $now = Carbon::now();

        // Menghitung jumlah pernikahan secara keseluruhan
        $jumlahKeluarga = Pernikahan::count();

        // Menghitung jumlah pernikahan yang sudah memasuki fase kawin perak (25 tahun)
        $batasPerkawinanPerak = $now->copy()->subYears(25);
        $jumlahPerkawinanPerak = Pernikahan::where('tgl_nikah', '<=', $batasPerkawinanPerak)->count();

        // Menghitung jumlah pernikahan yang sudah memasuki fase kawin emas (50 tahun)
        $batasPerkawinanEmas = $now->copy()->subYears(50);
        $jumlahPerkawinanEmas = Pernikahan::where('tgl_nikah', '<=', $batasPerkawinanEmas)->count();

        return [
            Stat::make('Keluarga', $jumlahKeluarga),
            Stat::make('Kawinan Perak', $jumlahPerkawinanPerak)
                ->description('Keluarga di periode ini')
                ->descriptionIcon('heroicon-m-arrow-trending-up'),
            Stat::make('Kawinan Emas', $jumlahPerkawinanEmas)
                ->description('Keluarga di periode ini')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('warning'),
        ];
    }
}
