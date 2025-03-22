<?php

namespace App\Filament\Widgets;

use App\Models\Anggota;
use App\Models\Time;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        // Menghitung jumlah jemaat tetap per tahun
        $jemaat = Anggota::where('stat_anggota', 'Jemaat Tetap')
            ->select(
                DB::raw('YEAR(created_at) as year'),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('year')
            ->orderBy('year')
            ->get();

        // Menyiapkan jemaat untuk chart
        $chartJemaat = [];
        foreach ($jemaat as $item) {
            $chartJemaat[$item->year] = $item->total;
        }

        // Menghitung jumlah simpatisan  per tahun
        $simpatisan = Anggota::where('stat_anggota', 'Simpatisan')
            ->select(
                DB::raw('YEAR(created_at) as year'),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('year')
            ->orderBy('year')
            ->get();

        // Menyiapkan simpatisan untuk chart
        $chartSimpatisan = [];
        foreach ($simpatisan as $item) {
            $chartSimpatisan[$item->year] = $item->total;
        }

        return [
            Stat::make('Jemaat', Anggota::where('stat_anggota', 'Jemaat Tetap')->count())
                ->description('Pertumbuhan jemaat')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->chart($chartJemaat),
            Stat::make('Simpatisan', Anggota::where('stat_anggota', 'Simpatisan')->count())
                ->description('Pertumbuhan simpatisan')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->chart($chartSimpatisan),
            // Stat::make('Murid', 0),
            Stat::make('T.I.M.E', Time::count()),
        ];
    }
}
