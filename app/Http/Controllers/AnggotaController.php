<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class AnggotaController extends Controller
{
    public function jemaat_tetap()
    {
        $tgl_lahir = request('tgl_lahir');
        $status_nikah = request('status_nikah');
        $pend_akhir = request('pend_akhir');

        $query = Anggota::query();
        if (!empty($tgl_lahir)) {
            $query->whereMonth('tgl_lahir', $tgl_lahir);
        }
        if (!empty($status_nikah)) {
            $query->where('status_nikah', $status_nikah);
        }
        if (!empty($pend_akhir)) {
            $query->where('pend_akhir', $pend_akhir);
        }
        $items = $query->where('stat_anggota', 'Jemaat Tetap')->get();

        $pdf = Pdf::loadView('pages.anggota.report', compact('items'));
            return $pdf->stream('jemaat_tetap.pdf', ['Attachment' => false]);
    }

    public function simpatisan()
    {
        $tgl_lahir = request('tgl_lahir');
        $status_nikah = request('status_nikah');
        $pend_akhir = request('pend_akhir');

        $query = Anggota::query();
        if (!empty($tgl_lahir)) {
            $query->whereMonth('tgl_lahir', $tgl_lahir);
        }
        if (!empty($status_nikah)) {
            $query->where('status_nikah', $status_nikah);
        }
        if (!empty($pend_akhir)) {
            $query->where('pend_akhir', $pend_akhir);
        }
        $items = $query->where('stat_anggota', 'Simpatisan')->get();

        $pdf = Pdf::loadView('pages.anggota.report2', compact('items'));
            return $pdf->stream('simpatisan.pdf', ['Attachment' => false]);
    }
}
