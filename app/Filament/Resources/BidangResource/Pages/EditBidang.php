<?php

namespace App\Filament\Resources\BidangResource\Pages;

use App\Filament\Resources\BidangResource;
use App\Models\Bidang;
use Filament\Actions;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditBidang extends EditRecord
{
    protected static string $resource = BidangResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function (DeleteAction $action, Bidang $record) {
                    if ($record->event_registrations->count() > 0) {
                        Notification::make()
                            ->title('Sumber Bidang sedang digunakan')
                            ->body('Sumber Bidang digunakan oleh Registrasi')
                            ->danger()
                            ->send();
                        $action->cancel();
                    }
                })
        ];
    }
}
