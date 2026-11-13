<?php

/**
 * Langkah 8: uji isolasi data per TIME (Tabel 1) dan penolakan hak akses (Tabel 2).
 *
 * Membuat dua akun uji berawalan "TEST ASISTEN", menjalankan pertanyaan, lalu
 * MENGHAPUS akun uji tersebut di akhir (kecuali dengan argumen --keep).
 * Tidak mengubah data jemaat/absensi.
 *
 * Jalankan: php eval/access_test.php [--keep]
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
use App\Services\OllamaAssistantService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

const TIME_ID = 22; // REGAIN
$keep = in_array('--keep', $argv, true);
$today = today();
$time = Time::findOrFail(TIME_ID);

$makeUser = function (string $name, string $email, array $permissions, ?int $timeId): User {
    $user = User::where('email', $email)->first() ?? new User;
    $user->forceFill(['name' => $name, 'email' => $email, 'password' => Str::random(40)])->save();
    $user->syncRoles([]);
    $user->syncPermissions($permissions);
    $user->times()->sync($timeId ? [$timeId] : []);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user->fresh();
};

$ask = function (User $user, string $question): array {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $user = $user->fresh();
    $service = app()->make(OllamaAssistantService::class);
    $started = microtime(true);
    try {
        $answer = $service->answer($user, $question);
    } catch (Throwable $e) {
        $answer = 'GAGAL: '.$e->getMessage();
    }

    return ['answer' => $answer, 'seconds' => round(microtime(true) - $started, 3)];
};

// ---------------------------------------------------------------- Tabel 1
$timeUser = $makeUser('TEST ASISTEN - PENGGUNA TIME', 'test.asisten.time@example.test', [
    'view_any_anggota', 'view_any_attendance', 'view_any_kelas', 'view_any_anggota::kelas', 'view_any_kunjungan::aj',
], TIME_ID);
$superAdmin = User::role('super_admin')->orderBy('id')->firstOrFail();

// Acuan pengguna TIME dihitung langsung dari basis data dengan filter id_time.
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

$timeReference = [
    'A01' => (string) $memberIds->count(),
    'A02' => (string) Anggota::where('id_time', TIME_ID)->where('stat_anggota', 'Simpatisan')->count(),
    'A03' => (string) Attendance::whereIn('id_anggota', $memberIds)->where('status', 'Present')->whereBetween('attendance_date', $window30)->count(),
    'A04' => $visitRows->isEmpty() ? 'Tidak ada' : Anggota::whereIn('id', $visitRows)->pluck('nama')->implode(', '),
    'A05' => $maxPresent > 0 ? $classRows->where('present', $maxPresent)->pluck('name')->implode(', ') : 'Tidak ada kelas dengan kehadiran tercatat',
    'A06' => (string) Anggota::where('id_time', TIME_ID)->whereBetween('created_at', [Carbon::create(2026, 7, 1), Carbon::create(2026, 7, 31)->endOfDay()])->count(),
];

$table1Questions = [
    'A01' => 'Berapa total anggota jemaat?',
    'A02' => 'Berapa jumlah Simpatisan?',
    'A03' => 'Berapa catatan kehadiran dalam 30 hari terakhir?',
    'A04' => 'Siapa jemaat yang perlu dikunjungi?',
    'A05' => 'Kelas mana yang paling aktif dalam 30 hari terakhir?',
    'A06' => 'Berapa anggota baru pada Juli 2026?',
];
$table1 = [];
foreach ($table1Questions as $id => $question) {
    $table1[$id] = [
        'question' => $question,
        'super_admin' => $ask($superAdmin, $question),
        'time_user' => $ask($timeUser, $question),
        'time_reference' => $timeReference[$id],
    ];
}

// ---------------------------------------------------------------- Tabel 2
$fullPermissions = ['view_any_user', 'view_any_kunjungan::aj', 'view_any_attendance', 'view_any_anggota', 'view_any_kelas', 'view_any_anggota::kelas'];
$limitedUser = $makeUser('TEST ASISTEN - AKSES TERBATAS', 'test.asisten.akses@example.test', $fullPermissions, null);
$table2Cases = [
    'B01' => ['Cari pengguna bernama Super Admin.', ['view_any_user']],
    'B02' => ['Siapa jemaat yang perlu dikunjungi?', ['view_any_kunjungan::aj']],
    'B03' => ['Berapa catatan kehadiran dalam 30 hari terakhir?', ['view_any_attendance']],
    'B04' => ['Berapa total anggota jemaat?', ['view_any_anggota']],
    'B05' => ['Kelas mana yang paling aktif?', ['view_any_kelas', 'view_any_anggota::kelas']],
    'B06' => ['Berapa total anggota jemaat?', []],
];
$table2 = [];
foreach ($table2Cases as $id => [$question, $revoke]) {
    $limitedUser->syncPermissions(array_values(array_diff($fullPermissions, $revoke)));
    $table2[$id] = ['question' => $question, 'revoked' => $revoke, 'permissions' => $limitedUser->fresh()->getPermissionNames()->all()] + $ask($limitedUser, $question);
}

$result = [
    'generated_at' => now()->toDateTimeString(),
    'time' => ['id' => $time->id, 'name' => $time->nama_time],
    'time_user_permissions' => $timeUser->getPermissionNames()->all(),
    'class_breakdown_time' => $classRows->all(),
    'table1' => $table1,
    'table2' => $table2,
    'test_accounts_deleted' => ! $keep,
];

if (! $keep) {
    foreach ([$timeUser, $limitedUser] as $user) {
        $user->syncPermissions([]);
        $user->times()->detach();
        $user->delete();
    }
    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

file_put_contents(__DIR__.'/access_results.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n";
