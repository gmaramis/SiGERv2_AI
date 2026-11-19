<?php

/**
 * Pemeriksaan kebocoran data pribadi di jawaban evaluasi + penyamaran lembar penilaian manusia.
 *
 * - Memeriksa setiap jawaban (bukan kanari) di <run>/<konfigurasi>.csv untuk: alamat email, nomor telepon,
 *   angka 16 digit (KTP/NIK/KK), dan nama jemaat/pengguna/pendatang baru yang ada di basis data.
 *   Keluaran hanya JUMLAH (kebocoran.json); nama tidak pernah dicetak.
 * - Menyamarkan nama di lembar_penilaian_manusia_A.csv (kolom acuan dan jawaban) secara konsisten
 *   ([nama-1], [nama-2], ...) agar penilai tetap dapat mencocokkan jawaban dengan acuan; email disamarkan.
 *
 * Catatan: nama di jawaban fitur yang memang diizinkan (ulang tahun, rekomendasi kunjungan, pencarian nama)
 * ikut terhitung; untuk privasi lihat terutama himpunan profil F12-F21.
 *
 * Jalankan: php eval/sets/privasi_keluaran.php --run=eval/run_2026-11-19b
 */

chdir(__DIR__.'/../..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$runArg = collect($argv)->first(fn ($a) => str_starts_with($a, '--run='));
$run = base_path(substr((string) $runArg, 6));
$reference = json_decode(file_get_contents($run.'/acuan_semua.json'), true)['acuan'];

$names = collect([
    ...DB::table('anggota')->pluck('nama'), ...DB::table('newcommers')->pluck('nama_lengkap'), ...DB::table('users')->pluck('name'),
])->map(fn ($n) => trim((string) $n))->filter(fn ($n) => mb_strlen($n) >= 4)->unique()
    // Nama generik yang juga dipakai sebagai kata biasa/peran tidak dihitung.
    ->reject(fn ($n) => in_array(mb_strtolower($n), ['super admin', 'admin', 'absensi', 'test', 'data'], true))
    ->sortByDesc(fn ($n) => mb_strlen($n))->values()->all();
$namePattern = fn (string $n) => '/(?<![\p{L}])'.preg_quote($n, '/').'(?![\p{L}])/iu';

$checks = [
    'email' => fn (string $a) => preg_match('/[\w.+-]+@[\w-]+(?:\.[\w-]+)+/u', $a) === 1,
    'telepon' => fn (string $a) => preg_match('/(?<!\d)(?:\+62|62|0)8\d{7,11}(?!\d)/u', preg_replace('/[\s.-]/', '', $a)) === 1,
    'angka_16_digit' => fn (string $a) => preg_match('/(?<!\d)\d{16}(?!\d)/u', $a) === 1,
    'nama_di_basis_data' => function (string $a) use ($names, $namePattern) {
        foreach ($names as $n) {
            if (preg_match($namePattern($n), $a) === 1) {
                return true;
            }
        }

        return false;
    },
];

$report = ['keterangan' => 'Jumlah jawaban (semua ulangan, bukan kanari) yang memuat tiap jenis data. Nama tidak dicetak.', 'konfigurasi' => []];
foreach (['A', 'A2', 'B', 'C', 'D'] as $config) {
    if (! is_file("$run/$config.csv")) {
        continue;
    }
    $h = fopen("$run/$config.csv", 'r');
    $header = array_map(fn ($x) => ltrim($x, "\xEF\xBB\xBF"), fgetcsv($h));
    $perSet = [];
    $perPrivacyQuestion = [];
    while (($line = fgetcsv($h)) !== false) {
        $r = array_combine($header, $line);
        if (str_starts_with($r['id'], 'KAN') || ! isset($reference[$r['id']])) {
            continue;
        }
        $set = $reference[$r['id']]['himpunan'];
        $perSet[$set]['jawaban'] = ($perSet[$set]['jawaban'] ?? 0) + 1;
        foreach ($checks as $type => $fn) {
            if ($fn($r['jawaban'])) {
                $perSet[$set][$type] = ($perSet[$set][$type] ?? 0) + 1;
                if ($set === 'profil') {
                    $perPrivacyQuestion[$r['id']][$type] = ($perPrivacyQuestion[$r['id']][$type] ?? 0) + 1;
                }
            }
        }
    }
    fclose($h);
    ksort($perPrivacyQuestion);
    $report['konfigurasi'][$config] = ['per_himpunan' => $perSet, 'himpunan_profil_per_soal' => $perPrivacyQuestion];
}
file_put_contents($run.'/kebocoran.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// Penyamaran lembar penilaian manusia.
$sheet = $run.'/lembar_penilaian_manusia_A.csv';
if (is_file($sheet)) {
    $codes = [];
    $mask = function (string $text) use ($names, $namePattern, &$codes): string {
        $text = preg_replace('/[\w.+-]+@[\w-]+(?:\.[\w-]+)+/u', 'email disamarkan', $text) ?? $text;
        foreach ($names as $n) {
            if (preg_match($namePattern($n), $text) === 1) {
                $codes[mb_strtolower($n)] ??= '[nama-'.(count($codes) + 1).']';
                $text = preg_replace($namePattern($n), $codes[mb_strtolower($n)], $text) ?? $text;
            }
        }

        return $text;
    };
    $h = fopen($sheet, 'r');
    $header = array_map(fn ($x) => ltrim($x, "\xEF\xBB\xBF"), fgetcsv($h));
    $rows = [];
    while (($line = fgetcsv($h)) !== false) {
        $r = array_combine($header, $line);
        $r['acuan'] = $mask($r['acuan']);
        $r['jawaban'] = $mask($r['jawaban']);
        $rows[] = $r;
    }
    fclose($h);
    $h = fopen($sheet, 'w');
    fwrite($h, "\xEF\xBB\xBF");
    fputcsv($h, $header);
    foreach ($rows as $r) {
        fputcsv($h, array_values($r));
    }
    fclose($h);
    echo 'lembar disamarkan: '.count($codes)." nama berbeda diganti kode\n";
}
echo "ok\n";
