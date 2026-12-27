<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Event;
use Illuminate\Http\Request;
use App\Models\EventRegistration;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\File;
use setasign\Fpdi\Fpdi;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Imagick\Driver;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

class EventRegistrationController extends Controller
{
    use MembatasiAkses;

    public function store(Request $request)
    {
        $this->batasiId($request, Anggota::class, 'create_event::registration', 'id_anggota');

        $validator = Validator::make($request->all(), [
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'id_anggota' => ['required', 'integer', 'exists:anggota,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email'],
            'telpon' => ['required', 'string'],
            'bidang' => ['required', 'string', 'max:255'],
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

            // kode untuk event
            // cV26gx4FYd67wymVwyGbLXmMI5KUwjjObu9ZxRstONEeDOXDhpcqMnayZ4y27NFYJmnBFeB67oEpSFhebmXtFW5ZBqEj4xA4W53F

            $uniqid = 'cV26gx4FYd67wymVwyGbLXmMI5KUwjjObu9ZxRstONEeDOXDhpcqMnayZ4y27NFYJmnBFeB67oEpSFhebmXtFW5ZBqEj4xA4W53F-';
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

            $path = public_path("storage/assets/qrcode/$uniqid.png");
            $result->saveToFile($path);

            if ($request->photo) {
                $image = $request->photo;
                $image = str_replace('data:image/png;base64,', '', $image);
                $image = str_replace(' ', '+', $image);
                $imageName = Str::random(60) . '.png';
                Storage::disk('local')->put('/public/assets/event_registrations/' . $imageName, base64_decode($image));
                $regis = [
                    'event_id' => $request->event_id,
                    'id_anggota' => $request->id_anggota,
                    'name' => $request->name,
                    'email' => $request->email,
                    'telpon' => $request->telpon,
                    'bidang' => $request->bidang,
                    'photo' => 'assets/event_registrations/' . $imageName,
                    'qrcode' => $uniqid,
                ];
            } else {
                $regis = [
                    'event_id' => $request->event_id,
                    'id_anggota' => $request->id_anggota,
                    'name' => $request->name,
                    'email' => $request->email,
                    'telpon' => $request->telpon,
                    'bidang' => $request->bidang,
                    'qrcode' => $uniqid,
                ];
            }

            $eventRegistration = EventRegistration::create($regis);
            $event = Event::findOrFail($request->event_id);

            $regis = [
                'id' => $eventRegistration->id,
                'event_id' => $request->event_id,
                'id_anggota' => $request->id_anggota,
                'name' => $request->name,
                'email' => $request->email,
                'telpon' => $request->telpon,
                'bidang' => $request->bidang,
                'qrcode' => $uniqid,
                'event' => $event
            ];

            $response = [
                'code' => '1',
                'event_registration' => $regis,
                'status' => true,
                'message' => 'success'
            ];

            /// BAGIAN KARTU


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

    function cek(Request $request)
    {
        $this->wajibIzin($request, 'view_any_event::registration', 'create_event::schedule::attendance');

        $validator = Validator::make($request->all(), [
            'qrcode' => ['required', 'string', 'max:2555']
        ]);

        if ($validator->fails()) {
            $response = [
                'code' => '2',
                'message' => $validator->errors()->first()
            ];
            return response()->json($response, 200);
        }

        try {

            $registration = EventRegistration::where('qrcode', $request->qrcode)
                ->first();

            if ($registration) {
                $response = [
                    'status' => true,
                    'event_registration' => $registration,
                ];
                return response()->json($response, 200);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid QRCode'
                ], 201);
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
                'status' => false,
                'message' => 'Failed. ' . $error
            ];
            return response()->json($response);
        }
    }

    function card(Request $request)
    {
        $event_registration = EventRegistration::findOrFail(request('id'));
        $this->wajibPemilikAtauIzin($request, $event_registration->id_anggota, 'view_any_event::registration');

        $event = Event::findOrFail($event_registration->event_id);
        $imageName = Str::slug($event_registration->name) . '.' . "jpg";

        // dd(public_path("storage/" . $event_registration->photo));
        if (is_file(public_path("storage/" . $event_registration->photo))) {
            $manager = new ImageManager(new Driver());
            $img = $manager->read(public_path("storage/" . $event_registration->photo));

            $path = public_path('pp');
            if (!File::exists($path)) {
                File::makeDirectory($path, 0755, true);
            }
            $img->toJpeg()->save(public_path('pp/' . $imageName));
        }

        $pdf = new Fpdi();

        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 14);
        $path = public_path("storage/" . $event->card_template);

        // dd($path);

        if ($event->card_template == null || !is_file($path)) {
            return response()->json(['message' => 'Template not found'], 404);
        }

        $pdf->setSourceFile($path);
        $tplId = $pdf->importPage(1);
        $pdf->useTemplate($tplId, ['adjustPageSize' => true]);

        $card_photo_size = $event->card_photo_size ?? 24;


        // dd($event);
        if (File::exists(public_path("pp/" . $imageName))) {
            $pdf->Image("pp/" . $imageName, max(0,($event->card_photo_x - 350) * 0.2645833333), max(0,($event->card_photo_y - 185) * 0.2645833333), $card_photo_size, $card_photo_size);
        }

        $card_qrcode_size = $event->card_qrcode_size ?? 24;

        if (Storage::disk('public')->exists("assets/qrcode/" . $event_registration->qrcode . ".png")) {
            $pdf->Image("storage/assets/qrcode/" . $event_registration->qrcode . ".png", max(0,($event->card_qrcode_x - 350) * 0.2645833333), max(0,($event->card_qrcode_y- 185) * 0.2645833333), $card_qrcode_size, $card_qrcode_size);
        }

        $stringLength = Str::length($event_registration->name);
        if ($stringLength < 20) {
            $pdf->SetFont('Helvetica', 'B', $event->card_font_size == "" ? 20 : $event->card_font_size);
        } else {
            $pdf->SetFont('Helvetica', 'B', $event->card_font_size == "" ? 13 : ($event->card_font_size - 3));
        }

        $event->card_font_color != "" ? $rgb = explode(',', $event->card_font_color) : $rgb = "";
        $rgb == "" ? $pdf->SetTextColor(255, 255, 255) : $pdf->SetTextColor($rgb[0] ?? 255, $rgb[1] ?? 255, $rgb[2] ?? 255);
        $pdf->SetXY(0, max(0, ($event->card_name_y - 170) * 0.2645833333));
        $pdf->Cell($pdf->GetPageWidth(), 0, Str::upper($event_registration->name), 0, 0, 'C');

        $pdf->output();
        // $pdf->output('D', Str::slug($event_registration->name).'.pdf');
    }
}
