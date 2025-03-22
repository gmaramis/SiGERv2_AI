<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Http\Request;
use setasign\Fpdi\Fpdi;
use Illuminate\Support\Str;

class EventCertificateController extends Controller
{
    public function index(Request $request)
    {
        $event_registration = EventRegistration::find($request->id);
        // dd($event_registration);
        // $event = Event::find($request->event_id);
        $pdf = new Fpdi();

        // add a page
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 14);

        // set the source file
        $path = public_path("storage/" . $event_registration->event->certificate_template);

        $pdf->setSourceFile($path);

        // import page 1
        $tplId = $pdf->importPage(1);
        $pdf->useTemplate($tplId, ['adjustPageSize' => true]);

        $x = (float) $event_registration->event->cert_photo_x;
        $y = (float) $event_registration->event->cert_photo_y;

        $pdf->SetXY($x, $y);
        $pdf->Cell(0, 0, Str::upper($event_registration->nomor), 0, 0, 'L');

        $x2 = (float) $event_registration->event->cert_qrcode_x;
        $y2 = (float) $event_registration->event->cert_qrcode_y;

        $pdf->Image("storage/assets/qrcode/" . $event_registration->qrcode . ".png", $x2, $y2, 24, 24);

        $pdf->SetFont('Helvetica', 'B', 30);
        $pdf->SetTextColor(41, 39, 39);

        $y3 = (float) $event_registration->event->cert_name_y;
        $pdf->SetXY(0, $y3);
        $pdf->Cell($pdf->GetPageWidth(), 0, Str::upper($event_registration->name), 0, 0, 'C');

        // Preview PDF
        $pdf->Output('D', "certificate-" . Str::slug($event_registration->nomor) . ".pdf");
    }
}
