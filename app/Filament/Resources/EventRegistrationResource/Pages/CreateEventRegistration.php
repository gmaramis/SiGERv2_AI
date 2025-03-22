<?php

namespace App\Filament\Resources\EventRegistrationResource\Pages;

use App\Filament\Resources\EventRegistrationResource;
use Illuminate\Support\str;
use Filament\Resources\Pages\CreateRecord;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

use Illuminate\Support\Facades\File;

class CreateEventRegistration extends CreateRecord
{
    protected static string $resource = EventRegistrationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['qrcode'] = 'cV26gx4FYd67wymVwyGbLXmMI5KUwjjObu9ZxRstONEeDOXDhpcqMnayZ4y27NFYJmnBFeB67oEpSFhebmXtFW5ZBqEj4xA4W53F-' . Str::random(100);

        $writer = new PngWriter();

        $qrCode = QrCode::create($data['qrcode'])
            ->setEncoding(new Encoding('UTF-8'))
            ->setErrorCorrectionLevel(ErrorCorrectionLevel::Low)
            ->setSize(300)
            ->setMargin(10)
            ->setRoundBlockSizeMode(RoundBlockSizeMode::Margin)
            ->setForegroundColor(new Color(0, 0, 0))
            ->setBackgroundColor(new Color(255, 255, 255));

        $result = $writer->write($qrCode);

        // Path yang ingin dibuat
        $directory = public_path("storage/assets/qrcode");

        // Cek apakah direktori sudah ada
        if (!File::exists($directory)) {
            // Buat direktori jika belum ada
            File::makeDirectory($directory, $mode = 0777, true, true);
        }


        $path = public_path("storage/assets/qrcode/" . $data['qrcode'] . ".png");
        $result->saveToFile($path);
        return $data;
    }
}
