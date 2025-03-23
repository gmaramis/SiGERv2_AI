<?php

namespace App\Http\Controllers;

use App\Models\AttendancePb;
use App\Models\AttendanceType;
use App\Models\NewCommers;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AttendancePbController extends Controller
{
    public function cetak()
    {
        $id_attendance_type = request('id_attendance_type');
        $tanggal = request('tanggal');
        $tanggal_akhir = request('tanggal_akhir');
        $id_anggota = request('id_anggota');
        $kehadiran = request('kehadiran');

        $tanggal_format_indonesia =  date('d F Y', strtotime($tanggal));
        $tanggal_format_indonesia =  date('d F Y', strtotime($tanggal));

        // dd(request()->all());

        // Temukan tipe kehadiran
        $attendance_type = AttendanceType::find($id_attendance_type);

        // rekap jumlah kehadiran
        if ($kehadiran == "1") {
            // Validasi tanggal
            if (!$tanggal || !$tanggal_akhir) {
                return response()->json(['error' => 'Pilih tanggal awal dan tanggal akhir'], 400);
            }

            // Query berdasarkan id_anggota
            $query = NewCommers::selectRaw("
            newcommers.id,
            newcommers.nama_lengkap,
            (SELECT name FROM attendance_types WHERE id = ?) AS attendance_type,
            (SELECT COUNT(*) FROM attendance_pb WHERE (attendance_date BETWEEN ? AND ?) AND id_anggota = newcommers.id) AS amount
        ", [$id_attendance_type, $tanggal, $tanggal_akhir]);

            if ($id_anggota) {
                $query->where('id', $id_anggota);
            }

            $items = $query->orderBy('newcommers.nama_lengkap', 'asc')->get();

            $tanggal =  date('d F Y', strtotime($tanggal));
            $tanggal_akhir =  date('d F Y', strtotime($tanggal_akhir));
            // Generate PDF
            $pdf = Pdf::loadView('pages.attendance_pb.report2', compact('items', 'tanggal', 'tanggal_akhir', 'attendance_type'));
            return $pdf->stream('attendance_pb.pdf');
        } else {
            // Query untuk laporan kehadiran
            $query = AttendancePb::select(
                'attendance_pb.id',
                'attendance_pb.status',
                'attendance_pb.created_at',
                'attendance_pb.attendance_date',
                'attendance_pb.attendance_time',
                'newcommers.id',
                'newcommers.nama_lengkap',
                'attendance_types.name'
            )
                ->join('newcommers', 'attendance_pb.id_anggota', '=', 'newcommers.id')
                ->join('attendance_types', 'attendance_pb.id_attendance_type', '=', 'attendance_types.id');

            if ($id_attendance_type) {
                $query->where('attendance_pb.id_attendance_type', $id_attendance_type);
            }

            if ($tanggal && $tanggal_akhir) {
                $query->whereBetween('attendance_pb.attendance_date', [date('Y-m-d', strtotime($tanggal)), date('Y-m-d', strtotime($tanggal_akhir))]);
            }

            if ($id_anggota) {
                $query->where('newcommers.id', $id_anggota);
            }

            $items = $query->orderBy('attendance_pb.id', 'desc')->get();

            $tanggal =  date('d F Y', strtotime($tanggal));
            $tanggal_akhir =  date('d F Y', strtotime($tanggal_akhir));
            // Generate PDF
            $pdf = Pdf::loadView('pages.attendance_pb.report', compact('items', 'tanggal', 'tanggal_akhir', 'attendance_type'));
            return $pdf->stream('attendance_pb.pdf');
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

        // Ambil data anggota yang tidak memiliki absensi dalam rentang tanggal yang ditentukan
        $items = NewCommers::whereNotIn('id', function ($query) use ($start_date, $end_date, $id_attendance_type) {
            $query->select('id_anggota')
                ->from('attendance_pb')
                ->whereBetween('attendance_pb.attendance_date', [$start_date, $end_date])
                ->where('attendance_pb.id_attendance_type', $id_attendance_type);
        })
        ->orderBy('newcommers.nama_lengkap', 'asc')
        ->get();

        // Menghitung ketidakhadiran per minggu untuk setiap anggota
        foreach ($items as $item) {
            $absence_count = 0;
            foreach ($weeks as $week) {
                // Cek apakah ada absensi pada minggu ini
                $absensi = AttendancePb::where('id_anggota', $item->id)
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

        // Format tanggal untuk tampilan
        // $tanggal =  date('d F Y', strtotime($tanggal));
        // $tanggal_akhir =  date('d F Y', strtotime($tanggal_akhir));

        // Generate PDF untuk laporan
        $pdf = Pdf::loadView('pages.attendance_pb.report_ketidakhadiran', compact('items', 'tanggal', 'tanggal_akhir', 'attendance_type', 'weeks'));
        return $pdf->stream('attendance.pdf');
    }

}
