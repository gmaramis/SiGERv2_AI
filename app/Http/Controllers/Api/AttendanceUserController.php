<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AttendanceType;
use App\Models\AttendanceUser;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;

class AttendanceUserController extends Controller
{
    use MembatasiAkses;

    public function index(Request $request)
    {
        $this->batasiId($request, User::class, 'view_any_attendance::user');

        $items = AttendanceUser::selectRaw('attendance_users.*')
            ->join('users', 'attendance_users.id_user', '=', 'users.id')
            ->with('user', 'attendance_type')
            ->where(function ($query) use ($request) {
                return $request->input('id') ?
                    $query->where('id_user', $request->input('id')) : '';
            })->where(function ($query) use ($request) {
                return $request->input('query') ?
                    $query->where('users.name', 'LIKE', '%' . $request->input('query') . '%') : '';
            })->orderBy('id', 'desc')
            ->skip($request->input('start') ?? 0)
            ->take($request->input('limit') ?? 15)
            ->get();

        $response = [
            'status' => true,
            'message' => 'Sukses',
            'id_user' => $request->id,
            'attendances' => $items->toArray()
        ];
        return response()->json($response, 200);
    }

    public function store(Request $request)
    {
        $this->batasiId($request, User::class, 'create_attendance::user');

        $validator = Validator::make($request->all(), [
            'id' => ['required'],
            'kode' => ['required'],
            'status' => ['required']
        ]);

        if ($validator->fails()) {
            $error = $validator->errors()->first();
            $response = [
                'status' => false,
                'message' => $error
            ];
            return response()->json($response, 200);
        }

        if ($request->action != '2.0') {
            $response = [
                'code' => '2',
                'status' => false,
                'message' => 'Update aplikasi terlebih dahulu'
            ];
            return response()->json($response, 200);
        }

        try {

            $exp = explode('-', $request->kode);

            $userid = "";

            $cekKode = AttendanceType::where('qrcode', $request->kode)
                ->where('expired', '>=', date('Y-m-d H:i:s'))
                ->where('id', 46)
                ->first();

            if (!$cekKode) {
                $response = [
                    'code' => '2',
                    'status' => false,
                    'message' => 'Invalid/Expired QRCode.'
                ];

                return response()->json($response, 200);
            }

            $cek = AttendanceUser::where('attendance_date', date('Y-m-d'))
                ->where('id_user', $request->id)
                ->first();

            if ($cek) {
                $attendance = [
                    'id_user' => $request->id,
                    'status' => 'Present',
                    'attendance_date' => date('Y-m-d'),
                    'attendance_time' => date('H:i:s')
                ];

                AttendanceUser::create($attendance);
            } else {
                $attendance = [
                    'id_user' => $request->id,
                    'status' => 'Present',
                    'attendance_date' => date('Y-m-d'),
                    'attendance_time' => date('H:i:s')
                ];

                AttendanceUser::create($attendance);
            }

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
