<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\JadwalAj;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;

class JadwalController extends Controller
{
    use MembatasiAkses;

    public function index(Request $request)
    {
        $user = $this->staf($request);

        try {

            if (!$user) {
                $response = [
                    // 'permissions' => $user->getAllPermissions(),
                    'status' => false,
                    'message' => 'Belum ada jadwal kunjungan.'
                ];
                return response()->json($response, 200);
            }

            if (!$user->can('view_jadwal::aj')) {
                $response = [
                    'permissions' => $user->getAllPermissions(),
                    'status' => $user->can('view_jadwal::aj'),
                    'message' => 'User does not have the right permissions.'
                ];
                return response()->json($response, 200);
            }

            $arr = $user->times;
            $where = [];
            foreach ($arr as $a) {
                $where[] = $a->id;
            }

            if ($user->hasRole(['super_admin']) || $user->hasRole(['panel_user'])) {

                $items = JadwalAj::select(
                    'jadwalaj.*',
                    'anggota.nama'
                )
                    ->join('anggota', 'jadwalaj.id_aj', '=', 'anggota.id')
                    ->where(function ($query) use ($request) {
                        return $request->input('query') ?
                            $query->where('anggota.nama', 'like', '%' . $request->input('query') . '%') : '';
                    })
                    ->with('anggota', 'anggota.RelasitoTime', 'laporan')
                    ->orderBy('id', 'desc')
                    ->skip($request->input('start') ?? 0)
                    ->take($request->input('limit') ?? 10)
                    ->get();
            } elseif ($user->hasRole(['Leaders']) && $user->hasRole(['Hospitality'])) {

                $items = JadwalAj::select(
                    'jadwalaj.*',
                    'anggota.nama'
                )
                    ->join('anggota', 'jadwalaj.id_aj', '=', 'anggota.id')
                    ->where(function ($query) use ($request) {
                        return $request->input('query') ?
                            $query->where('anggota.nama', 'like', '%' . $request->input('query') . '%') : '';
                    })
                    ->whereIn('anggota.id_time', $where)
                    ->where('anggota.is_time', 'Belum')
                    ->with('anggota', 'anggota.RelasitoTime', 'laporan')
                    ->orderBy('id', 'desc')
                    ->skip($request->input('start') ?? 0)
                    ->take($request->input('limit') ?? 10)
                    ->get();
            } elseif ($user->hasRole(['Leaders']) || $user->hasRole(['Partners'])) {

                $items = JadwalAj::select(
                    'jadwalaj.*',
                    'anggota.nama'
                )
                    ->where(function ($query) use ($request) {
                        return $request->input('query') ?
                            $query->where('anggota.nama', 'like', '%' . $request->input('query') . '%') : '';
                    })->join('anggota', 'jadwalaj.id_aj', '=', 'anggota.id')
                    ->whereIn('anggota.id_time', $where)
                    ->with('anggota', 'anggota.RelasitoTime', 'laporan')->orderBy('id', 'desc')
                    ->skip($request->input('start') ?? 0)
                    ->take($request->input('limit') ?? 10)
                    ->get();
            } elseif ($user->hasRole(['Hospitality'])) {

                $items = JadwalAj::select(
                    'jadwalaj.*',
                    'anggota.nama'
                )
                    ->where(function ($query) use ($request) {
                        return $request->input('query') ?
                            $query->where('anggota.nama', 'like', '%' . $request->input('query') . '%') : '';
                    })->join('anggota', 'jadwalaj.id_aj', '=', 'anggota.id')
                    ->where('anggota.is_time', 'Belum')
                    ->with('anggota', 'anggota.RelasitoTime', 'laporan')->orderBy('id', 'desc')
                    ->skip($request->input('start') ?? 0)
                    ->take($request->input('limit') ?? 10)
                    ->get();
            } elseif ($user->hasRole(['Koordinator TIME'])) {

                $items = JadwalAj::select(
                    'jadwalaj.*',
                    'anggota.nama'
                )
                    ->where(function ($query) use ($request) {
                        return $request->input('query') ?
                            $query->where('anggota.nama', 'like', '%' . $request->input('query') . '%') : '';
                    })->join('anggota', 'jadwalaj.id_aj', '=', 'anggota.id')
                    ->where('anggota.is_time', 'Ya')
                    ->with('anggota', 'anggota.RelasitoTime', 'laporan')->orderBy('id', 'desc')
                    ->skip($request->input('start') ?? 0)
                    ->take($request->input('limit') ?? 10)
                    ->get();
            } else {
                $items = [];
            }

            $response = [
                'status' => true,
                'message' => 'Sukses',
                'jadwals' => is_array($items) ? $items : $items->toArray()
            ];
            return response()->json($response, 200);
        } catch (\Throwable $th) {

            $response = [
                'status' => false,
                'message' => $th->getMessage()
            ];
            return response()->json($response, 200);
        }
    }

    public function store(Request $request)
    {
        $this->wajibIzin($request, 'create_jadwal::aj');

        $validator = Validator::make($request->all(), [
            'tgl_kunjungan' => ['required'],
            'id_aj' => ['required', 'integer', 'exists:anggota,id'],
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

            $data = JadwalAj::count();
            $no_jadwal = 'JAD' . 'AJ' . str_pad($data, 2, '0', STR_PAD_LEFT);
            $attendance = [
                'no_jadwal' => $no_jadwal,
                'tgl_kunjungan' => date('Y-m-d', strtotime($request->tgl_kunjungan)),
                'id_aj' => $request->id_aj,
                'nm_pelayan' => $request->nm_pelayan,
                'status' => '0'
            ];

            JadwalAj::create($attendance);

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
        $this->wajibIzin($request, 'update_jadwal::aj');

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer', 'exists:jadwalaj,id'],
            'tgl_kunjungan' => ['required'],
            'id_aj' => ['required', 'integer', 'exists:anggota,id'],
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

            $jadwalaj = JadwalAj::findOrFail($request->id);
            $jadwalaj->tgl_kunjungan = date('Y-m-d', strtotime($request->tgl_kunjungan));
            $jadwalaj->id_aj = $request->id_aj;
            $jadwalaj->nm_pelayan = $request->nm_pelayan;
            // $jadwalaj->status = '1';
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
        $this->wajibIzin($request, 'delete_jadwal::aj');

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer', 'exists:jadwalaj,id']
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

            $jadwalaj = JadwalAj::findOrFail($request->id);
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
