<?php

namespace App\Livewire;

use App\Models\AttendancePb;
use App\Models\NewCommers;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/** Layar Absen Ibadah untuk pendatang baru. */
class AttendancePbEntry extends AttendanceEntry
{
    protected function recordModel(): string
    {
        return AttendancePb::class;
    }

    protected function personModel(): string
    {
        return NewCommers::class;
    }

    protected function personRelations(): array
    {
        return [];
    }

    protected function labels(): array
    {
        return [
            'title' => 'Absen Pendatang Baru',
            'subtitle' => 'Pilih ibadahnya sekali, lalu catat pendatang baru satu per satu.',
            'indexRoute' => 'attendance-pb.index',
        ];
    }

    protected function personInfo(Model $person): string
    {
        if ($person->converted_anggota_id !== null) {
            return 'Sudah menjadi Simpatisan';
        }

        return $person->tgl_datang
            ? 'Datang '.CarbonImmutable::parse($person->tgl_datang)->locale('id')->translatedFormat('j F Y')
            : 'Pendatang Baru';
    }

    /** Yang sudah naik status punya data jemaat sendiri, jadi absennya dicatat di sana. */
    protected function blockedReason(Model $person): ?string
    {
        return $person->converted_anggota_id !== null
            ? 'sudah menjadi Simpatisan, catat di Absensi Jemaat'
            : null;
    }
}
