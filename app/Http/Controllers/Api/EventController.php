<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use setasign\Fpdi\Fpdi;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Imagick\Driver;
use Illuminate\Support\Facades\File;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

class EventController extends Controller
{
    use MembatasiAkses;

    public function index(Request $request)
    {
        $items = Event::where(function ($query) use ($request) {
            return $request->input('id') ?
                $query->where('id', $request->input('id')) : '';
        })->where(function ($query) use ($request) {
            return $request->input('query') ?
                $query->where('event_title', $request->input('query')) : '';
        })->orderBy('id', 'desc')
            ->skip($request->input('start') ?? 0)
            ->take($request->input('limit') ?? 10)
            ->get();

        $response = [
            'code' => 1,
            'message' => 'Sukses',
            'events' => $items->toArray()
        ];
        return response()->json($response, 200);
    }

    public function settingCard(Request $request)
    {
        $this->wajibIzin($request, 'update_event');

        try {
            $id = $request->input('id');

            $event = Event::find($id);

            $halaman_tt = $request->input('halaman_tt');
            $posisi_x = $request->input('posisi_x');
            $posisi_y = $request->input('posisi_y');

            $halaman_no = $request->input('halaman_no');
            $posisi_x2 = $request->input('posisi_x2');
            $posisi_y2 = $request->input('posisi_y2');

            $halaman_tt3 = $request->input('halaman_tt3');
            $posisi_x3 = $request->input('posisi_x3');
            $posisi_y3 = $request->input('posisi_y3');

            $halaman_qr = $request->input('halaman_qr');
            $posisi_x4 = $request->input('posisi_x4');
            $posisi_y4 = $request->input('posisi_y4');

            if ($posisi_x2 && $posisi_y2) {
                $event->card_name_x = $posisi_x2;
                $event->card_name_y = $posisi_y2;
            }
            
            if ($posisi_x4 && $posisi_y4) {
                $event->card_qrcode_x = $posisi_x4;
                $event->card_qrcode_y = $posisi_y4;
            }
            
            if ($posisi_x && $posisi_y) {
                $event->card_photo_x = $posisi_x;
                $event->card_photo_y = $posisi_y;
            }

            $event->update();

            return response()->json([
                'status' => true,
                'message' => 'Data berhasil disimpan'
            ], 201);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }

    function preview(Request $request)
    {
        $this->wajibIzin($request, 'view_any_event');

        $event = Event::findOrFail(request('id'));
        // $event = Event::findOrFail($event_registration->event_id);
        // $imageName = Str::slug($event_registration->name) . '.' . "jpg";

        // dd(public_path("storage/" . $event_registration->photo));
        if (is_file(public_path("images/logo.png"))) {
            $manager = new ImageManager(new Driver());
            $img = $manager->read(public_path("images/logo.png"));

            $path = public_path('images');
            if (!File::exists($path)) {
                File::makeDirectory($path, 0755, true);
            }
            $img->toJpeg()->save(public_path('images/logo.jpg'));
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

        if (File::exists(public_path("images/logo.jpg"))) {
            $pdf->Image("images/logo.jpg", max(0,($event->card_photo_x - 350) * 0.2645833333),  max(0,($event->card_photo_y - 185) * 0.2645833333), $card_photo_size, $card_photo_size);
        }

        if (is_file(public_path("images/DzBQwWQkYHP7Sk5Pt3nu5OAOimFbgdDAPo40peSdCJ7nGn297dyBu1kndlskBcRkXC8HUhOOQIBimgYKKcY2DXtQp2u5beXv5BoC-2CZjCI9Urqj53t0yuBCTBt1WZCO9pqtq6ooPUoHn0Ci9gpAG4XbpMF3AZIkt8G1sJHcIeTsCDlUanZuqT7L09V3B303CcIHhcqBu.png"))) {
            $manager = new ImageManager(new Driver());
            $img = $manager->read(public_path("images/DzBQwWQkYHP7Sk5Pt3nu5OAOimFbgdDAPo40peSdCJ7nGn297dyBu1kndlskBcRkXC8HUhOOQIBimgYKKcY2DXtQp2u5beXv5BoC-2CZjCI9Urqj53t0yuBCTBt1WZCO9pqtq6ooPUoHn0Ci9gpAG4XbpMF3AZIkt8G1sJHcIeTsCDlUanZuqT7L09V3B303CcIHhcqBu.png"));

            $path = public_path('images');
            if (!File::exists($path)) {
                File::makeDirectory($path, 0755, true);
            }
            $img->toJpeg()->save(public_path('images/DzBQwWQkYHP7Sk5Pt3nu5OAOimFbgdDAPo40peSdCJ7nGn297dyBu1kndlskBcRkXC8HUhOOQIBimgYKKcY2DXtQp2u5beXv5BoC-2CZjCI9Urqj53t0yuBCTBt1WZCO9pqtq6ooPUoHn0Ci9gpAG4XbpMF3AZIkt8G1sJHcIeTsCDlUanZuqT7L09V3B303CcIHhcqBu.jpg'));
        }

        $card_qrcode_size = $event->card_qrcode_size ?? 24;

        if (File::exists(public_path("images/DzBQwWQkYHP7Sk5Pt3nu5OAOimFbgdDAPo40peSdCJ7nGn297dyBu1kndlskBcRkXC8HUhOOQIBimgYKKcY2DXtQp2u5beXv5BoC-2CZjCI9Urqj53t0yuBCTBt1WZCO9pqtq6ooPUoHn0Ci9gpAG4XbpMF3AZIkt8G1sJHcIeTsCDlUanZuqT7L09V3B303CcIHhcqBu.jpg"))) {
            $pdf->Image("images/DzBQwWQkYHP7Sk5Pt3nu5OAOimFbgdDAPo40peSdCJ7nGn297dyBu1kndlskBcRkXC8HUhOOQIBimgYKKcY2DXtQp2u5beXv5BoC-2CZjCI9Urqj53t0yuBCTBt1WZCO9pqtq6ooPUoHn0Ci9gpAG4XbpMF3AZIkt8G1sJHcIeTsCDlUanZuqT7L09V3B303CcIHhcqBu.jpg", max(0,($event->card_qrcode_x - 350) * 0.2645833333), max(0,($event->card_qrcode_y - 185) * 0.2645833333), $card_qrcode_size, $card_qrcode_size);
        }

        $stringLength = Str::length("NAMA LENGKAP PESERTA KEGIATAN");
        if ($stringLength < 20) {
            $pdf->SetFont('Helvetica', 'B', $event->card_font_size == "" ? 20 : $event->card_font_size);
        } else {
            $pdf->SetFont('Helvetica', 'B', $event->card_font_size == "" ? 13 : ($event->card_font_size - 3));
        }

        // dd(max(0, ($event->card_name_x - 354) * 0.2645833333),
    // max(0, ($event->card_name_y - 170) * 0.2645833333));
        $event->card_font_color != "" ? $rgb = explode(',', $event->card_font_color) : $rgb = "";
        $rgb == "" ? $pdf->SetTextColor(255, 255, 255) : $pdf->SetTextColor($rgb[0] ?? 255, $rgb[1] ?? 255, $rgb[2] ?? 255);
        $pdf->SetXY(0,max(0, ($event->card_name_y - 170) * 0.2645833333));
        $pdf->Cell($pdf->GetPageWidth(), 0, Str::upper('NAMA LENGKAP PESERTA KEGIATAN'), 0, 0, 'C');

        $pdf->output();
        // $pdf->output('D', 'event_registration_card.pdf');
    }
}
