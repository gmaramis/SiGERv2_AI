<?php

namespace App\Http\Controllers;

use App\Models\Pernikahan;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class PernikahanController extends Controller
{
    public function cetak()
    {
        $tgl_nikah = request('tgl_nikah');

        $query = Pernikahan::query();
        if (!empty($tgl_nikah)) {
            $query->whereMonth('tgl_nikah', $tgl_nikah);
        }
        $items = $query->get();
        $pdf = Pdf::loadView('pages.pernikahan.report', compact('items'));
            return $pdf->stream('pernikahan.pdf', ['Attachment' => false]);
    }
}
