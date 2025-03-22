<?php

namespace App\Filament\Widgets;

use App\Models\AttendancePb;
use Illuminate\Support\Carbon;
use App\Models\AttendanceType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\DB;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class AttendancePbChart extends ApexChartWidget
{
    protected static ?int $sort = 5;
    /**
     * Chart Id
     *
     * @var string
     */
    protected static ?string $chartId = 'attendancePbChart';

    /**
     * Widget Title
     *
     * @var string|null
     */
    protected static ?string $heading = 'Kehadiran Pendatang Baru';
    protected int | string | array $columnSpan = 'full';

    /**
     * Chart options (series, labels, types, size, animations...)
     * https://apexcharts.com/docs/options
     *
     * @return array
     */
    protected function getOptions(): array
    {
        $id_attendance_type = $this->filterFormData['id_attendance_type'] ?? null;
        $dateStart = $this->filterFormData['date_start'] ?? null;
        $dateEnd = $this->filterFormData['date_end'] ?? null;

        // dd($id_attendance_type)

        $data = AttendancePb::select(
            DB::raw('WEEK(created_at) as week_number'),
            DB::raw('COUNT(*) as total_kehadiran')
        )
            ->whereBetween('created_at', [$dateStart, $dateEnd])
            ->where('id_attendance_type', $id_attendance_type)
            ->groupBy('week_number')
            ->orderBy('week_number')
            ->get();

        // Menyiapkan data untuk chart
        $datasets = [
            [
                'label' => 'Kehadiran pendatang baru bulan ini',
                'data' => [],
            ],
        ];

        $labels = [];

        foreach ($data as $item) {
            $datasets[0]['data'][] = $item->total_kehadiran;
            $labels[] = 'Week ' . $item->week_number;
        }

        return [
            'chart' => [
                'type' => 'line',
                'height' => 300,
            ],
            'series' => [
                [
                    'name' => 'BasicBarChart',
                    'data' => $datasets[0]['data'],
                ],
            ],
            'xaxis' => [
                'categories' => $labels,
                'labels' => [
                    'style' => [
                        'fontFamily' => 'inherit',
                    ],
                ],
            ],
            'yaxis' => [
                'labels' => [
                    'style' => [
                        'fontFamily' => 'inherit',
                    ],
                ],
            ],
            'colors' => ['#f59e0b'],
            'plotOptions' => [
                'bar' => [
                    'borderRadius' => 3,
                    'horizontal' => true,
                ],
            ],
        ];
    }

    protected function getFormSchema(): array
    {
        // Tanggal hari ini
        $today = Carbon::now();

        // Tanggal 8 minggu yang lalu
        $date_start = $today->copy()->subWeeks(8)->startOfDay();

        // Tanggal akhir bulan saat ini
        $date_end = $today->endOfMonth()->endOfDay();

        return [
            Select::make('id_attendance_type')
                ->label('Jenis Absen')
                ->default(47)
                ->options(AttendanceType::all()->pluck('name', 'id')),
            DatePicker::make('date_start')
                ->label('Dari Tanggal')
                ->default($date_start->format('Y-m-d')), // Format sesuai dengan input yang diharapkan
            DatePicker::make('date_end')
                ->label('s/d Tanggal')
                ->default($date_end->format('Y-m-d')), // Format sesuai dengan input yang diharapkan
        ];
    }
}
