<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\File;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\Label\Label;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

class UserController extends Controller
{
    use MembatasiAkses;

    public function index(Request $request)
    {
        $items = User::whereHas(
            'roles',
            function ($q) {
                $q->where('name', 'Korlap');
            }
        )->get();

        $response = [
            'code' => 1,
            'message' => 'Sukses',
            'korlap' => $items->toArray()
        ];
        return response()->json($response, 200);
    }

    public function update(Request $request)
    {
        $this->batasiId($request, User::class, 'update_user');

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'exists:users,id'],
            'name' => ['required', 'string'],
            'email' => ['required', 'email']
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
            $user = User::findOrFail($request->id);

            $profile_photo_path = '';
            if ($request->photo) {
                $image = $request->photo;
                $image = str_replace('data:image/png;base64,', '', $image);
                $image = str_replace(' ', '+', $image);
                $imageName = Str::random(60) . '.png';
                $profile_photo_path = 'assets/photo/' . $imageName;
                Storage::disk('local')->put('/public/assets/photo/' . $imageName, base64_decode($image));

                $user->photo = 'assets/photo/' . $imageName;
            }

            $user->name = $request->name;
            $user->email = $request->email;
            $user->update();

            $response = [
                'code' => '1',
                'status' => true,
                'message' => 'Sukses',
                'profile_photo_path' => $profile_photo_path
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

    public function changePassword(Request $request)
    {
        $this->batasiId($request, User::class, null);

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'exists:users,id'],
            'password_lama' => ['required'],
            'password_baru' => ['required']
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
            if ($request->password_lama != $request->password_baru) {
                $response = [
                    'code' => '2',
                    'status' => false,
                    'message' => 'Password tidak sama'
                ];
                return response()->json($response, 200);
            }

            $user = User::findOrFail($request->id);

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

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:6'],
            'photo' => ['sometimes']
        ]);

        if ($validator->fails()) {
            $response = [
                'code' => '2',
                'message' => $validator->errors()->first()
            ];
            return response()->json($response, 200);
        }

        try {
            if ($request->photo) {
                $image = $request->photo;
                $image = str_replace('data:image/png;base64,', '', $image);
                $image = str_replace(' ', '+', $image);
                $imageName = Str::random(60) . '.png';
                Storage::disk('local')->put('/public/assets/photo/' . $imageName, base64_decode($image));
                $user = [
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => bcrypt($request->password),
                    'photo' => 'assets/photo/' . $imageName
                ];
            } else {
                $user = [
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => bcrypt($request->password)
                ];
            }

            User::create($user);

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

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required'],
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
            $credentials = request(['email', 'password']);
            if (!Auth::attempt($credentials)) {
                $response = [
                    'code' => '2',
                    'status' => false,
                    'message' => 'Unauthorized.'
                ];
                return response()->json($response, 200);
            }

            $user = User::with('anggota', 'anggota.RelasitoTime')
                ->where('email', $request->email)
                ->first();

            if (!Hash::check($request->password, $user->password, [])) {
                $response = [
                    'code' => '2',
                    'status' => false,
                    'message' => 'Invalid Credentials.'
                ];
                return response()->json($response, 200);
            }

            // $user->getRoleNames();

            $response = [
                'code' => '1',
                'message' => 'Sukses',
                'status' => true,
                'user' => $user->toArray(),
                'token' => $user->createToken('login', ['app'])->plainTextToken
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

    public function qrcode(Request $request)
    {
        $this->batasiId($request, User::class, 'update_user');

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'exists:users,id']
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
            $user = User::findOrFail($request->id);

            if ($user->qrcode != "" || $user->qrcode != null) {
                $response = [
                    'code' => '1',
                    'status' => true,
                    'qrcode' => $user->qrcode,
                    'message' => 'Sukses'
                ];

                return response()->json($response, 200);
            }

            $uniqid = 'sKV4H11eWucFJSaZ0GjN7ihC87a5RG1Q7GI5wVjW972C3gBrUyQlYWZ3vpNZM2qIujQD4NAkROGbA6w6Kd94a4gcZWbMdtycbb8s-';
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

            // Create generic logo
            $logo = Logo::create(public_path('assets/kairos.png'))
                ->setResizeToWidth(100);

            // Create generic label
            $label = Label::create('kairosmanado.id')
                ->setTextColor(new Color(0, 0, 0));

            $result = $writer->write($qrCode, $logo, $label);

            $result->saveToFile(public_path("assets/qrcode/$uniqid.png"));
            $dataUri = $result->getDataUri();

            if (File::exists(public_path('assets/qrcode/' . $user->qrcode))) {
                File::delete(public_path('assets/qrcode/' . $user->qrcode));
            }
            $qrcode = $uniqid . ".png";
            $user->qrcode = $qrcode;
            $user->update();

            $response = [
                'code' => '1',
                'status' => true,
                'qrcode' => $qrcode,
                'message' => 'Sukses'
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
