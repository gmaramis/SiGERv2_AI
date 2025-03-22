<?php

namespace App\Filament\Resources\JadwalAjResource\Pages;

use App\Filament\Resources\JadwalAjResource;
use App\Models\JadwalAj;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;

class EditJadwalAj extends EditRecord
{
    protected static string $resource = JadwalAjResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function (DeleteAction $action, JadwalAj $record) {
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
