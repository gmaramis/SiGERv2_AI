<?php

namespace App\Http\Controllers;

use App\Models\AttendancePb;
use App\Models\AttendanceType;
use App\Models\NewCommers;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class AttendancePbController extends Controller
{
    public function cetak()
    {
        $id_attendance_type = request('id_attendance_type');
        $tanggal = request('tanggal');
        $tanggal_akhir = request('tanggal_akhir');
        $nama_lengkap = request('nama_lengkap');
        $kehadiran = request('kehadiran');

        $tanggal_format_indonesia =  date('d F Y', strtotime($tanggal));
        $tanggal_format_indonesia =  date('d F Y', strtotime($tanggal));

        // dd(request()->all());

        if ($kehadiran == "1") {
            // Validasi tanggal
            if (!$tanggal || !$tanggal_akhir) {
                return response()->json(['error' => 'Pilih tanggal awal dan tanggal akhir'], 400);
            }

            // Temukan tipe kehadiran
            $attendance_type = AttendanceType::find($id_attendance_type);

            // Query berdasarkan nama_lengkap
            $query = NewCommers::selectRaw("
            newcommers.nama_lengkap,
            (SELECT name FROM attendance_types WHERE id = ?) AS attendance_type,
            (SELECT COUNT(*) FROM attendance_pb WHERE (attendance_date BETWEEN ? AND ?) AND id_anggota = newcommers.id) AS amount
        ", [$id_attendance_type, $tanggal, $tanggal_akhir]);

            if ($nama_lengkap) {
                $query->where('nama_lengkap', 'like', '%' . $nama_lengkap . '%');
            }

            $items = $query->orderBy('nama_lengkap', 'asc')->get();

            $tanggal =  date('d F Y', strtotime($tanggal));
            $tanggal_akhir =  date('d F Y', strtotime($tanggal_akhir));
            // Generate PDF
            $pdf = Pdf::loadView('pages.attendance_pb.report2', compact('items', 'tanggal', 'tanggal_akhir', 'attendance_type'));
            return $pdf->stream('attendance_pb.pdf', ['Attachment' => false]);
        } else {
            // Query untuk laporan kehadiran
            $query = AttendancePb::select(
                'attendance_pb.id',
                'attendance_pb.status',
                'attendance_pb.created_at',
                'attendance_pb.attendance_date',
                'attendance_pb.attendance_time',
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

            if ($nama_lengkap) {
                $query->where('newcommers.nama_lengkap', 'LIKE', '%' . $nama_lengkap . '%');
            }

            $items = $query->orderBy('attendance_pb.id', 'desc')->get();

            $tanggal =  date('d F Y', strtotime($tanggal));
            $tanggal_akhir =  date('d F Y', strtotime($tanggal_akhir));
            // Generate PDF
            $pdf = Pdf::loadView('pages.attendance_pb.report', compact('items', 'tanggal', 'tanggal_akhir', 'nama_lengkap'));
            return $pdf->stream('attendance_pb.pdf', ['Attachment' => false]);
        }
    }
}
