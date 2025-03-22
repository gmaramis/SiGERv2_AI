<?php

namespace App\Filament\Resources\PernikahanResource\Pages;

use App\Filament\Resources\PernikahanResource;
use App\Models\Pernikahan;
use Filament\Actions;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditPernikahan extends EditRecord
{
    protected static string $resource = PernikahanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function (DeleteAction $action, Pernikahan $record) {
                    // dd($record->anggota()->count());
                    if ($record->anggota->count() > 0) {
                        Notification::make()
                            ->title('Sumber Keluarga sedang digunakan')
                            ->body('Sumber keluraga digunakan oleh data anak')
                            ->danger()
                            ->send();
                        $action->cancel();
                    }
                }),
        ];
    }
}
