<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\JadwalModel;
use App\Models\Laporan;
use App\Models\LaporanModel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;

class LaporanPbController extends Controller
{
    use MembatasiAkses;

    public function index(Request $request)
    {
        $user = $this->staf($request);

        if (!$user->can('view_laporan')) {
            $response = [
                'status' => $user->can('view_laporan'),
                'message' => 'User does not have the right permissions.'
            ];
            return response()->json($response, 200);
        }

        $items = Laporan::select(
            'laporan.*',
            'newcommers.nama_lengkap'
        )
            ->where(function ($query) use ($request) {
                return $request->input('query') ?
                    $query->where('newcommers.nama_lengkap', 'like', '%' . $request->input('query') . '%') : '';
            })->join('newcommers', 'laporan.id_pb', '=', 'newcommers.id')
            ->with('RelasitoPB', 'RelasitoJadwal')->orderBy('id', 'desc')
            ->skip($request->input('start') ?? 0)
            ->take($request->input('limit') ?? 10)
            ->get();

        $response = [
            'status' => true,
            'message' => 'Sukses',
            'laporanpbs' => $items->toArray()
        ];
        return response()->json($response, 200);
    }

    public function store(Request $request)
    {
        $this->wajibIzin($request, 'create_laporan');

        $validator = Validator::make($request->all(), [
            'id_jadwal' => ['required', 'integer', 'exists:jadwal,id'],
            'tgl_kunjungan' => ['required'],
            'id_pb' => ['required', 'integer', 'exists:newcommers,id'],
            'nm_pelayan' => ['required'],
            'laporan' => ['required']
        ]);

        if ($validator->fails()) {
            $error = $validator->errors()->first();
            $response = [
                'status' => false,
                'message' => $error
            ];
            return response()->json($response, 200);
        }

        try {

            $laporan = [
                'id_jadwal' => $request->id_jadwal,
                'tgl_kunjungan' => date('Y-m-d', strtotime($request->tgl_kunjungan)),
                'id_pb' => $request->id_pb,
                'nm_pelayan' => $request->nm_pelayan,
                'laporan' => $request->laporan
            ];

            Laporan::create($laporan);

            $jadwalaj = Jadwal::findOrFail($request->id_jadwal);
            $jadwalaj->status = '1';
            $jadwalaj->update();

            $response = [
                'status' => true,
                'message' => 'Sukses.'
            ];

            return response()->json($response, 200);
        } catch (QueryException $e) {
            $error = "";
            if (is_array($e->errorInfo)) {
                foreach ($e->errorInfo as $f) {
                    $error .= $f . " ";
                }
            } else {
                $error = $e->errorInfo;
            }
            $response = [
                'code' => '2',
                'status' => false,
                'message' => 'Failed. ' . $error
            ];
            return response()->json($response);
        }
    }

    public function update(Request $request)
    {
        $this->wajibIzin($request, 'update_laporan');

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer', 'exists:laporanaj,id'],
            'id_jadwal' => ['required', 'integer', 'exists:jadwal,id'],
            'tgl_kunjungan' => ['required'],
            'id_pb' => ['required', 'integer', 'exists:newcommers,id'],
            'nm_pelayan' => ['required'],
            'laporan' => ['required']
        ]);

        if ($validator->fails()) {
            $error = $validator->errors()->first();
            $response = [
                'status' => false,
                'message' => $error
            ];
            return response()->json($response, 200);
        }

        try {

            $laporanaj = Laporan::findOrFail($request->id);
            $laporanaj->id_jadwal = $request->id_jadwal;
            $laporanaj->tgl_kunjungan = date('Y-m-d', strtotime($request->tgl_kunjungan));
            $laporanaj->id_pb = $request->id_pb;
            $laporanaj->nm_pelayan = $request->nm_pelayan;
            $laporanaj->laporan = $request->laporan;
            $laporanaj->update();

            $response = [
                'status' => true,
                'message' => 'Sukses.'
            ];

            return response()->json($response, 200);
        } catch (QueryException $e) {
            $error = "";
            if (is_array($e->errorInfo)) {
                foreach ($e->errorInfo as $f) {
                    $error .= $f . " ";
                }
            } else {
                $error = $e->errorInfo;
            }
            $response = [
                'code' => '2',
                'status' => false,
                'message' => 'Failed. ' . $error
            ];
            return response()->json($response);
        }
    }

    public function destroy(Request $request)
    {
        $this->wajibIzin($request, 'delete_laporan');

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer', 'exists:laporanaj,id']
        ]);

        if ($validator->fails()) {
            $error = $validator->errors()->first();
            $response = [
                'status' => false,
                'message' => $error
            ];
            return response()->json($response, 200);
        }

        try {

            $jadwalaj = Laporan::findOrFail($request->id);
            $jadwalaj->delete();

            $response = [
                'status' => true,
                'message' => 'Sukses.'
            ];

            return response()->json($response, 200);
        } catch (QueryException $e) {
            $error = "";
            if (is_array($e->errorInfo)) {
                foreach ($e->errorInfo as $f) {
                    $error .= $f . " ";
                }
            } else {
                $error = $e->errorInfo;
            }
            $response = [
                'code' => '2',
                'status' => false,
                'message' => 'Failed. ' . $error
            ];
            return response()->json($response);
        }
    }
}
