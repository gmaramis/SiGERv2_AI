<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\NCModel;
use App\Models\NewCommers;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\File;


use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

class NcController extends Controller
{
    use MembatasiAkses;

    public function index(Request $request)
    {
        $this->batasiId($request, NewCommers::class, 'view_any_new::commers');

        $items = NewCommers::where(function ($query) use ($request) {
            return $request->input('id') ?
                $query->where('id', $request->input('id')) : '';
        })->where(function ($query) use ($request) {
            return $request->input('query') ?
                $query->where('nama_lengkap', 'LIKE', '%' . $request->input('query'), '%') : '';
        })->orderBy('id', 'desc')
            ->skip($request->input('start') ?? 0)
            ->take($request->input('limit') ?? 10)
            ->get();

        $response = [
            'code' => 1,
            'message' => 'Sukses',
            'pbs' => $items->toArray()
        ];
        return response()->json($response, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tgl_datang' => ['required'],
            'tgl_lahir' => ['required'],
            'nama_lengkap' => ['required'],
            'alamat' => ['required'],
            'no_telp' => ['required', 'unique:newcommers,no_telp'],
            'pekerjaan' => ['required'],
            'is_layani' => ['required']
        ]);

        if ($validator->fails()) {
            $response = [
                'code' => '2',
                'message' => $validator->errors()->first()
            ];
            return response()->json($response, 200);
        }

        try {
            $nc = [
                'tgl_datang' => date('Y-m-d', strtotime($request->tgl_datang)),
                'nama_lengkap' => $request->nama_lengkap,
                'alamat' => $request->alamat,
                'tgl_lahir' => date('Y-m-d', strtotime($request->tgl_lahir)),
                'no_telp' => $request->no_telp,
                'pekerjaan' => $request->pekerjaan,
                'is_layani' => $request->is_layani
            ];

            NewCommers::create($nc);

            $response = [
                'code' => '1',
                'status' => 'success',
                'message' => 'success'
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

    public function update(Request $request)
    {
        $this->batasiId($request, NewCommers::class, 'update_new::commers');

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'exists:newcommers,id'],
            'nama_lengkap' => ['required'],
            'alamat' => ['required'],
            'no_telp' => ['required', 'unique:newcommers,no_telp,' . $request->id],
            'pekerjaan' => ['required']
        ]);

        if ($validator->fails()) {
            $response = [
                'code' => '2',
                'message' => $validator->errors()->first()
            ];
            return response()->json($response, 200);
        }

        try {
            $nc = NewCommers::findOrFail($request->id);
            $nc->nama_lengkap = $request->nama_lengkap;
            $nc->alamat = $request->alamat;
            $nc->no_telp = $request->no_telp;
            $nc->pekerjaan = $request->pekerjaan;
            $nc->update();

            $response = [
                'code' => '1',
                'status' => 'success',
                'message' => 'success'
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

            $nc = NewCommers::where('no_telp', $request->phone)
                ->first();

            if (!$nc) {
                $response = [
                    'code' => '2',
                    'status' => false,
                    'message' => 'User not found.'
                ];
                return response()->json($response, 200);
            }

            if (!Hash::check($request->password, $nc->password, [])) {
                $response = [
                    'code' => '2',
                    'status' => false,
                    'message' => 'Invalid Credentials.'
                ];
                return response()->json($response, 200);
            }

            $array = [
                'id' => $nc->id,
                'nama' => $nc->nama_lengkap,
                'alamat' => $nc->alamat,
                'no_telp' => $nc->no_telp,
                'pekerjaan' => $nc->pekerjaan
            ];

            $response = [
                'code' => '1',
                'message' => 'Sukses',
                'status' => true,
                'anggotas' => $array,
                'token' => $nc->createToken('login', ['app'])->plainTextToken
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
        $this->batasiId($request, NewCommers::class, 'update_new::commers');

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'exists:newcommers,id']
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
            $nc = NewCommers::findOrFail($request->id);
            if ($nc->qrcode != "" || $nc->qrcode != null) {
                $response = [
                    'code' => '1',
                    'status' => true,
                    'qrcode' => $nc->qrcode . ".png",
                    'message' => 'Sukses'
                ];

                return response()->json($response, 201);
            }

            $uniqid = 'doR5nUw5DyFTeXgVcluXBWhRPF0vYL3ZrDyU8R5WsaIrSsIWmf97ZbRwYS309ElC8wXxrd52Q8NpEDwwDgmA9ERM1BBBK2k5ClUD-';
            $uniqid .= Str::random(100);
            // dd($uniqid);
            $writer = new PngWriter();
            // Create QR code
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
            if (File::exists(public_path('assets/qrcode/' . $nc->qrcode))) {
                File::delete(public_path('assets/qrcode/' . $nc->qrcode));
            }
            $nc->qrcode = $uniqid;
            $nc->expired = date('Y-m-d') . ' ' . date('H:i:s', strtotime('+30 seconds'));
            $nc->update();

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
