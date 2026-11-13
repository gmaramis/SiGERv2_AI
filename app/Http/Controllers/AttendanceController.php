<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Attendance;
use App\Models\AttendanceType;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public function cetak()
    {
        // Ambil parameter dari request
        $id_attendance_type = request('id_attendance_type');
        $tanggal = request('tanggal');
        $tanggal_akhir = request('tanggal_akhir');
        $id_anggota = request('id_anggota');
        $st_aktif = request('st_aktif', 1);  // Mengambil status anggota, default 1 (aktif)

        // Temukan tipe kehadiran
        $attendance_type = AttendanceType::find($id_attendance_type);

        // Validasi parameter tanggal
        if (request('kehadiran') == "1") {
            if (empty($tanggal) || empty($tanggal_akhir)) {
                return response()->json(['error' => 'Pilih tanggal awal dan tanggal akhir'], 400);
            }

            // Query untuk data anggota yang hadir
            $hadirItems = Anggota::select('anggota.id', 'anggota.nama')
                ->join('attendances', function ($join) use ($tanggal, $tanggal_akhir) {
                    $join->on('attendances.id_anggota', '=', 'anggota.id')
                         ->whereBetween('attendances.attendance_date', [$tanggal, $tanggal_akhir]);
                })
                ->groupBy('anggota.id')
                ->get();

            // Query untuk data anggota yang tidak hadir
            $tidakHadirItems = Anggota::select('anggota.id', 'anggota.nama')
                ->where('st_aktif', 1)
                ->whereNotIn('anggota.id', function ($query) use ($tanggal, $tanggal_akhir) {
                    $query->select('id_anggota')
                        ->from('attendances')
                        ->whereBetween('attendances.attendance_date', [$tanggal, $tanggal_akhir]);
                })
                ->get();

            // Gabungkan hasil kehadiran dan ketidakhadiran, dan hilangkan duplikasi berdasarkan ID anggota
            $combinedItems = $hadirItems->merge($tidakHadirItems)->unique('id');

            // Format tanggal
            $tanggal = date('d F Y', strtotime($tanggal));
            $tanggal_akhir = date('d F Y', strtotime($tanggal_akhir));

            // Generate PDF
            $pdf = Pdf::loadView('pages.attendance.report_combined', compact('combinedItems', 'tanggal', 'tanggal_akhir', 'attendance_type'));
            return $pdf->stream('attendance.pdf');
        } else {
            // Query untuk laporan kehadiran
            $query = Attendance::select(
                'attendances.id',
                'attendances.status',
                'attendances.attendance_time',
                'attendances.attendance_date',
                'attendances.created_at',
                'anggota.nama',
                'attendance_types.name'
            )
            ->join('anggota', 'attendances.id_anggota', '=', 'anggota.id')
            ->join('attendance_types', 'attendances.id_attendance_type', '=', 'attendance_types.id');
            
            // Filter hanya anggota yang aktif
            if ($st_aktif == 1) {
                $query->where('anggota.st_aktif', 1);  // Hanya anggota aktif
            }

            if (!empty($id_attendance_type)) {
                $query->where('attendances.id_attendance_type', $id_attendance_type);
            }

            if (!empty($tanggal) && !empty($tanggal_akhir)) {
                $query->whereBetween('attendances.attendance_date', [date('Y-m-d', strtotime($tanggal)), date('Y-m-d', strtotime($tanggal_akhir))]);
            }

            if (!empty($id_anggota)) {
                $query->where('anggota.id', $id_anggota);
            }

            $items = $query->orderBy('attendances.id', 'desc')->get();

            // Format tanggal
            $tanggal = date('d F Y', strtotime($tanggal));
            $tanggal_akhir = date('d F Y', strtotime($tanggal_akhir));

            // Generate PDF
            $pdf = Pdf::loadView('pages.attendance.report', compact('items', 'tanggal', 'tanggal_akhir', 'attendance_type'));
            return $pdf->stream('attendance.pdf');
        }
    }

    public function cetakKetidakhadiran()
    {
        $id_attendance_type = request('id_attendance_type');
        $tanggal = request('tanggal');
        $tanggal_akhir = request('tanggal_akhir');

        if (empty($tanggal) || empty($tanggal_akhir)) {
            return response()->json(['error' => 'Pilih tanggal awal dan tanggal akhir'], 400);
        }

        $attendance_type = AttendanceType::find($id_attendance_type);

        $start_date = Carbon::parse($tanggal);
        $end_date = Carbon::parse($tanggal_akhir);

        // Membagi rentang waktu menjadi minggu-minggu
        $weeks = [];
        $current_start = $start_date->copy();
        while ($current_start <= $end_date) {
            $current_end = $current_start->copy()->endOfWeek();  // Minggu berakhir pada hari Minggu
            if ($current_end > $end_date) {
                $current_end = $end_date;  // Jika minggu terakhir melampaui end_date, sesuaikan
            }

            // Simpan setiap rentang minggu
            $weeks[] = [
                'start' => $current_start->copy(),
                'end' => $current_end->copy(),
            ];

            $current_start->addWeek();  // Pindah ke minggu berikutnya
        }

        // **Filter hanya anggota yang aktif** dan yang tidak memiliki absensi dalam rentang tanggal yang ditentukan
        $items = Anggota::where('st_aktif', 1)  // Hanya anggota aktif
            ->whereNotIn('id', function ($query) use ($start_date, $end_date, $id_attendance_type) {
                $query->select('id_anggota')
                    ->from('attendances')
                    ->whereBetween('attendances.attendance_date', [$start_date, $end_date])
                    ->where('attendances.id_attendance_type', $id_attendance_type);
            })
            ->orderBy('anggota.nama', 'asc')
            ->get();

        // Menghitung ketidakhadiran per minggu untuk setiap anggota
        foreach ($items as $item) {
            $absence_count = 0;
            foreach ($weeks as $week) {
                // Cek apakah ada absensi pada minggu ini
                $absensi = Attendance::where('id_anggota', $item->id)
                    ->where('id_attendance_type', $id_attendance_type)
                    ->whereBetween('attendance_date', [$week['start'], $week['end']])
                    ->count();

                // Jika tidak ada absensi, hitung ketidakhadiran
                if ($absensi == 0) {
                    $absence_count++;
                }
            }
            // Tambahkan ketidakhadiran per minggu ke anggota
            $item->absence_count = $absence_count;
        }

        // Generate PDF untuk laporan ketidakhadiran
        $pdf = Pdf::loadView('pages.attendance.report_ketidakhadiran', compact('items', 'tanggal', 'tanggal_akhir', 'attendance_type', 'weeks'));
        return $pdf->stream('attendance.pdf');
    }
}