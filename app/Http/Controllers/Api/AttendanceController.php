<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Attendance;
use App\Models\NewCommers;
use Illuminate\Http\Request;
use App\Models\AnggotaModel;
use App\Models\AttendancePb;
use App\Models\AttendanceType;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;

class AttendanceController extends Controller
{
    use MembatasiAkses;

    public function index(Request $request)
    {
        $this->batasiId($request, Anggota::class, 'view_any_attendance');

        $items = Attendance::with('anggota', 'attendance_type')
            ->where(function ($query) use ($request) {
                return $request->input('id') ?
                    $query->where('id_anggota', $request->input('id')) : '';
            })->where(function ($query) use ($request) {
                return $request->input('query') ?
                    $query->where('attendance_date', 'LIKE', '%' . $request->input('query') . '%') : '';
            })->orderBy('id', 'desc')
            ->skip($request->input('start') ?? 0)
            ->take($request->input('limit') ?? 15)
            ->get();

        $response = [
            'code' => 1,
            'message' => 'Sukses',
            'id_anggota' => $request->id,
            'attendances' => $items->toArray()
        ];
        return response()->json($response, 200);
    }

    public function store(Request $request)
    {
        if (! $this->punyaIzin($request, 'create_attendance')) {
            // Jemaat dan pendatang baru hanya boleh mencatat kehadirannya sendiri.
            $akun = $request->user();
            $jemaat = $request->status == 'member';
            $this->batasiId($request, $jemaat ? Anggota::class : NewCommers::class, null);
        
            $kodePendatangBaru = str_starts_with((string) $request->kode, 'doR5nUw5DyFTeXgVcluXBWhRPF0vYL3ZrDyU8R5WsaIrSsIWmf97ZbRwYS309ElC8wXxrd52Q8NpEDwwDgmA9ERM1BBBK2k5ClUD-');
            abort_if($kodePendatangBaru && ($jemaat || $akun->qrcode !== $request->kode), 403, 'Anda hanya dapat mengakses data milik sendiri.');
        }

        $validator = Validator::make($request->all(), [
            'id' => ['required'],
            'id_attendance_type' => ['required', 'exists:attendance_types,id'],
            'kode' => ['required'],
            'status' => ['required']
        ]);

        if ($validator->fails()) {
            $error = $validator->errors()->first();
            $response = [
                'code' => '2',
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

            if ($exp[0] == 'DzBQwWQkYHP7Sk5Pt3nu5OAOimFbgdDAPo40peSdCJ7nGn297dyBu1kndlskBcRkXC8HUhOOQIBimgYKKcY2DXtQp2u5beXv5BoC') {
                //ATTENDANCE
                $userid = $request->id;

                $cekKode = AttendanceType::where('qrcode', $request->kode)
                    ->where('expired', '>=', date('Y-m-d H:i:s'))
                    ->first();

                if (!$cekKode) {
                    $response = [
                        'code' => '2',
                        'status' => false,
                        'message' => 'Invalid/Expired QRCode.'
                    ];

                    return response()->json($response, 200);
                }

                if ($cekKode->id != $request->id_attendance_type) {
                    $response = [
                        'code' => '2',
                        'status' => false,
                        'message' => 'Invalid/Expired QRCode.'
                    ];

                    return response()->json($response, 200);
                }

                // anggota jemaat / member
                if ($request->status == 'member') {
                    $cek = Attendance::where('attendance_date', date('Y-m-d'))
                        ->where('id_anggota', $userid)
                        ->where('id_attendance_type', $request->id_attendance_type)
                        ->count();

                    if ($cek == 0) {
                        $attendance = [
                            'id_anggota' => $userid,
                            'id_attendance_type' => $request->id_attendance_type,
                            'status' => 'Present',
                            'attendance_date' => date('Y-m-d'),
                            'attendance_time' => date('H:i:s')
                        ];
                        Attendance::create($attendance);
                        $response = [
                            'code' => '1',
                            'status' => true,
                            'message' => 'success'
                        ];
                        return response()->json($response, 200);
                    } else {
                        $response = [
                            'code' => '2',
                            'status' => false,
                            'message' => 'Present'
                        ];

                        return response()->json($response, 200);
                    }
                }
                // pendatang baru
                else {
                    $cek = AttendancePb::where('attendance_date', date('Y-m-d'))
                        ->where('id_anggota', $userid)
                        ->where('id_attendance_type', $request->id_attendance_type)
                        ->count();

                    if ($cek == 0) {
                        $attendance = [
                            'id_anggota' => $userid,
                            'id_attendance_type' => $request->id_attendance_type,
                            'status' => 'Present',
                            'attendance_date' => date('Y-m-d'),
                            'attendance_time' => date('H:i:s')
                        ];
                        AttendancePb::create($attendance);
                        $response = [
                            'code' => '1',
                            'status' => true,
                            'message' => 'success'
                        ];
                        return response()->json($response, 200);
                    } else {
                        $response = [
                            'code' => '2',
                            'status' => false,
                            'message' => 'Present'
                        ];

                        return response()->json($response, 200);
                    }
                }
            }
            // ini absen qrcode anggota, jadi scan qrcode dari hp anggota jemaat
            else if ($exp[0] == '29MMAb5pFqRuGZhgIlipmN1Jcr8RMw9IL0ahOjizO2fNdkuHOCL6cVuKm96u58jtI5EZXeWiaf9pSKN4dIeIR5RttWuGFrUuqtFr') {
                //  MEMBER

                $cekType = AttendanceType::where('id', $request->id_attendance_type)
                    ->where('expired', '>=', date('Y-m-d H:i:s'))
                    ->first();

                if (!$cekType) {
                    $response = [
                        'code' => '2',
                        'status' => false,
                        'message' => 'Invalid/Expired QRCode.'
                    ];

                    return response()->json($response, 200);
                }

                $anggota = Anggota::where('qrcode', $request->kode)->first();

                if ($anggota) {
                    if ($request->id == $anggota->id) {
                        $userid = $request->id;

                        $cek = Attendance::where('attendance_date', date('Y-m-d'))
                            ->where('id_anggota', $userid)
                            ->where('id_attendance_type', $request->id_attendance_type)
                            ->first();

                        if (!$cek) {
                            $attendance = [
                                'id_anggota' => $userid,
                                'id_attendance_type' => $request->id_attendance_type,
                                'status' => 'Present',
                                'attendance_date' => date('Y-m-d'),
                                'attendance_time' => date('H:i:s')
                            ];
                            Attendance::create($attendance);
                            $response = [
                                'code' => '1',
                                'status' => true,
                                'message' => 'success'
                            ];
                            return response()->json($response, 200);
                        } else {
                            $response = [
                                'code' => '2',
                                'status' => false,
                                'message' => 'Present'
                            ];

                            return response()->json($response, 200);
                        }
                    } else {
                        $response = [
                            'code' => '2',
                            'status' => false,
                            'message' => 'Invalid QRCode'
                        ];

                        return response()->json($response, 200);
                    }
                } else {
                    $response = [
                        'code' => '2',
                        'status' => false,
                        'message' => 'Invalid QRCode'
                    ];
                    return response()->json($response, 200);
                }
            }
            // ini absen scan qrcode pa pendatang baru p hp
            else if ($exp[0] == 'doR5nUw5DyFTeXgVcluXBWhRPF0vYL3ZrDyU8R5WsaIrSsIWmf97ZbRwYS309ElC8wXxrd52Q8NpEDwwDgmA9ERM1BBBK2k5ClUD') {
                // NEWCOMMERS

                $cekType = AttendanceType::where('id', $request->id_attendance_type)
                    ->where('expired', '>=', date('Y-m-d H:i:s'))
                    ->first();

                if (!$cekType) {
                    $response = [
                        'code' => '2',
                        'status' => false,
                        'message' => 'Invalid/Expired QRCode.'
                    ];

                    return response()->json($response, 200);
                }

                $cekKode = NewCommers::where('qrcode', $request->kode)
                    ->first();

                if (!$cekKode) {
                    $response = [
                        'code' => '2',
                        'status' => false,
                        'message' => 'Invalid QRCode. ' . $request->kode
                    ];
                    return response()->json($response, 200);
                }

                $cek = AttendancePb::where('attendance_date', date('Y-m-d'))
                    ->where('id_anggota', $cekKode->id)
                    ->where('id_attendance_type', $request->id_attendance_type)
                    ->first();

                if ($cek) {
                    $response = [
                        'code' => '2',
                        'status' => false,
                        'message' => 'Present'
                    ];
                    return response()->json($response, 200);
                }

                $attendance = [
                    'id_anggota' => $cekKode->id,
                    'id_attendance_type' => $request->id_attendance_type,
                    'status' => 'Present',
                    'attendance_date' => date('Y-m-d'),
                    'attendance_time' => date('H:i:s')
                ];

                AttendancePb::create($attendance);

                $response = [
                    'code' => '1',
                    'status' => true,
                    'message' => 'success'
                ];
                return response()->json($response, 200);
            }
            // selain yang diatas
            else {
                $response = [
                    'code' => '2',
                    'status' => false,
                    'message' => 'Unautorized'
                ];
                return response()->json($response, 200);
            }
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

    public function statistik(Request $request)
    {
        $this->batasiId($request, Anggota::class, 'view_any_attendance');

        $id = $request->id ?? null;
        $items = Attendance::selectRaw('count(*) as count, attendances.id_attendance_type, attendance_types.name')
            ->join('attendance_types', 'attendances.id_attendance_type', '=', 'attendance_types.id')
            ->where('attendances.id_anggota', $id)
            ->whereMonth('attendances.created_at', date('m'))
            ->groupBy('attendances.id_attendance_type')
            ->get();
        $arr = [];

        foreach ($items as $item) {
            if ($item->id_attendance_type == 46)
                $rating = 20 / $item->count;
            else
                $rating = 4 / $item->count;

            $arr[] = [
                'count' => $rating,
                'name' => $item->name,
            ];
        }

        $response = [
            'status' => true,
            'statistik' => $arr
        ];
        return response()->json($response, 200);
    }
}
