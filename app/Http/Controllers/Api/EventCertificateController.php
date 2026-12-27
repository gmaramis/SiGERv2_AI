<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MembatasiAkses;
use App\Http\Controllers\Controller;
use App\Models\EventRegistration;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use Illuminate\Support\Str;

class EventCertificateController extends Controller
{
    use MembatasiAkses;

    public function index(int $id): void
    {
        $eventRegistration = EventRegistration::with('event')->findOrFail($id);
        $this->wajibPemilikAtauIzin(request(), $eventRegistration->id_anggota, 'view_any_event::registration', 'view_any_event::certificate');
        $event = $eventRegistration->event;

        abort_unless($event, 404, 'Kegiatan untuk registrasi ini tidak ditemukan.');
        abort_if(
            blank($event->certificate_template),
            422,
            'Kegiatan ini belum memiliki template sertifikat. Unggah template melalui halaman edit kegiatan.'
        );

        $storage = Storage::disk('public');
        $templatePath = $event->certificate_template;
        abort_unless(
            $storage->exists($templatePath),
            404,
            'File template sertifikat tidak ditemukan. Silakan unggah ulang template di halaman edit kegiatan.'
        );

        $qrPath = 'assets/qrcode/'.$eventRegistration->qrcode.'.png';
        abort_if(
            blank($eventRegistration->qrcode) || ! $storage->exists($qrPath),
            404,
            'QR code peserta tidak ditemukan. Silakan simpan ulang data registrasi peserta.'
        );

        $pdf = new Fpdi();
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->setSourceFile($storage->path($templatePath));
        $tplId = $pdf->importPage(1);
        $pdf->useTemplate($tplId, ['adjustPageSize' => true]);

        $x = (float) $event->cert_photo_x;
        $y = (float) $event->cert_photo_y;

        $pdf->SetXY($x, $y);
        $pdf->Cell(0, 0, Str::upper($eventRegistration->nomor), 0, 0, 'L');

        $x2 = (float) $event->cert_qrcode_x;
        $y2 = (float) $event->cert_qrcode_y;
        $pdf->Image($storage->path($qrPath), $x2, $y2, 24, 24);

        $pdf->SetFont('Helvetica', 'B', 30);
        $pdf->SetTextColor(41, 39, 39);

        $y3 = (float) $event->cert_name_y;
        $pdf->SetXY(0, $y3);
        $pdf->Cell($pdf->GetPageWidth(), 0, Str::upper($eventRegistration->name), 0, 0, 'C');

        $pdf->Output('D', 'certificate-'.Str::slug($eventRegistration->nomor).'.pdf');
    }
}
