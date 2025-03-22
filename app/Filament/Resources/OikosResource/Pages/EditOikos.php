<?php

namespace App\Filament\Resources\OikosResource\Pages;

use App\Filament\Resources\OikosResource;
use App\Models\Oikos;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;

class EditOikos extends EditRecord
{
    protected static string $resource = OikosResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make()
                ->before(function (DeleteAction $action, Oikos $record) {
                    // dd($action);
                    if ($record->jurnal_oikos->count() > 0) {
                        Notification::make()
                            ->title('Sumber OIKOS sedang digunakan')
                            ->body('Sumber OIKOS digunakan oleh Jurnal OIKOS')
                            ->danger()
                            ->send();

                        $action->cancel();
                    }
                }),
        ];
    }
}
