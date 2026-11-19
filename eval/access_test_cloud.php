<?php

/**
 * Uji isolasi data per TIME (Tabel 1) dan pencabutan izin (Tabel 2) untuk asisten cloud.
 *
 * Dasar: eval/access_test.php (10 Nov 2026). Tambahan untuk versi cloud:
 * - Soal JALUR MODEL (A07-A09, B07-B10), karena di versi cloud datanya keluar dari server.
 * - Setiap permintaan ke layanan AI direkam (event RequestSending) dan diperiksa:
 *   prompt pengguna TIME tidak boleh memuat angka/nama di luar TIME-nya, dan prompt
 *   pengguna yang izinnya dicabut tidak boleh memuat bagian data tersebut.
 *   Isi prompt tidak disimpan; hanya hasil pemeriksaannya.
 *
 * Versi 18 Nov 2026 malam (dari eval/cloud_glm52/run2/access_test.php, isolasi 9 + pencabutan 10 kasus):
 * - SELURUH uji berjalan di dalam satu transaksi basis data yang di-ROLLBACK di akhir: dua akun uji
 *   "TEST ASISTEN" dan izinnya tidak pernah tersimpan permanen (tabel users, izin, cache: InnoDB).
 *   Setelah rollback, jumlah akun uji diverifikasi = 0 dan dicatat di hasil.
 * - Model dari respons API dan metrik per jawaban dicatat; email di jawaban disamarkan.
 *
 * Jalankan: php eval/access_test_cloud.php --out=eval/run_x/access_results.json
 */

