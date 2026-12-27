<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\JadwalModel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;

class JadwalPbController extends Controller
{
    use MembatasiAkses;

    public function index(Request $request)
    {
        $user = $this->staf($request);

        try {

            if (!$user) {
                $response = [
                    'status' => true,
                    'message' => 'Belum ada jadwal kunjungan.'
                ];
                return response()->json($response, 200);
            } else {
                if (!$user->can('view_jadwal')) {
                    $response = [
                        'status' => $user->can('view_jadwal'),
                        'message' => 'User does not have the right permissions.'
                    ];
                    return response()->json($response, 200);
                }

                $items = Jadwal::select(
                    'jadwal.*',
                    'newcommers.nama_lengkap'
                )
                    ->where(function ($query) use ($request) {
                        return $request->input('query') ?
                            $query->where('newcommers.nama_lengkap', 'like', '%' . $request->input('query') . '%') : '';
                    })->join('newcommers', 'jadwal.id_pb', '=', 'newcommers.id')
                    ->with('pb', 'laporan')->orderBy('id', 'desc')
                    ->skip($request->input('start') ?? 0)
                    ->take($request->input('limit') ?? 10)
                    ->get();

                $response = [
                    'status' => true,
                    'jadwalpbs' => $items->toArray()
                ];
                return response()->json($response, 200);
            }
        } catch (QueryException $e) {
            $response = [
                'status' => true,
                'message' => $e->getMessage()
            ];
            return response()->json($response, 200);
        }
    }

    public function store(Request $request)
    {
        $this->wajibIzin($request, 'create_jadwal');

        $validator = Validator::make($request->all(), [
            'tgl_kunjungan' => ['required'],
            'id_pb' => ['required', 'integer', 'exists:newcommers,id'],
            'nm_pelayan' => ['required']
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

            $data = Jadwal::count();
            $no_jadwal = 'JAD' . 'PB' . str_pad($data, 2, '0', STR_PAD_LEFT);
            $attendance = [
                'no_jadwal' => $no_jadwal,
                'tgl_kunjungan' => date('Y-m-d', strtotime($request->tgl_kunjungan)),
                'id_pb' => $request->id_pb,
                'nm_pelayan' => $request->nm_pelayan,
                'status' => '0'
            ];

            Jadwal::create($attendance);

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
        $this->wajibIzin($request, 'update_jadwal');

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer', 'exists:jadwal,id'],
            'tgl_kunjungan' => ['required'],
            'id_pb' => ['required', 'integer', 'exists:newcommers,id'],
            'nm_pelayan' => ['required']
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

            $jadwalaj = Jadwal::findOrFail($request->id);
            $jadwalaj->tgl_kunjungan = date('Y-m-d', strtotime($request->tgl_kunjungan));
            $jadwalaj->id_pb = $request->id_pb;
            $jadwalaj->nm_pelayan = $request->nm_pelayan;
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

    public function destroy(Request $request)
    {
        $this->wajibIzin($request, 'delete_jadwal');

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer', 'exists:jadwal,id']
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

            $jadwalaj = Jadwal::findOrFail($request->id);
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
