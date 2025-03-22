<?php

namespace App\Filament\Resources\EventCertificateResource\Pages;

use App\Filament\Resources\EventCertificateResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;

class CreateEventCertificate extends CreateRecord
{
    protected static string $resource = EventCertificateResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        Arr::forget($data, 'event_id');
        return $data;
    }
}