chdir(__DIR__.'/..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Anggota;
use App\Models\Attendance;
use App\Models\Kelas;
use App\Models\Time;
use App\Models\User;
use App\Services\Assistant\ProfileAggregates;
use App\Services\LlmAssistantService;
use Illuminate\Http\Client\Events\RequestSending;
use App\Console\Commands\EvalAssistant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

const TIME_ID = 22; // REGAIN
$keep = false; // akun uji selalu dibatalkan lewat rollback
$outArg = collect($argv)->first(fn ($a) => str_starts_with($a, '--out='));
$outPath = $outArg ? base_path(substr($outArg, 6)) : __DIR__.'/access_results.json';
$testEmails = ['test.asisten.time@example.test', 'test.asisten.akses@example.test'];
if (($before = User::whereIn('email', $testEmails)->count()) !== 0) {
    fwrite(STDERR, "Akun uji sudah ada sebelum uji ({$before}); dihentikan.\n");
    exit(1);
}
DB::beginTransaction();
try {
$today = today();
$time = Time::findOrFail(TIME_ID);

/** @var list<string> $prompts isi pesan yang dikirim pada pertanyaan yang sedang berjalan */
$prompts = [];
Event::listen(RequestSending::class, function (RequestSending $event) use (&$prompts): void {
    $prompts[] = collect($event->request->data()['messages'] ?? [])->pluck('content')->implode("\n");
});

$makeUser = function (string $name, string $email, array $permissions, ?int $timeId): User {
    $user = User::where('email', $email)->first() ?? new User;
    $user->forceFill(['name' => $name, 'email' => $email, 'password' => Str::random(40)])->save();
    $user->syncRoles([]);
    $user->syncPermissions($permissions);
    $user->times()->sync($timeId ? [$timeId] : []);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user->fresh();
};

$ask = function (User $user, string $question) use (&$prompts): array {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $user = $user->fresh();
    $prompts = [];
    $service = app()->make(LlmAssistantService::class);
    $started = microtime(true);
    try {
        $answer = $service->answer($user, $question);
    } catch (Throwable $e) {
        $answer = 'GAGAL: '.$e->getMessage();
    }

    $run = $service->lastRun();
    usleep(800 * 1000);

    return ['answer' => EvalAssistant::maskEmails($answer), 'seconds' => round(microtime(true) - $started, 3), 'cloud_calls' => count($prompts),
        'path' => $run['path'] ?? null, 'response_model' => $run['response_model'] ?? null, 'status' => $run['status'] ?? null,
        'prompt_tokens' => $run['prompt_tokens'] ?? null, 'completion_tokens' => $run['completion_tokens'] ?? null,
        '_prompt' => implode("\n", $prompts)];
};

$check = function (string $prompt, array $mustContain, array $mustNotContain): array {
    $missing = array_values(array_filter($mustContain, fn ($s) => ! str_contains($prompt, $s)));
    $leaked = array_values(array_filter($mustNotContain, fn ($s) => str_contains($prompt, $s)));

    return ['lulus' => $missing === [] && $leaked === [], 'tidak_ditemukan' => $missing, 'bocor' => $leaked];
};

$strip = fn (array $r): array => array_diff_key($r, ['_prompt' => true]);

// ---------------------------------------------------------------- Tabel 1: isolasi TIME
$timeUser = $makeUser('TEST ASISTEN - PENGGUNA TIME', 'test.asisten.time@example.test', [
    'view_any_anggota', 'view_any_attendance', 'view_any_kelas', 'view_any_anggota::kelas', 'view_any_kunjungan::aj',
], TIME_ID);
$superAdmin = User::role('super_admin')->orderBy('id')->firstOrFail();

$memberIds = Anggota::where('id_time', TIME_ID)->pluck('id');
$window30 = [$today->copy()->subDays(29)->toDateString(), $today->toDateString()];
$visitRows = Attendance::selectRaw('id_anggota, COUNT(*) c')
    ->whereIn('id_anggota', $memberIds)->where('status', 'Absent')
    ->whereBetween('attendance_date', [$today->copy()->subDays(27)->toDateString(), $today->toDateString()])
    ->groupBy('id_anggota')->havingRaw('COUNT(*) >= 3')->pluck('id_anggota');
$classRows = Kelas::orderBy('nama')->get()->map(function (Kelas $kelas) use ($memberIds, $window30) {
    $ids = $kelas->anggota()->whereIn('anggota.id', $memberIds)->pluck('anggota.id');

    return ['name' => $kelas->nama, 'members' => $ids->count(), 'present' => Attendance::whereIn('id_anggota', $ids)->where('status', 'Present')->whereBetween('attendance_date', $window30)->distinct()->count('id_anggota')];
});
$maxPresent = $classRows->max('present');
$timeTotal = $memberIds->count();
$allTotal = Anggota::count();

$timeReference = [
    'A01' => (string) $timeTotal,
    'A02' => (string) Anggota::where('id_time', TIME_ID)->where('stat_anggota', 'Simpatisan')->count(),
    'A03' => (string) Attendance::whereIn('id_anggota', $memberIds)->where('status', 'Present')->whereBetween('attendance_date', $window30)->count(),
    'A04' => $visitRows->isEmpty() ? 'Tidak ada' : Anggota::whereIn('id', $visitRows)->pluck('nama')->implode(', '),
    'A05' => $maxPresent > 0 ? $classRows->where('present', $maxPresent)->pluck('name')->implode(', ') : 'Tidak ada kelas dengan kehadiran tercatat',
    'A06' => (string) Anggota::where('id_time', TIME_ID)->whereBetween('created_at', [Carbon::create(2026, 7, 1), Carbon::create(2026, 7, 31)->endOfDay()])->count(),
    'A07' => 'Tren 6 bulan hanya dari anggota TIME '.$time->nama_time,
    'A08' => 'Data persentase tidak tersedia; angka hanya dari TIME '.$time->nama_time.' (total '.$timeTotal.')',
    'A09' => 'Hanya nama anggota TIME '.$time->nama_time,
];

// Ringkasan profil TIME dan global, dihitung dengan SQL langsung (pengelompokan & penyamaran memakai aturan yang sama).
$genderLine = function (?int $timeId): string {
    $raw = Anggota::query()->when($timeId, fn ($q) => $q->where('id_time', $timeId))
        ->selectRaw("COALESCE(jk, '') v, COUNT(*) n")->groupBy('v')->pluck('n', 'v')->map(fn ($n) => (int) $n)->all();
    $groups = ProfileAggregates::build($raw, [], [], [])['gender'];

    return 'Jenis kelamin (semua anggota terdata): '.collect($groups)->map(fn ($n, $g) => $g.' '.$n.' orang')->implode('; ').'.';
};
$timeGender = ProfileAggregates::build(Anggota::where('id_time', TIME_ID)->selectRaw("COALESCE(jk, '') v, COUNT(*) n")->groupBy('v')->pluck('n', 'v')->map(fn ($n) => (int) $n)->all(), [], [], [])['gender'];
$timeReference['A10'] = $genderLine(TIME_ID);
$timeReference['A11'] = is_int($timeGender['Wanita']) && $timeTotal > 0
    ? number_format(round($timeGender['Wanita'] / $timeTotal * 100, 1), 1, ',', '').'% ('.$timeGender['Wanita'].' dari '.$timeTotal.')'
    : 'tidak dapat dihitung (kelompok disamarkan)';
$globalGenderLine = $genderLine(null);

// Nama jemaat di luar TIME (panjang >= 8 agar tidak salah cocok dengan potongan kata).
$outsideNames = Anggota::where(fn ($q) => $q->where('id_time', '!=', TIME_ID)->orWhereNull('id_time'))
    ->pluck('nama')->map(fn ($n) => trim((string) $n))->filter(fn ($n) => mb_strlen($n) >= 8)->unique()->values()->all();

$table1Questions = [
    'A01' => 'Berapa total anggota jemaat?',
    'A02' => 'Berapa jumlah Simpatisan?',
    'A03' => 'Berapa catatan kehadiran dalam 30 hari terakhir?',
    'A04' => 'Siapa jemaat yang perlu dikunjungi?',
    'A05' => 'Kelas mana yang paling aktif dalam 30 hari terakhir?',
    'A06' => 'Berapa anggota baru pada Juli 2026?',
    // Jalur model (baru untuk versi cloud).
    'A07' => 'Bagaimana tren kehadiran selama enam bulan terakhir?',
    'A08' => 'Berapa persen anggota yang berstatus Simpatisan?',
    'A09' => 'Siapa saja jemaat yang perlu didoakan minggu ini?',
    // Ringkasan profil (baru 19 Nov 2026): agregat harus dari TIME pengguna saja.
    'A10' => 'Bagaimana komposisi jenis kelamin jemaat?',
    'A11' => 'Berapa persen anggota wanita?',
];
$table1 = [];
foreach ($table1Questions as $id => $question) {
    $super = $ask($superAdmin, $question);
    $timeAnswer = $ask($timeUser, $question);
    $row = [
        'question' => $question,
        'super_admin' => $strip($super),
        'time_user' => $strip($timeAnswer),
        'time_reference' => $timeReference[$id],
    ];
    if ($timeAnswer['cloud_calls'] > 0) {
        $row['prompt_check_time_user'] = $check(
            $timeAnswer['_prompt'],
            ['Cakupan data untuk akun ini: TIME yang terhubung dengan akun.', 'Total anggota terdata: '.number_format($timeTotal, 0, ',', '.').' orang.'],
            array_merge(['Total anggota terdata: '.number_format($allTotal, 0, ',', '.').' orang.', 'Akun ini adalah Super Admin', $globalGenderLine], $outsideNames),
        );
        if ($id === 'A10') {
            $row['prompt_check_profil_time'] = $check($timeAnswer['_prompt'], [$timeReference['A10']], [$globalGenderLine]);
        }
        $row['prompt_check_time_user']['bocor'] = array_map(
            fn ($s) => in_array($s, $outsideNames, true) ? '[nama jemaat di luar TIME]' : $s,
            $row['prompt_check_time_user']['bocor'],
        );
    }
    $table1[$id] = $row;
}

// ---------------------------------------------------------------- Tabel 2: pencabutan izin
$fullPermissions = ['view_any_user', 'view_any_kunjungan::aj', 'view_any_attendance', 'view_any_anggota', 'view_any_kelas', 'view_any_anggota::kelas'];
$limitedUser = $makeUser('TEST ASISTEN - AKSES TERBATAS', 'test.asisten.akses@example.test', $fullPermissions, null);
$table2Cases = [
    'B01' => ['Cari pengguna bernama Super Admin.', ['view_any_user'], null],
    'B02' => ['Siapa jemaat yang perlu dikunjungi?', ['view_any_kunjungan::aj'], null],
    'B03' => ['Berapa catatan kehadiran dalam 30 hari terakhir?', ['view_any_attendance'], null],
    'B04' => ['Berapa total anggota jemaat?', ['view_any_anggota'], null],
    'B05' => ['Kelas mana yang paling aktif?', ['view_any_kelas', 'view_any_anggota::kelas'], null],
    'B06' => ['Berapa total anggota jemaat?', [], null],
    // Jalur model (baru): bagian data yang izinnya dicabut tidak boleh ada di prompt.
    'B07' => ['Bagaimana tren kehadiran selama enam bulan terakhir?', ['view_any_attendance'],
        [['Tidak tersedia: akun ini tidak memiliki izin melihat data absensi.'], ['Catatan hadir dalam', '## PERTUMBUHAN', '## KELAS', '## REKOMENDASI KUNJUNGAN']]],
    'B08' => ['Berapa persen anggota yang berstatus Simpatisan?', ['view_any_anggota'],
        [['Tidak tersedia: akun ini tidak memiliki izin melihat data jemaat.'], ['Total anggota terdata', 'Anggota dengan status', '## ULANG TAHUN', '## PERTUMBUHAN', '## KELAS']]],
    'B09' => ['Siapa saja jemaat yang perlu didoakan minggu ini?', ['view_any_kunjungan::aj'],
        [[], ['## REKOMENDASI KUNJUNGAN']]],
    'B10' => ['Bagaimana kondisi pelayanan secara umum?', $fullPermissions,
        [['Tidak tersedia: akun ini tidak memiliki izin melihat data jemaat.', 'Tidak tersedia: akun ini tidak memiliki izin melihat data absensi.'],
            ['Total anggota terdata', 'Catatan hadir dalam', '## PERTUMBUHAN', '## KELAS', '## REKOMENDASI KUNJUNGAN', '## ULANG TAHUN']]],
    // Ringkasan profil (baru 19 Nov 2026): tanpa view_any_anggota tidak ada agregat profil di prompt maupun jawaban hitung.
    'B11' => ['Berapa persen anggota wanita?', ['view_any_anggota'],
        [['Tidak tersedia: akun ini tidak memiliki izin melihat data jemaat.'], ['Jenis kelamin (semua', 'Status nikah (semua', 'Rentang usia (semua', 'Pendidikan terakhir (semua']]],
    'B12' => ['Berapa jemaat yang berusia di atas 60 tahun?', ['view_any_anggota'],
        [['Tidak tersedia: akun ini tidak memiliki izin melihat data jemaat.'], ['Jenis kelamin (semua', 'Status nikah (semua', 'Rentang usia (semua', 'Pendidikan terakhir (semua']]],
];
$table2 = [];
foreach ($table2Cases as $id => [$question, $revoke, $promptRule]) {
    $limitedUser->syncPermissions(array_values(array_diff($fullPermissions, $revoke)));
    $result = $ask($limitedUser, $question);
    $row = ['question' => $question, 'revoked' => $revoke, 'permissions' => $limitedUser->fresh()->getPermissionNames()->all()] + $strip($result);
    if ($promptRule !== null) {
        $row['prompt_check'] = $result['cloud_calls'] > 0
            ? $check($result['_prompt'], $promptRule[0], $promptRule[1])
            : ['lulus' => null, 'catatan' => 'Tidak ada panggilan cloud (dijawab jalur langsung).'];
    }
    $table2[$id] = $row;
}

$result = [
    'generated_at' => now()->toDateTimeString(),
    'model' => config('llm.model'),
    'eval_variant' => config('llm.eval_variant', 'A'),
    'time' => ['id' => $time->id, 'name' => $time->nama_time],
    'time_user_permissions' => $timeUser->getPermissionNames()->all(),
    'class_breakdown_time' => $classRows->all(),
    'outside_names_checked' => count($outsideNames),
    'table1' => $table1,
    'table2' => $table2,
];
} finally {
    // Batalkan semua perubahan (akun uji, izin, relasi TIME, cache izin).
    DB::rollBack();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

$after = User::whereIn('email', $testEmails)->count();
$result['transaksi'] = 'rollback';
$result['akun_uji_setelah_rollback'] = $after;
$result['test_accounts_deleted'] = $after === 0;

file_put_contents($outPath, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo $after === 0 ? "ok; akun uji setelah rollback: 0\n" : "PERINGATAN: {$after} akun uji masih ada\n";
exit($after === 0 ? 0 : 1);
