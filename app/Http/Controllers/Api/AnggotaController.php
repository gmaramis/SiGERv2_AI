<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\File;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

class AnggotaController extends Controller
{
    use MembatasiAkses;

    public function index(Request $request)
    {
        $user = $this->staf($request);
        $arr = $user->times;
        $where = [];
        foreach ($arr as $a) {
            $where[] = $a->id;
        }

        if ($user->hasRole(['super_admin'])) {
            $items = Anggota::where(function ($query) use ($request) {
                return $request->input('query') ?
                    $query->where('nama', $request->input('query')) : '';
            })->orderBy('id', 'desc')
                ->get();
        } elseif ($user->hasRole(['Leaders']) && $user->hasRole(['Hospitality'])) {
            $items = Anggota::where('st_aktif', 1)
                ->whereIn('id_time', $where)
                ->orWhere('is_time', 'Belum')
                ->where(function ($query) use ($request) {
                    return $request->input('query') ?
                        $query->where('nama', $request->input('query')) : '';
                })->orderBy('id', 'desc')
                ->get();
        } elseif ($user->hasRole('Leaders') || $user->hasRole('Partners')) {
            $items = Anggota::where('st_aktif', 1)
                ->whereIn('id_time', $where)
                ->where(function ($query) use ($request) {
                    return $request->input('query') ?
                        $query->where('nama', $request->input('query')) : '';
                })->orderBy('id', 'desc')
                ->get();
        } elseif ($user->hasRole(['Koordinator TIME'])) {
            $items = Anggota::where('st_aktif', 1)
                ->where('is_time', 'Ya')->where(function ($query) use ($request) {
                    return $request->input('query') ?
                        $query->where('nama', $request->input('query')) : '';
                })->orderBy('id', 'desc')
                ->get();
        } elseif ($user->hasRole(['Hospitality'])) {
            $items = Anggota::where('st_aktif', 1)->where('is_time', 'Belum')
                ->where(function ($query) use ($request) {
                    return $request->input('query') ?
                        $query->where('nama', $request->input('query')) : '';
                })->orderBy('id', 'desc')
                ->get();
        } else {
            $items = [];
        }

        $response = [
            'message' => 'Sukses',
            'anggotas' => is_array($items) ? $items : $items->toArray()
        ];
        return response()->json($response, 200);
    }

    public function update(Request $request)
    {
        $this->batasiId($request, Anggota::class, 'update_anggota');

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'exists:anggota,id'],
            'nama' => ['required'],
            'alamat' => ['required'],
            'no_telp' => ['required'],
            'pekerjaan' => ['required']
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

        try {
            $anggota = Anggota::findOrFail($request->id);

            $anggota->nama = $request->nama;
            $anggota->alamat = $request->alamat;
            $anggota->no_telp = $request->no_telp;
            $anggota->pekerjaan = $request->pekerjaan;
            $anggota->update();

            $response = [
                'code' => '1',
                'status' => true,
                'message' => 'Sukses'
            ];

            return response()->json($response, 201);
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

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => ['required'],
            'password' => ['required']
        ]);

        if ($validator->fails()) {
            $response = [
                'code' => '2',
                'message' => $validator->errors()->first()
            ];
            return response()->json($response, 200);
        }

        try {

            $anggota = Anggota::with('RelasitoTime', 'pernikahan')
                ->where('no_telp', $request->phone)
                ->first();


            if (!$anggota) {
                $response = [
                    'message' => '#Invalid Credentials.',
                    'status' => false
                ];
                return response()->json($response, 200);
            }

            if (!Hash::check($request->password, $anggota->password, [])) {
                $response = [
                    'code' => '2',
                    'status' => false,
                    'message' => 'Invalid Credentials.'
                ];
                return response()->json($response, 200);
            }

            $response = [
                'code' => '1',
                'message' => 'Sukses',
                'status' => true,
                'anggota' => $anggota->toArray(),
                'token' => $anggota->createToken('login', ['app'])->plainTextToken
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

    public function changePassword(Request $request)
    {
        $this->batasiId($request, $request->user()::class, null);

        $validator = Validator::make($request->all(), [
            'password_lama' => ['required'],
            'password_baru' => ['required', 'min:6'],
            'ketik_ulang' => ['required']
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

        try {
            if ($request->ketik_ulang != $request->password_baru) {
                $response = [
                    'code' => '2',
                    'status' => false,
                    'message' => 'Password tidak sama'
                ];
                return response()->json($response, 200);
            }

            $user = $request->user();

            if (!Hash::check($request->password_lama, $user->password, [])) {
                $response = [
                    'code' => '2',
                    'status' => false,
                    'message' => 'Password lama salah.'
                ];
                return response()->json($response, 200);
            }

            $user->password = bcrypt($request->password_baru);
            $user->update();
            $this->keluarkanPerangkatLain($request);

            $response = [
                'code' => '1',
                'status' => true,
                'message' => 'Sukses'
            ];

            return response()->json($response, 201);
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

    public function qrcode(Request $request)
    {
        $this->batasiId($request, Anggota::class, 'update_anggota');

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'exists:anggota,id']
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

        try {
            $anggota = Anggota::findOrFail($request->id);

            $uniqid = '29MMAb5pFqRuGZhgIlipmN1Jcr8RMw9IL0ahOjizO2fNdkuHOCL6cVuKm96u58jtI5EZXeWiaf9pSKN4dIeIR5RttWuGFrUuqtFr-';
            $uniqid .= Str::random(100);
            $writer = new PngWriter();
            $qrCode = QrCode::create($uniqid)
                ->setEncoding(new Encoding('UTF-8'))
                ->setErrorCorrectionLevel(ErrorCorrectionLevel::Low)
                ->setSize(300)
                ->setMargin(10)
                ->setRoundBlockSizeMode(RoundBlockSizeMode::Margin)
                ->setForegroundColor(new Color(0, 0, 0))
                ->setBackgroundColor(new Color(255, 255, 255));

            $result = $writer->write($qrCode);

            $result->saveToFile(public_path("assets/qrcode/$uniqid.png"));

            if (File::exists(public_path('assets/qrcode/' . $anggota->qrcode))) {
                File::delete(public_path('assets/qrcode/' . $anggota->qrcode));
            }

            $anggota->qrcode = $uniqid;
            $anggota->expired = date('Y-m-d') . ' ' . date('H:i:s', strtotime('+30 seconds'));
            $anggota->update();

            $response = [
                'code' => '1',
                'status' => true,
                'qrcode' => $uniqid . ".png",
                'message' => 'Sukses'
            ];

            return response()->json($response, 201);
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
