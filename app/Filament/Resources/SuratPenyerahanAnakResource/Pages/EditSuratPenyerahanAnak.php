<?php

namespace App\Filament\Resources\SuratPenyerahanAnakResource\Pages;

use App\Filament\Resources\SuratPenyerahanAnakResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSuratPenyerahanAnak extends EditRecord
{
    protected static string $resource = SuratPenyerahanAnakResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
