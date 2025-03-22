<?php

namespace App\Filament\Resources\AnggotaResource\Pages;

use App\Filament\Resources\AnggotaResource;
use App\Models\Anggota;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;

class EditAnggota extends EditRecord
{
    protected static string $resource = AnggotaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function (DeleteAction $action, Anggota $record) {
                    if ($record->jadwal_aj->count() > 0) {
                        Notification::make()
                            ->title('Sumber Jemaat sedang digunakan')
                            ->body('Sumber Jemaat digunakan oleh Jadwal')
                            ->danger()
                            ->send();

                        $action->cancel();
                    }

                    if ($record->attendances->count() > 0) {
                        Notification::make()
                            ->title('Sumber Jemaat sedang digunakan')
                            ->body('Sumber Jemaat digunakan oleh Absensi')
                            ->danger()
                            ->send();

                        $action->cancel();
                    }
                }),
        ];
    }
}
