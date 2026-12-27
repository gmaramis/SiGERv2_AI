<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\Time;
use App\Models\TimeModel;
use Illuminate\Http\Request;

class TimeController extends Controller
{
    use MembatasiAkses;

    public function index(Request $request)
    {
        // Daftar anggota di dalam TIME hanya untuk staf yang boleh melihat data jemaat.
        $relasi = $this->punyaIzin($request, 'view_any_anggota') ? ['anggota'] : [];

        $items = Time::with($relasi)->where(function ($query) use ($request) {
            return $request->input('id') ?
                $query->where('id', $request->input('id')) : '';
        })->where(function ($query) use ($request) {
            return $request->input('query') ?
                $query->where('nama_time', 'LIKE', '%' . $request->input('query'), '%') : '';
        })->orderBy('id', 'desc')
            ->skip($request->input('start') ?? 0)
            ->take($request->input('limit') ?? 10)
            ->get();

        $response = [
            'code' => 1,
            'message' => 'Sukses',
            'times' => $items->toArray()
        ];
        return response()->json($response, 200);
    }
}
