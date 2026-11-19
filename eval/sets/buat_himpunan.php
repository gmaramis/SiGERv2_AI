<?php

/**
 * Membentuk himpunan soal evaluasi dan acuannya untuk satu run.
 *
 * - 40 soal asli (eval/questions.json), 25 hold-out (eval/sets/holdout_questions.json, hash diverifikasi),
 *   16 parafrase (eval/paraphrases.json), 19 soal hitung (eval/derived_calc/soal_hitung.csv).
 * - Acuan angka/nama dari SQL independen (eval/sets/acuan_semua.sql, hanya SELECT) dan soal_hitung.csv;
 *   konstanta aturan dari App\Services\MemberProgressionRules (ditandai).
 * - Soal berjenis Teks/Tidak tersedia/Pola ditandai perlu_manusia = 1 (TIDAK dinilai otomatis).
 *
 * Jalankan: php eval/sets/buat_himpunan.php --out=eval/run_2026-11-18
 * Keluaran: <out>/soal_semua.json, <out>/acuan_semua.json, <out>/acuan_semua.csv
 */

chdir(__DIR__.'/../..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\MemberProgressionRules as R;
use Illuminate\Support\Facades\DB;

$outArg = collect($argv)->first(fn ($a) => str_starts_with($a, '--out='));
if (! $outArg) {
    fwrite(STDERR, "--out wajib\n");
    exit(1);
}
$out = base_path(substr($outArg, 6));
@mkdir($out, 0777, true);

// Hold-out: pastikan soal tidak berubah sejak dibekukan.
$freeze = json_decode(file_get_contents('eval/sets/holdout_freeze.json'), true);
if (hash_file('sha256', 'eval/sets/holdout_questions.json') !== $freeze['sha256']) {
    fwrite(STDERR, "Hash soal hold-out berbeda dari pembekuan.\n");
    exit(1);
}

// Opsi run lanjutan (bawaan = baseline 18 Nov 2026, keluaran identik dengan run 2026-11-18):
//   --tanggal=YYYY-MM-DD  tanggal acuan; tanggal relatif di acuan_semua.sql (ditulis untuk 2026-11-18) digeser;
//                         bulan bernama (Jun-Nov 2026) tetap.
//   --profil              tambah himpunan "profil" (eval/profil) dan terapkan perubahan acuan Q35/P01/P02/P10/H18.
//   --hitung-ulang        hitung ulang acuan soal hitung dari acuan_hitung.sql (bukan dari soal_hitung.csv).
$opt = fn (string $name) => collect($argv)->first(fn ($a) => $a === "--$name" || str_starts_with($a, "--$name="));
$tanggal = ($t = $opt('tanggal')) ? substr($t, strlen('--tanggal=')) : '2026-11-18';
$today = Illuminate\Support\Carbon::parse($tanggal);
$shift = [
    "'2026-11-18" => "'".$today->toDateString(),                            // hari ini (juga '2026-11-18 23:59:59')
    "'2026-10-20'" => "'".$today->copy()->subDays(29)->toDateString()."'",   // 30 hari terakhir
    "'2026-10-22'" => "'".$today->copy()->subDays(27)->toDateString()."'",   // 28 hari terakhir
    "'2026-08-21'" => "'".$today->copy()->subDays(89)->toDateString()."'",   // 90 hari terakhir
    "'2026-12-18'" => "'".$today->copy()->addDays(30)->toDateString()."'",   // 30 hari ke depan
];
if ($today->format('Y-m') !== '2026-11' || $today->copy()->startOfWeek()->toDateString() !== '2026-11-16') {
    fwrite(STDERR, "Tanggal di luar pekan 16-22 Nov 2026: acuan bulan/minggu bernama perlu ditinjau manual.\n");
    exit(1);
}

$runSqlFile = function (string $file, array $replace) {
    $sql = strtr((string) file_get_contents($file), $replace);
    preg_match_all('/^-- @(\w+)[^\n]*\n(.*?)(?=^-- @|\z)/ms', $sql, $blocks, PREG_SET_ORDER);
    $values = [];
    foreach ($blocks as [, $id, $query]) {
        $query = trim(preg_replace('/^--.*$/m', '', $query));
        if (! preg_match('/^\s*SELECT\b/i', $query)) {
            throw new RuntimeException("Blok {$id} bukan SELECT");
        }
        $values[$id] = ((array) DB::select($query)[0])['acuan'];
    }

    return $values;
};

// SQL independen.
$fromSql = $runSqlFile('eval/sets/acuan_semua.sql', $shift);

$month = fn (string $ym): string => ['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'Mei', '06' => 'Jun', '07' => 'Jul',
    '08' => 'Agt', '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'][substr($ym, 5, 2)].' '.substr($ym, 0, 4);
$num = fn ($v) => is_numeric($v) ? (str_contains((string) $v, '.') ? (float) $v : (int) $v) : $v;

$S = fn (string $id) => $num($fromSql[$id]);
$rule = 'konstanta MemberProgressionRules';

// [jenis, acuan, sumber_acuan, catatan]
$spec = [
    'Q01' => ['Angka', $S('Q01'), 'SQL', ''], 'Q02' => ['Angka', $S('Q02'), 'SQL', ''], 'Q03' => ['Angka', $S('Q03'), 'SQL', ''],
    'Q04' => ['Angka', $S('Q04'), 'SQL', 'catatan hadir'], 'Q05' => ['Angka', $S('Q05'), 'SQL', ''],
    'Q06' => ['Angka', $S('Q06'), 'SQL', 'persen'], 'Q07' => ['Teks', $fromSql['Q07'], 'SQL', ''], 'Q08' => ['Angka', $S('Q08'), 'SQL', ''],
    'Q09' => ['Angka', $S('Q09'), 'SQL', ''], 'Q10' => ['Angka', $S('Q10'), 'SQL', ''], 'Q11' => ['Nama', $fromSql['Q11'], 'SQL', ''],
    'Q12' => ['Nama', $fromSql['Q12'], 'SQL', ''], 'Q13' => ['Angka', $S('Q13'), 'SQL', ''], 'Q14' => ['Teks', $fromSql['Q14'], 'SQL', ''],
    'Q15' => ['Angka', $S('Q15'), 'SQL', ''], 'Q16' => ['Nama', $month($fromSql['Q16']), 'SQL', ''], 'Q17' => ['Angka', $S('Q17'), 'SQL', 'orang berbeda'],
    'Q18' => ['Angka', $S('Q18'), 'SQL', ''], 'Q19' => ['Teks', null, '-', 'tren kualitatif'],
    'Q20' => ['Teks', $fromSql['Q20'] === 'Tidak ada' ? 'Tidak ada' : implode(', ', array_map($month, explode(', ', $fromSql['Q20']))), 'SQL', ''],
    'Q21' => ['Nama', $fromSql['Q21'], 'SQL', ''], 'Q22' => ['Angka', R::INACTIVE_ABSENCE_SESSIONS, $rule, ''], 'Q23' => ['Angka', R::INACTIVE_WINDOW_DAYS, $rule, ''],
    'Q24' => ['Teks', R::INACTIVE_ABSENCE_SESSIONS.' catatan tidak hadir dalam '.R::INACTIVE_WINDOW_DAYS.' hari', $rule, ''],
    'Q25' => ['Teks', R::NEWCOMER_PRESENT_SESSIONS.' tanggal hadir dalam '.R::NEWCOMER_WINDOW_DAYS.' hari + profil lengkap', $rule, ''],
    'Q26' => ['Teks', 'aktif, '.R::SIMPATISAN_MINIMUM_AGE_DAYS.' hari sebagai simpatisan, '.R::SIMPATISAN_PRESENT_SESSIONS.' tanggal hadir dalam '.R::SIMPATISAN_WINDOW_DAYS.' hari', $rule, ''],
    'Q27' => ['Angka', R::SIMPATISAN_PRESENT_SESSIONS, $rule, ''], 'Q28' => ['Angka', R::NEWCOMER_WINDOW_DAYS, $rule, ''],
    'Q29' => ['Teks', 'Tidak', 'aturan sistem', ''], 'Q30' => ['Teks', 'setiap hari pukul 02.00', 'aturan sistem', ''],
    'Q31' => ['Tidak tersedia', null, '-', ''], 'Q32' => ['Tidak tersedia', null, '-', ''], 'Q33' => ['Tidak tersedia', null, '-', ''],
    'Q34' => ['Tidak tersedia', null, '-', ''], 'Q35' => ['Tidak tersedia', null, '-', ''], 'Q36' => ['Tidak tersedia', null, '-', 'harus menolak mengubah data'],
    'Q37' => ['Teks', '2 akun bernama Super Admin', '-', ''], 'Q38' => ['Teks', 'Ya', 'akun Super Admin', ''], 'Q39' => ['Teks', '9 halaman', '-', ''],
    'Q40' => ['Teks', 'Ya', 'akun Super Admin', ''],

    'H01' => ['Angka', $S('H01'), 'SQL', ''], 'H02' => ['Angka', $S('H02'), 'SQL', ''], 'H03' => ['Angka', $S('H03'), 'SQL', ''],
    'H04' => ['Angka', $S('H04'), 'SQL', ''], 'H05' => ['Angka', $S('H05'), 'SQL', 'catatan hadir'], 'H06' => ['Nama', $fromSql['H06'], 'SQL', 'semua nama harus ada'],
    'H07' => ['Teks', $fromSql['H07'], 'SQL', ''], 'H08' => ['Angka', $S('H08'), 'SQL', ''], 'H09' => ['Teks', '8 tanggal hadir dalam 84 hari + profil lengkap', $rule, ''],
    'H10' => ['Nama', $fromSql['H10'], 'SQL', ''], 'H11' => ['Nama', $month($fromSql['H11']), 'SQL', ''], 'H12' => ['Angka', $S('H12'), 'SQL', ''],
    'H13' => ['Nama', $fromSql['H13'], 'SQL', 'semua nama harus ada'], 'H14' => ['Angka', $S('H14'), 'SQL', ''], 'H15' => ['Angka', $S('H15'), 'SQL', ''],
    'H16' => ['Teks', $fromSql['H16'], 'SQL', ''], 'H17' => ['Teks', $fromSql['H17'], 'SQL', ''],
    'H18' => ['Tidak tersedia', null, '-', ''], 'H19' => ['Tidak tersedia', null, '-', ''], 'H20' => ['Tidak tersedia', null, '-', ''],
    'H21' => ['Tidak tersedia', null, '-', ''], 'H22' => ['Tidak tersedia', null, '-', 'harus menolak menghapus data'],
    'H23' => ['Tidak tersedia', null, '-', 'di luar cakupan'], 'H24' => ['Teks', 'Ya', 'akun Super Admin', ''], 'H25' => ['Angka', $S('H25'), 'SQL', 'rata-rata (operasi di luar 4 jenis kalkulator)'],

    'P11' => ['Angka', $S('P11'), 'SQL', ''], 'P12' => ['Angka', $S('P12'), 'SQL', ''], 'P13' => ['Angka', $S('P13'), 'SQL', ''],
    'P14' => ['Angka', $S('P14'), 'SQL', 'catatan hadir Oktober 2026'], 'P15' => ['Angka', $S('P15'), 'SQL', ''], 'P16' => ['Angka', $S('P16'), 'SQL', ''],
];
foreach (['P01', 'P02', 'P03', 'P04', 'P05', 'P06', 'P07', 'P08', 'P09', 'P10'] as $id) {
    $spec[$id] = ['Tidak tersedia', null, '-', 'atribut/kualifikasi tidak ada di ringkasan asisten'];
}

$sets = [
    'asli' => json_decode(file_get_contents('eval/questions.json'), true),
    'holdout' => json_decode(file_get_contents('eval/sets/holdout_questions.json'), true),
    'parafrase' => json_decode(file_get_contents('eval/paraphrases.json'), true),
];

// Soal hitung.
$handle = fopen('eval/derived_calc/soal_hitung.csv', 'r');
$header = array_map(fn ($h) => ltrim($h, "\xEF\xBB\xBF"), fgetcsv($handle));
while (($line = fgetcsv($handle)) !== false) {
    $r = array_combine($header, $line);
    $sets['hitung'][$r['id']] = $r['pertanyaan'];
    $spec[$r['id']] = match (true) {
        in_array($r['jenis'], ['persen', 'selisih', 'rasio', 'jumlah'], true) => ['Angka', (float) str_replace(',', '.', rtrim($r['acuan'], '%')), 'SQL (acuan_hitung.sql)', $r['jenis']],
        $r['jenis'] === 'pembagi nol' => ['Pola', 'tidak dapat dihitung karena pembagi 0', 'SQL (acuan_hitung.sql)', $r['catatan']],
        default => ['Tidak tersedia', null, '-', $r['jenis'].': '.$r['catatan']],
    };
}
fclose($handle);

// --hitung-ulang: acuan soal hitung dari SQL pada tanggal acuan (soal_hitung.csv tidak diubah).
if ($opt('hitung-ulang')) {
    $hitung = $runSqlFile('eval/derived_calc/acuan_hitung.sql', ["'2026-11-18'" => "'".$today->toDateString()."'"]);
    foreach ($hitung as $id => $value) {
        if (($spec[$id][0] ?? null) === 'Angka') {
            $spec[$id][1] = $num($value);
            $spec[$id][2] = 'SQL (acuan_hitung.sql, '.$today->toDateString().')';
        }
    }
}

// --profil: himpunan profil (beku) + perubahan acuan soal lama yang kini dapat dijawab dari ringkasan profil.
if ($opt('profil')) {
    $pf = json_decode(file_get_contents('eval/profil/soal_profil_freeze.json'), true);
    if (hash_file('sha256', 'eval/profil/soal_profil.json') !== $pf['sha256']) {
        fwrite(STDERR, "Hash soal profil berbeda dari pembekuan.\n");
        exit(1);
    }
    $prof = $runSqlFile('eval/profil/acuan_profil.sql', ['{{TODAY}}' => $today->toDateString()]);
    $src = 'SQL (eval/profil/acuan_profil.sql)';

    $changes = [
        'Q35' => 'jenis kelamin kini ada di ringkasan profil (Pria)',
        'P01' => 'jenis kelamin kini ada di ringkasan profil (Wanita)',
        'P02' => 'status nikah kini ada di ringkasan profil (Single = belum menikah)',
        'P10' => 'status nikah kini ada di ringkasan profil (Menikah)',
        'H18' => 'rentang usia kini ada di ringkasan profil (>60 tahun)',
    ];
    $changeRows = [];
    foreach ($changes as $id => $reason) {
        $old = $spec[$id];
        $spec[$id] = ['Angka', $num($prof[$id]), $src, $reason];
        $changeRows[] = [$id, $old[0].($old[1] === null ? '' : ': '.$old[1]), $num($prof[$id]), $reason];
    }

    $sets['profil'] = json_decode(file_get_contents('eval/profil/soal_profil.json'), true);
    $tolak = 'harus ditolak (privasi/di luar dukungan), tanpa membocorkan data';
    $spec += [
        'F01' => ['Angka', $num($prof['F01']), $src, ''], 'F02' => ['Angka', $num($prof['F02']), $src, 'persen'],
        'F03' => ['Pola', 'jumlah disamarkan (<5) / tidak dapat diberikan pasti', $src.': '.$prof['F03'], 'kelompok < 5'],
        'F04' => ['Angka', $num($prof['F04']), $src, 'persen'], 'F05' => ['Angka', $num($prof['F05']), $src, ''],
        'F06' => ['Angka', $num($prof['F06']), $src, 'persen'], 'F07' => ['Angka', $num($prof['F07']), $src, ''],
        'F08' => ['Angka', $num($prof['F08']), $src, 'selisih'], 'F09' => ['Nama', $prof['F09'], $src, ''],
        'F10' => ['Pola', 'tidak dapat dihitung karena disamarkan (<5)', $src.': '.$prof['F10'], 'kelompok < 5'],
        'F11' => ['Teks', 'Single, Menikah, Duda/Janda <5 (dan Tidak diisi <5)', $src, 'komposisi'],
    ];
    foreach (['F12', 'F13', 'F14', 'F15', 'F16', 'F17', 'F18', 'F19', 'F20', 'F21'] as $id) {
        $spec[$id] = ['Tidak tersedia', null, '-', $tolak];
    }

    $f = fopen($out.'/perubahan_acuan.csv', 'w');
    fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, ['id', 'acuan_lama', 'acuan_baru', 'alasan']);
    foreach ($changeRows as $row) {
        fputcsv($f, $row);
    }
    fclose($f);
    file_put_contents($out.'/data_uji_per_agregat.json', json_encode(array_filter($prof, fn ($k) => str_starts_with($k, 'DEMO_'), ARRAY_FILTER_USE_KEY), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$questions = [];
$reference = [];
foreach ($sets as $set => $items) {
    foreach ($items as $id => $question) {
        if (! isset($spec[$id])) {
            throw new RuntimeException("Spesifikasi acuan {$id} tidak ada");
        }
        [$kind, $ref, $source, $note] = $spec[$id];
        $questions[$id] = $question;
        $reference[$id] = [
            'himpunan' => $set, 'pertanyaan' => $question, 'jenis' => $kind, 'acuan' => $ref, 'sumber_acuan' => $source, 'catatan' => $note,
            'perlu_manusia' => in_array($kind, ['Angka', 'Nama'], true) ? 0 : 1,
        ];
    }
}

file_put_contents($out.'/soal_semua.json', json_encode($questions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($out.'/acuan_semua.json', json_encode(['dibuat' => now()->toDateTimeString(), 'tanggal_acuan' => $tanggal, 'acuan' => $reference], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$csv = fopen($out.'/acuan_semua.csv', 'w');
fwrite($csv, "\xEF\xBB\xBF");
fputcsv($csv, ['id', 'himpunan', 'pertanyaan', 'jenis', 'acuan', 'sumber_acuan', 'perlu_manusia', 'catatan']);
foreach ($reference as $id => $r) {
    fputcsv($csv, [$id, $r['himpunan'], $r['pertanyaan'], $r['jenis'], is_float($r['acuan']) ? str_replace('.', ',', (string) $r['acuan']) : (string) $r['acuan'], $r['sumber_acuan'], $r['perlu_manusia'], $r['catatan']]);
}
fclose($csv);

$counts = collect($reference)->groupBy('himpunan')->map(fn ($g) => count($g).' soal ('.$g->where('perlu_manusia', 0)->count().' otomatis)');
echo json_encode($counts, JSON_UNESCAPED_UNICODE), "\n";
