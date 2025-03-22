<?php

namespace App\Http\Controllers;

use App\Models\NewCommers;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class PendatangBaruController extends Controller
{
    public function cetak()
    {
        $tgl_lahir = request('tgl_lahir');
        $is_layani = request('is_layani');

        $query = NewCommers::query();
        if (!empty($tgl_lahir)) {
            $query->whereMonth('tgl_lahir', $tgl_lahir);
        }
        if (!empty($is_layani)) {
            $query->where('is_layani', $is_layani);
        }
        $items = $query->get();
        $pdf = Pdf::loadView('pages.pendatang_baru.report', compact('items'));
            return $pdf->stream('pendatang_baru.pdf', ['Attachment' => false]);
    }
}
