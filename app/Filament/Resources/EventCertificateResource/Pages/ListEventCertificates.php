<?php

namespace App\Filament\Resources\EventCertificateResource\Pages;

use App\Filament\Resources\EventCertificateResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEventCertificates extends ListRecords
{
    protected static string $resource = EventCertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
