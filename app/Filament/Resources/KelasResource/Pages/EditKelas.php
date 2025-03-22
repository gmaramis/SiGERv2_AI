<?php

namespace App\Filament\Resources\KelasResource\Pages;

use App\Filament\Resources\KelasResource;
use App\Models\Kelas;
use Filament\Actions;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditKelas extends EditRecord
{
    protected static string $resource = KelasResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function (DeleteAction $action, Kelas $record) {
                    if ($record->anggota->count() > 0) {
                        Notification::make()
                            ->title('Sumber Kelas sedang digunakan')
                            ->body('Sumber Kelas digunakan oleh Anggota')
                            ->danger()
                            ->send();
                        $action->cancel();
                    }
                }),
        ];
    }
}
