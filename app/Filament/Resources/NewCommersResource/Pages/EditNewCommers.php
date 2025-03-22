<?php

namespace App\Filament\Resources\NewCommersResource\Pages;

use App\Filament\Resources\NewCommersResource;
use App\Models\NewCommers;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditNewCommers extends EditRecord
{
    protected static string $resource = NewCommersResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function (Actions\DeleteAction $action, NewCommers $record) {
                    if ($record->jadwal->count() > 0) {
                        Notification::make()
                            ->title('Sumber PB sedang digunakan')
                            ->body('Sumber PB digunakan oleh Jadwal')
                            ->danger()
                            ->send();
                        $action->cancel();
                    }

                    if ($record->attendances->count() > 0) {
                        Notification::make()
                            ->title('Sumber PB sedang digunakan')
                            ->body('Sumber PB digunakan oleh Presensi')
                            ->danger()
                            ->send();
                        $action->cancel();
                    }
                }),
        ];
    }
}
