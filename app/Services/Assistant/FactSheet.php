<?php

namespace App\Services\Assistant;

/**
 * Mengubah konteks ringkasan menjadi daftar fakta berbahasa Indonesia.
 *
 * Model bahasa kecil lebih akurat bila diberi kalimat fakta bernomor
 * daripada JSON mentah, dan tidak tergoda menyebut nama field teknis.
 */
class FactSheet
{
    /**
     * @param  array<string, mixed>  $context
     */
    public static function build(array $context): string
    {
        $access = $context['access'] ?? [];
        $sections = [];

        $general = [];
        if (! empty($context['today'])) {
            $general[] = 'Hari ini adalah '.$context['today'].'.';
        }
        if (! empty($context['scope'])) {
            $general[] = 'Cakupan data untuk akun ini: '.$context['scope'].'.';
        }
        if ($access['is_super_admin'] ?? false) {
            $general[] = 'Akun ini adalah Super Admin dan dapat melihat semua data.';
        }
        $general[] = 'Hak akses akun: '.self::accessSentence($access).'.';
        if (! empty($context['accessible_pages'])) {
            $general[] = 'Menu yang dapat dibuka: '.collect($context['accessible_pages'])
                ->map(fn (array $page): string => $page['name'].' ('.$page['path'].')')
                ->implode(', ').'.';
        }
        $sections['UMUM'] = $general;

        if (isset($context['members'])) {
            $lines = [
                'Total anggota terdata: '.self::n($context['members']['total']).' orang.',
            ];
            if (isset($context['members']['active'])) {
                $lines[] = 'Anggota aktif (semua status digabung): '.self::n($context['members']['active']).' orang.';
            }
            // Label tegas: jumlah per status mencakup anggota aktif DAN tidak aktif.
            foreach ($context['members']['by_status'] ?? [] as $status => $total) {
                $lines[] = 'Anggota dengan status '.($status !== '' ? $status : 'tanpa status').' (aktif dan tidak aktif): '.self::n($total).' orang.';
            }
            foreach ($context['members']['active_by_status'] ?? [] as $status => $total) {
                $lines[] = ($status !== '' ? $status : 'Tanpa status').' yang aktif: '.self::n($total).' orang.';
            }
            // Ringkasan profil: satu atribut per baris, tanpa tabulasi silang; "<5" = disamarkan.
            if (! empty($context['members']['profile'])) {
                foreach (ProfileAggregates::DIMENSIONS as $dimension => $label) {
                    $groups = $context['members']['profile'][$dimension] ?? [];
                    if ($groups !== []) {
                        $lines[] = $label.' (semua anggota terdata): '.collect($groups)
                            ->map(fn (int|string $n, string $group): string => $group.' '.(is_int($n) ? self::n($n) : $n).' orang')
                            ->implode('; ').'.';
                    }
                }
                $lines[] = 'Keterangan: "<5" berarti kurang dari 5 orang dan disamarkan untuk melindungi privasi; jumlah pastinya tidak tersedia.';
            }
            $sections['DATA JEMAAT'] = $lines;
        } elseif (array_key_exists('member_data', $access)) {
            $sections['DATA JEMAAT'] = ['Tidak tersedia: akun ini tidak memiliki izin melihat data jemaat.'];
        }

        if (isset($context['attendance'])) {
            $a = $context['attendance'];
            $lines = ['Catatan: angka kehadiran di bawah adalah jumlah CATATAN hadir, bukan jumlah orang, kecuali disebut "orang berbeda".'];
            foreach ([7, 30, 90, 180] as $days) {
                if (isset($a['present_'.$days.'_days'])) {
                    $lines[] = 'Catatan hadir dalam '.$days.' hari terakhir: '.self::n($a['present_'.$days.'_days']).'.';
                }
            }
            if (isset($a['unique_attendees_30_days'])) {
                $lines[] = 'Jumlah orang berbeda yang hadir dalam 30 hari terakhir: '.self::n($a['unique_attendees_30_days']).' orang.';
            }
            if (isset($a['this_week'])) {
                $lines[] = 'Catatan hadir minggu ini (sejak Senin): '.self::n($a['this_week']).'.';
            }
            if (isset($a['last_week'])) {
                $lines[] = 'Catatan hadir minggu lalu (Senin–Minggu): '.self::n($a['last_week']).'.';
            }
            $sections['KEHADIRAN'] = $lines;
        } elseif (array_key_exists('attendance_data', $access)) {
            $sections['KEHADIRAN'] = ['Tidak tersedia: akun ini tidak memiliki izin melihat data absensi.'];
        }

        if (! empty($context['growth_by_month'])) {
            $sections['PERTUMBUHAN 6 BULAN TERAKHIR'] = collect($context['growth_by_month'])
                ->map(fn (array $month): string => $month['month'].': '.self::n($month['new_members']).' anggota baru didata, '.self::n($month['unique_attendees']).' orang berbeda hadir.')
                ->all();
        }

        if (isset($context['classes'])) {
            $lines = collect($context['classes'])
                ->map(fn (array $class): string => 'Kelas '.$class['name'].': '.self::n($class['members']).' anggota, '.self::n($class['present_30_days']).' anggota hadir dalam 30 hari terakhir'.(($class['most_active'] ?? false) ? ' (kelas paling aktif)' : '').'.')
                ->all();
            if (! collect($context['classes'])->contains(fn (array $class): bool => (bool) ($class['most_active'] ?? false))) {
                $lines[] = 'Tidak ada kelas dengan anggota yang tercatat hadir dalam 30 hari terakhir.';
            }
            $sections['KELAS'] = $lines ?: ['Belum ada data kelas.'];
        }

        if (isset($context['newcomers'])) {
            $n = $context['newcomers'];
            $sections['PENDATANG BARU'] = [
                'Pendatang baru bulan ini: '.self::n($n['this_month']).' orang.',
                'Pendatang baru bulan lalu: '.self::n($n['last_month']).' orang.',
                'Total pendatang baru terdata: '.self::n($n['total']).' orang.',
                'Pendatang baru yang sudah naik menjadi simpatisan: '.self::n($n['converted_to_simpatisan']).' orang.',
            ];
        }

        if (array_key_exists('upcoming_events', $context)) {
            $sections['KEGIATAN 30 HARI KE DEPAN'] = $context['upcoming_events'] === []
                ? ['Tidak ada kegiatan terjadwal dalam 30 hari ke depan.']
                : collect($context['upcoming_events'])->map(fn (array $event): string => self::eventSentence($event))->all();
        }

        if (array_key_exists('birthdays_next_7_days', $context)) {
            $sections['ULANG TAHUN 7 HARI KE DEPAN'] = $context['birthdays_next_7_days'] === []
                ? ['Tidak ada jemaat yang berulang tahun dalam 7 hari ke depan.']
                : collect($context['birthdays_next_7_days'])->map(fn (array $row): string => $row['name'].' – '.$row['date'].'.')->all();
        }

        // Versi tanpa nama (minimisasi data untuk model cloud): hanya jumlah.
        if (isset($context['birthdays_next_7_days_count'])) {
            $sections['ULANG TAHUN 7 HARI KE DEPAN'] = ['Jumlah jemaat yang berulang tahun dalam 7 hari ke depan: '.self::n($context['birthdays_next_7_days_count']).' orang. Nama tidak disertakan di ringkasan ini; lihat menu Data jemaat.'];
        }
        if (isset($context['visit_recommendations_count'])) {
            $sections['REKOMENDASI KUNJUNGAN'] = ['Jumlah jemaat yang memenuhi kriteria rekomendasi kunjungan: '.self::n($context['visit_recommendations_count']).' orang. Nama tidak disertakan di ringkasan ini; tanyakan "siapa jemaat yang perlu dikunjungi?".'];
        }

        if (array_key_exists('visit_recommendations', $context)) {
            $sections['REKOMENDASI KUNJUNGAN'] = $context['visit_recommendations'] === []
                ? ['Tidak ada jemaat yang memenuhi kriteria rekomendasi kunjungan saat ini.']
                : collect($context['visit_recommendations'])->map(fn (array $row): string => $row['name'].': '.self::n($row['absences']).' kali tidak hadir, terakhir '.$row['last_absence'].'.')->all();
        }

        if (! empty($context['rules'])) {
            $sections['ATURAN SISTEM'] = array_values(array_filter([
                isset($context['rules']['pendatang_to_simpatisan']) ? 'Pendatang Baru menjadi Simpatisan: '.$context['rules']['pendatang_to_simpatisan'] : null,
                isset($context['rules']['simpatisan_to_jemaat_tetap']) ? 'Simpatisan menjadi Jemaat Tetap: '.$context['rules']['simpatisan_to_jemaat_tetap'] : null,
                isset($context['rules']['visit_recommendation']) ? 'Rekomendasi kunjungan: '.$context['rules']['visit_recommendation'] : null,
                $context['rules']['schedule'] ?? null,
            ]));
        }

        return collect($sections)
            ->filter()
            ->map(fn (array $lines, string $title): string => '## '.$title."\n".collect($lines)->map(fn (string $line): string => '- '.$line)->implode("\n"))
            ->implode("\n\n");
    }

