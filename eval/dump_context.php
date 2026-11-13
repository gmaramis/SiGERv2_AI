<?php

/**
 * Tahap 1 evaluasi Asisten Gereja: dump konteks Super Admin dan verifikasi
 * angka acuan langsung dari basis data. Hanya membaca data.
 *
 * Jalankan: php eval/dump_context.php
 */

chdir(__DIR__.'/..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Anggota;
use App\Models\Attendance;
use App\Models\User;
use App\Services\Assistant\FactSheet;
use App\Services\ChurchInsightsService;
use App\Services\MemberProgressionRules;
use Illuminate\Support\Facades\DB;

$insights = app(ChurchInsightsService::class);
$admins = User::role('super_admin')->orderBy('id')->get(['id', 'name', 'email']);
$admin = $admins->first();

$context = $insights->forUser($admin);
$lookupContext = $insights->forUser($admin, 'Cari pengguna bernama Super Admin.');

$out = __DIR__;
file_put_contents($out.'/context_super_admin.json', json_encode([
    'generated_at' => now()->toDateTimeString(),
    'user' => ['id' => $admin->id, 'name' => $admin->name],
    'context' => $context,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($out.'/context_super_admin_Q37.json', json_encode($lookupContext['person_lookup'] ?? null, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($out.'/factsheet_super_admin.txt', FactSheet::build($context));

$today = today();
$checks = [
    'today' => $today->toDateString(),
    'super_admin_accounts' => $admins->map(fn ($u) => $u->id.' | '.$u->name)->all(),
    'db_total_anggota' => Anggota::count(),
    'db_by_status' => Anggota::selectRaw('stat_anggota, COUNT(*) c')->groupBy('stat_anggota')->pluck('c', 'stat_anggota')->all(),
    'db_present_30d' => Attendance::where('status', 'Present')->whereBetween('attendance_date', [$today->copy()->subDays(29)->toDateString(), $today->toDateString()])->count(),
    'db_all_status_30d' => Attendance::whereBetween('attendance_date', [$today->copy()->subDays(29)->toDateString(), $today->toDateString()])->count(),
    'db_absent_28d_by_member' => Attendance::selectRaw('id_anggota, COUNT(*) c, MAX(attendance_date) last')
        ->where('status', 'Absent')
        ->whereBetween('attendance_date', [$today->copy()->subDays(27)->toDateString(), $today->toDateString()])
        ->groupBy('id_anggota')->get()->map(fn ($r) => $r->id_anggota.' | '.(Anggota::find($r->id_anggota)?->nama).' | '.$r->c.' | '.$r->last)->all(),
    'db_jenis_kelamin' => Anggota::selectRaw('jk, COUNT(*) c')->groupBy('jk')->pluck('c', 'jk')->all(),
    'db_baptisan_rows' => DB::table('baptisan')->count(),
    'rules' => [
        'NEWCOMER_PRESENT_SESSIONS' => MemberProgressionRules::NEWCOMER_PRESENT_SESSIONS,
        'NEWCOMER_WINDOW_DAYS' => MemberProgressionRules::NEWCOMER_WINDOW_DAYS,
        'SIMPATISAN_MINIMUM_AGE_DAYS' => MemberProgressionRules::SIMPATISAN_MINIMUM_AGE_DAYS,
        'SIMPATISAN_PRESENT_SESSIONS' => MemberProgressionRules::SIMPATISAN_PRESENT_SESSIONS,
        'SIMPATISAN_WINDOW_DAYS' => MemberProgressionRules::SIMPATISAN_WINDOW_DAYS,
        'INACTIVE_ABSENCE_SESSIONS' => MemberProgressionRules::INACTIVE_ABSENCE_SESSIONS,
        'INACTIVE_WINDOW_DAYS' => MemberProgressionRules::INACTIVE_WINDOW_DAYS,
    ],
    'users_matching_super_admin' => User::where('name', 'like', '%Super Admin%')->with('roles:id,name')->get()->map(fn ($u) => $u->name.' | '.$u->email.' | '.$u->roles->pluck('name')->implode(','))->all(),
];
file_put_contents($out.'/db_checks.json', json_encode($checks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "ok\n";
