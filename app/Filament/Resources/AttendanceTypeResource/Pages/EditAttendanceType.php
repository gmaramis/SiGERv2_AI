<?php

namespace App\Filament\Resources\AttendanceTypeResource\Pages;

use App\Filament\Resources\AttendanceTypeResource;
use App\Models\AttendanceType;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Str;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;

class EditAttendanceType extends EditRecord
{
    protected static string $resource = AttendanceTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function (DeleteAction $action, AttendanceType $record) {
                    // dd($record);
                    if (file_exists("images/$record->qrcode.png")) {
                        unlink("images/$record->qrcode.png");
                    }

                    if ($record->attendances->count() > 0) {
                        Notification::make()
                            ->title('Sumber Jenis Absen sedang digunakan')
                            ->body('Sumber Jenis Absen digunakan oleh Absen')
                            ->danger()
                            ->send();

                        $action->cancel();
                    }
                }),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // dd($this->record->qrcode);
        $data['qrcode'] = $this->record->qrcode;
        if (!file_exists(public_path("assets/qrcode/" . $data['qrcode'] . ".png"))) {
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

            $data['expired'] = date('Y-m-d', strtotime(' +365 day')) . ' ' . date('H:i:s');
        }
        // dd($data);
        return $data;
    }
}
