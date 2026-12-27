<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\NewCommers;
use App\Models\Kunjungan;
use Illuminate\Http\Request;

class KunjunganPbController extends Controller
{
    use MembatasiAkses;

    public function index(Request $request)
    {
        $this->batasiId($request, NewCommers::class, 'view_any_kunjungan');

        $items = Kunjungan::where(function ($query) use ($request) {
            return $request->input('id') ?
                $query->where('id_pb', $request->input('id')) : '';
        })->where(function ($query) use ($request) {
            return $request->input('query') ?
                $query->where('nm_pelayan', $request->input('query')) : '';
        })->orderBy('id', 'desc')
            ->skip($request->input('start') ?? 0)
            ->take($request->input('limit') ?? 10)
            ->get();

        $response = [
            'code' => 1,
            'message' => 'Sukses',
            'kunjungan_pbs' => $items->toArray()
        ];
        return response()->json($response, 200);
    }
}
