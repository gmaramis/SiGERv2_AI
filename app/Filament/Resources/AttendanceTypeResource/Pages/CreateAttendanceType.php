<?php

namespace App\Filament\Resources\AttendanceTypeResource\Pages;

use App\Filament\Resources\AttendanceTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

class CreateAttendanceType extends CreateRecord
{
    protected static string $resource = AttendanceTypeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['qrcode'] = 'DzBQwWQkYHP7Sk5Pt3nu5OAOimFbgdDAPo40peSdCJ7nGn297dyBu1kndlskBcRkXC8HUhOOQIBimgYKKcY2DXtQp2u5beXv5BoC-' . Str::random(100);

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

        $result->saveToFile(public_path("assets/qrcode/" . $data['qrcode'] . ".png"));


        $result->saveToFile("images/$data[qrcode].png");

        // $writer->validateResult($result, $data['qrcode']);

        $data['expired'] = date('Y-m-d', strtotime(' +365 day')) . ' ' . date('H:i:s');
        return $data;
    }
}
