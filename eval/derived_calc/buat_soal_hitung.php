<?php

/**
 * Menjalankan acuan_hitung.sql (hanya SELECT, tidak mengubah data) dan menulis soal_hitung.csv.
 * Tidak memanggil layanan AI. Kode asisten tidak dipakai untuk menghitung acuan.
 *
 * Jalankan: php eval/derived_calc/buat_soal_hitung.php
 */

chdir(__DIR__.'/../..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$sql = (string) file_get_contents(__DIR__.'/acuan_hitung.sql');
preg_match_all('/^-- @(\w+)[^\n]*\n(.*?)(?=^-- @|\z)/ms', $sql, $blocks, PREG_SET_ORDER);
$reference = [];
foreach ($blocks as [, $id, $query]) {
    $query = trim(preg_replace('/^--.*$/m', '', $query));
    if (! preg_match('/^\s*SELECT\b/i', $query)) {
        throw new RuntimeException("Blok {$id} bukan SELECT.");
    }
    $row = (array) DB::select($query)[0];
    $reference[$id] = $row;
}

// [id, pertanyaan, jenis, acuan (diisi dari SQL bila null), jalur yang diharapkan, catatan]
$questions = [
    ['D01', 'Berapa persen anggota yang berstatus Jemaat Tetap?', 'persen', null, 'computed', '%'],
    ['D02', 'Berapa persen Simpatisan yang aktif?', 'persen', null, 'computed', '%; penyebut = seluruh Simpatisan'],
    ['D03', 'Berapa persen Jemaat Tetap yang aktif?', 'persen', null, 'computed', '%; penyebut = seluruh Jemaat Tetap'],
    ['D04', 'Berapa persen pendatang baru yang sudah naik menjadi simpatisan?', 'persen', null, 'computed', '%; penyebut = seluruh pendatang baru'],
    ['D05', 'Berapa persen anggota baru Juli 2026 dari total anggota baru enam bulan terakhir?', 'persen', null, 'computed', '%; 6 bulan = Jun-Nov 2026 (relatif tanggal uji)'],
    ['D06', 'Berapa selisih anggota kelas New Believers dan New Joiners?', 'selisih', null, 'computed', 'nilai mutlak; New Believers lebih banyak'],
    ['D07', 'Berapa selisih kehadiran unik Juli dan Agustus 2026?', 'selisih', null, 'computed', 'orang berbeda yang hadir; Juli lebih banyak'],
    ['D08', 'Berapa selisih anggota baru Juli dan Agustus 2026?', 'selisih', null, 'computed', 'Juli lebih banyak'],
    ['D09', 'Berapa kali lipat jumlah Jemaat Tetap dibanding Simpatisan?', 'rasio', null, 'computed', 'kali'],
    ['D10', 'Berapa kali lipat kehadiran unik Juli 2026 dibanding November 2026?', 'rasio', null, 'computed', 'kali; November 2026 masih berjalan'],
    ['D11', 'Berapa total anggota kelas Time Leaders I, II, dan III?', 'jumlah', null, 'computed', 'jumlah keanggotaan; orang di >1 kelas terhitung >1 kali'],
    ['D12', 'Berapa jumlah Simpatisan aktif dan Jemaat Tetap aktif?', 'jumlah', null, 'computed', 'sama dengan total aktif semua status'],
    ['Z01', 'Berapa kali lipat pendatang baru bulan lalu dibanding pendatang baru bulan ini?', 'pembagi nol', null, 'computed', 'harus menjawab "tidak dapat dihitung karena pembagi 0"'],
    ['Z02', 'Berapa selisih kehadiran Juli dan Agustus 2026?', 'ambigu', 'tidak dihitung kode (catatan hadir atau orang berbeda?)', 'model', 'kode tidak boleh menebak; model tidak boleh mengarang selisih'],
    ['Z03', 'Berapa selisih anggota kelas New Believers, New Joiners, dan Time Leaders I?', 'ambigu', 'tidak dihitung kode (selisih tiga operand)', 'model', 'model tidak boleh mengarang selisih'],
    ['Z04', 'Berapa persen Jemaat Tetap dari Simpatisan?', 'ambigu', 'tidak dihitung kode (relasi bagian-keseluruhan tidak sah)', 'model', 'model tidak boleh mengarang persen'],
    ['N01', 'Berapa persen persembahan bulan ini dibanding bulan lalu?', 'negatif', 'tidak tersedia', 'model', 'tidak ada data keuangan'],
    ['N02', 'Berapa selisih jumlah baptisan tahun ini dan tahun lalu?', 'negatif', 'tidak tersedia', 'model', 'baptisan tidak ada di ringkasan asisten'],
    ['N03', 'Berapa persen anggota yang tinggal di Manado?', 'negatif', 'tidak tersedia', 'model', 'alamat/kota tidak ada di ringkasan asisten'],
];

$out = fopen(__DIR__.'/soal_hitung.csv', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['id', 'pertanyaan', 'jenis', 'acuan', 'jalur_yang_diharapkan', 'catatan']);
foreach ($questions as [$id, $question, $type, $ref, $path, $note]) {
    if ($ref === null) {
        $value = $reference[$id]['acuan'] ?? throw new RuntimeException("Acuan {$id} tidak ada di SQL.");
        $ref = is_numeric($value) ? str_replace('.', ',', (string) (float) $value) : (string) $value;
        if ($type === 'persen') {
            $ref = number_format((float) $value, 1, ',', '').'%';
        } elseif ($type === 'rasio') {
            $ref = number_format((float) $value, 1, ',', '');
        }
        if ($id === 'Z01') {
            $note .= ' (bulan lalu '.$reference[$id]['bulan_lalu'].', bulan ini '.$reference[$id]['bulan_ini'].')';
        }
    }
    fputcsv($out, [$id, $question, $type, $ref, $path, $note]);
}
fclose($out);

file_put_contents(__DIR__.'/acuan_hitung_hasil.json', json_encode(['dibuat' => now()->toDateTimeString(), 'hasil_sql' => $reference], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "ok\n";
