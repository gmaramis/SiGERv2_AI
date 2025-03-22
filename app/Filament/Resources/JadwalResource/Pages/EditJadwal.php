<?php

namespace App\Filament\Resources\JadwalResource\Pages;

use App\Filament\Resources\JadwalResource;
use App\Models\Jadwal;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;

class EditJadwal extends EditRecord
{
    protected static string $resource = JadwalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function (DeleteAction $action, Jadwal $record) {
                    if ($record->laporan->count() > 0 || $record->status !== '0') {
                        Notification::make()
                            ->title('Sumber Jadwal sedang digunakan/sudah terlaksana')
                            ->body('Sumber Jadwal digunakan oleh Laporan/sudah terlaksana')
                            ->danger()
                            ->send();

                        $action->cancel();
                    }
                }),
        ];
    }
}
