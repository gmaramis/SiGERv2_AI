<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\AttendanceType;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\File;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

class AttendanceTypeController extends Controller
{
    use MembatasiAkses;

    public function index(Request $request)
    {
        $items = AttendanceType::where(function ($query) use ($request) {
            return $request->input('id') ?
                $query->where('id', $request->input('id')) : '';
        })->where(function ($query) use ($request) {
            return $request->input('query') ?
                $query->where('name', 'LIKE', '%' . $request->input('query') . '%') : '';
        })->orderBy('id', 'desc')
            ->skip($request->input('start') ?? 0)
            ->take($request->input('limit') ?? 10)
            ->get();

        // Kode QR kehadiran hanya untuk staf, agar tidak bisa dipakai absen dari luar gereja.
        if (! $this->punyaIzin($request, 'view_any_attendance::type')) {
            $items->makeHidden('qrcode');
        }

        $response = [
            'code' => 1,
            'message' => 'Sukses',
            'attendance_types' => $items->toArray()
        ];
        return response()->json($response, 200);
    }

    public function qrcode(Request $request)
    {
        $this->wajibIzin($request, 'update_attendance::type');

        $validator = Validator::make($request->all(), [
            'id' => ['required', 'exists:attendance_types,id']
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
            $attendanceType = AttendanceType::findOrFail($request->id);

            $qrcode = "";
            $uniqid = 'DzBQwWQkYHP7Sk5Pt3nu5OAOimFbgdDAPo40peSdCJ7nGn297dyBu1kndlskBcRkXC8HUhOOQIBimgYKKcY2DXtQp2u5beXv5BoC-';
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

            //cek direktori kalau ada
            if (!File::exists(public_path('assets/qrcode'))) {
                File::makeDirectory(public_path('assets/qrcode'), $mode = 0777, true, true);
            }

            $result->saveToFile(public_path("assets/qrcode/$uniqid.png"));
            if (File::exists(public_path('assets/qrcode/' . $attendanceType->qrcode . '.png'))) {
                File::delete(public_path('assets/qrcode/' . $attendanceType->qrcode . '.png'));
            }

            $attendanceType->qrcode = $uniqid;
            $attendanceType->expired = date('Y-m-d', strtotime(' +365 day')) . ' ' . date('H:i:s');
            $attendanceType->update();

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
