<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Attendance;
use App\Models\AttendanceType;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class AttendanceController extends Controller
{
    public function cetak()
    {
        // Ambil parameter dari request
        $id_attendance_type = request('id_attendance_type');
        $tanggal = request('tanggal');
        $tanggal_akhir = request('tanggal_akhir');
        $nama_lengkap = request('nama_lengkap');

        // Validasi parameter tanggal
        if (request('kehadiran') == "1") {
            if (empty($tanggal) || empty($tanggal_akhir)) {
                return response()->json(['error' => 'Pilih tanggal awal dan tanggal akhir'], 400);
            }


            // Temukan tipe kehadiran
            $attendance_type = AttendanceType::find($id_attendance_type);

            // Query untuk data anggota
            $query = Anggota::selectRaw("
            anggota.nama,
            (SELECT name FROM attendance_types WHERE id = ?) AS attendance_type,
            (SELECT COUNT(*) FROM attendances WHERE (attendance_date BETWEEN ? AND ?) AND id_anggota = anggota.id) AS amount
        ", [$id_attendance_type, $tanggal, $tanggal_akhir]);

            if (!empty($nama_lengkap)) {
                $query->where('nama', 'like', '%' . $nama_lengkap . '%');
            }

            $items = $query->orderBy('nama', 'asc')->get();

            $tanggal =  date('d F Y', strtotime($tanggal));
            $tanggal_akhir =  date('d F Y', strtotime($tanggal_akhir));

            // Generate PDF
            $pdf = Pdf::loadView('pages.attendance.report2', compact('items', 'tanggal', 'tanggal_akhir', 'attendance_type'));
            return $pdf->stream('attendance.pdf', ['Attachment' => false]);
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

            if (!empty($id_attendance_type)) {
                $query->where('attendances.id_attendance_type', $id_attendance_type);
            }

            if (!empty($tanggal) && !empty($tanggal_akhir)) {
                $query->whereBetween('attendances.attendance_date', [date('Y-m-d', strtotime($tanggal)), date('Y-m-d', strtotime($tanggal_akhir))]);
            }

            if (!empty($nama_lengkap)) {
                $query->where('anggota.nama', 'LIKE', '%' . $nama_lengkap . '%');
            }

            $items = $query->orderBy('attendances.id', 'desc')->get();

            $tanggal =  date('d F Y', strtotime($tanggal));
            $tanggal_akhir =  date('d F Y', strtotime($tanggal_akhir));
            // Generate PDF
            $pdf = Pdf::loadView('pages.attendance.report', compact('items', 'tanggal', 'tanggal_akhir', 'nama_lengkap'));
            return $pdf->stream('attendance.pdf', ['Attachment' => false]);
        }
    }
}
