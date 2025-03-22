<?php

namespace App\Filament\Resources\BaptisanResource\Pages;

use App\Filament\Resources\BaptisanResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBaptisan extends EditRecord
{
    protected static string $resource = BaptisanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
