<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kunjungan;
use App\Models\KunjunganAJ;
use Illuminate\Http\Request;

class KunjunganController extends Controller
{
    public function index(Request $request)
    {
        $items = KunjunganAJ::where(function ($query) use ($request) {
            return $request->input('id') ?
                $query->where('id_aj', $request->input('id')) : '';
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
            'kunjungans' => $items->toArray()
        ];
        return response()->json($response, 200);
    }
}
