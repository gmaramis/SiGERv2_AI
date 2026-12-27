<?php

namespace App\Livewire;

use App\Models\AttendancePb;

/** Daftar absensi untuk pendatang baru. */
class AttendancePbIndex extends AttendanceIndex
{
    protected function recordModel(): string
    {
        return AttendancePb::class;
    }

    protected function labels(): array
    {
        return [
            'title' => 'Absensi Pendatang Baru',
            'subtitle' => 'Kelola laporan kehadiran pendatang baru.',
            'person' => 'Pendatang baru',
            'button' => 'Absen Pendatang Baru',
            'route' => 'attendance-pb',
        ];
    }
}