    /**
     * @param  array<string, mixed>  $access
     */
    public static function accessSentence(array $access): string
    {
        $labels = [
            'member_data' => 'data jemaat',
            'attendance_data' => 'data absensi',
            'class_data' => 'data kelas',
            'visit_recommendations' => 'rekomendasi kunjungan',
            'user_data' => 'data akun pengguna',
            'newcomer_data' => 'data pendatang baru',
            'event_data' => 'data kegiatan',
        ];
        $allowed = collect($labels)->filter(fn (string $label, string $key): bool => (bool) ($access[$key] ?? false))->values();
        $denied = collect($labels)->filter(fn (string $label, string $key): bool => array_key_exists($key, $access) && ! $access[$key])->values();

        $parts = [];
        $parts[] = $allowed->isNotEmpty() ? 'boleh melihat '.$allowed->implode(', ') : 'tidak memiliki izin melihat data ringkasan';
        if ($denied->isNotEmpty() && $allowed->isNotEmpty()) {
            $parts[] = 'tidak memiliki izin untuk '.$denied->implode(', ');
        }

        return implode('; ', $parts);
    }

    /**
     * @param  array{title: string, date: string, time: ?string, location: ?string}  $event
     */
    public static function eventSentence(array $event): string
    {
        return $event['title'].' – '.$event['date']
            .($event['time'] ? ', pukul '.$event['time'] : '')
            .($event['location'] ? ', di '.$event['location'] : '')
            .'.';
    }

    public static function n(int|float|string|null $value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }
}
