<?php

namespace App\Services\Assistant;

/**
 * Ringkasan profil jemaat: distribusi SATU atribut (tanpa tabulasi silang) untuk jenis kelamin,
 * status nikah, rentang usia, dan pendidikan terakhir.
 *
 * Privasi:
 * - Hanya jumlah per kelompok; tidak ada nilai per orang.
 * - Kelompok berisi kurang dari MIN_CELL orang (termasuk 0) disamarkan menjadi "<5". Nilai asli kelompok
 *   tersebut tidak disimpan di konteks sehingga tidak bisa dipakai oleh model maupun kalkulator.
 * - Atribut sensitif lain (alamat, telepon, email, KTP, pekerjaan, tempat lahir, baptisan, keluarga)
 *   sengaja TIDAK diringkas.
 */
class ProfileAggregates
{
    public const MIN_CELL = 5;

    public const MASKED = '<5';

    /** Label dimensi untuk lembar fakta dan jawaban. */
    public const DIMENSIONS = [
        'gender' => 'Jenis kelamin',
        'marital' => 'Status nikah',
        'age' => 'Rentang usia',
        'education' => 'Pendidikan terakhir',
    ];

    /** Urutan kelompok tetap per dimensi (semua kelompok selalu ditampilkan). */
    public const GROUPS = [
        'gender' => ['Pria', 'Wanita', 'Tidak diisi'],
        'marital' => ['Single', 'Menikah', 'Duda/Janda', 'Tidak diisi'],
        'age' => ['<18 tahun', '18-30 tahun', '31-45 tahun', '46-60 tahun', '>60 tahun', 'Tidak diketahui'],
        'education' => ['Belum sekolah/TK', 'SD', 'SMP', 'SMA/SMK', 'Diploma', 'S-1', 'Pascasarjana', 'Tidak diisi'],
    ];

    /**
     * @param  array<string, int>  $genderRaw  nilai kolom jk => jumlah
     * @param  array<string, int>  $maritalRaw  nilai kolom status_nikah => jumlah
     * @param  array<string, int>  $ageRaw  kelompok usia (lihat ageGroup()) => jumlah
     * @param  array<string, int>  $educationRaw  nilai kolom pend_akhir => jumlah
     * @return array<string, array<string, int|string>> dimensi => (kelompok => jumlah atau "<5")
     */
    public static function build(array $genderRaw, array $maritalRaw, array $ageRaw, array $educationRaw): array
    {
        return [
            'gender' => self::mask(self::regroup($genderRaw, 'gender', self::genderGroup(...))),
            'marital' => self::mask(self::regroup($maritalRaw, 'marital', self::maritalGroup(...))),
            'age' => self::mask(self::regroup($ageRaw, 'age', fn (?string $v): string => in_array($v, self::GROUPS['age'], true) ? $v : 'Tidak diketahui')),
            'education' => self::mask(self::regroup($educationRaw, 'education', self::educationGroup(...))),
        ];
    }

    public static function genderGroup(?string $value): string
    {
        return match (mb_strtolower(trim((string) $value))) {
            'pria', 'laki-laki', 'laki laki', 'l' => 'Pria',
            'wanita', 'perempuan', 'p' => 'Wanita',
            default => 'Tidak diisi',
        };
    }

    public static function maritalGroup(?string $value): string
    {
        return match (mb_strtolower(trim((string) $value))) {
            'single', 'belum menikah', 'lajang' => 'Single',
            'menikah', 'kawin' => 'Menikah',
            'duda/janda', 'duda', 'janda', 'cerai' => 'Duda/Janda',
            default => 'Tidak diisi',
        };
    }

    public static function educationGroup(?string $value): string
    {
        return match (mb_strtoupper(trim((string) $value))) {
            'BELUM / TIDAK BERSEKOLAH', 'BELUM/TIDAK BERSEKOLAH', 'TK' => 'Belum sekolah/TK',
            'SD' => 'SD',
            'SMP' => 'SMP',
            'SMA/SMK', 'SMA', 'SMK' => 'SMA/SMK',
            'D1', 'D2', 'D3', 'D4' => 'Diploma',
            'S-1', 'S1' => 'S-1',
            'S-2', 'S2', 'S-3', 'S3' => 'Pascasarjana',
            default => 'Tidak diisi',
        };
    }

    /**
     * Kelompok usia dari umur dalam tahun (null = tanggal lahir kosong/tidak valid).
     */
    public static function ageGroup(?int $age): string
    {
        return match (true) {
            $age === null || $age < 0 || $age > 120 => 'Tidak diketahui',
            $age < 18 => '<18 tahun',
            $age <= 30 => '18-30 tahun',
            $age <= 45 => '31-45 tahun',
            $age <= 60 => '46-60 tahun',
            default => '>60 tahun',
        };
    }

    /**
     * @param  array<string, int>  $raw
     * @return array<string, int>
     */
    private static function regroup(array $raw, string $dimension, callable $group): array
    {
        $counts = array_fill_keys(self::GROUPS[$dimension], 0);
        foreach ($raw as $value => $count) {
            $counts[$group($value === '' ? null : (string) $value)] += (int) $count;
        }

        return $counts;
    }

    /**
     * @param  array<string, int>  $counts
     * @return array<string, int|string>
     */
    private static function mask(array $counts): array
    {
        return array_map(fn (int $n): int|string => $n < self::MIN_CELL ? self::MASKED : $n, $counts);
    }
}
