<?php

/**
 * Dump konteks Super Admin dan lembar fakta (penuh + minimisasi) sebagai sumber pemeriksa angka halusinasi.
 * Hanya membaca data. Keluaran berisi data jemaat asli: simpan di folder run (di-gitignore).
 *
 * Jalankan: php eval/sets/dump_konteks.php --out=eval/run_2026-11-18
 */

chdir(__DIR__.'/../..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Services\Assistant\FactSheet;
use App\Services\ChurchInsightsService;
use App\Services\LlmAssistantService;

$outArg = collect($argv)->first(fn ($a) => str_starts_with($a, '--out='));
$out = base_path(substr((string) $outArg, 6));

$admin = User::role('super_admin')->orderBy('id')->firstOrFail();
$context = app(ChurchInsightsService::class)->forUser($admin);
$service = app(LlmAssistantService::class);
$minimized = (new ReflectionMethod($service, 'minimizeContext'))->invoke($service, $context, 'Bagaimana kondisi pelayanan?');
$named = (new ReflectionMethod($service, 'minimizeContext'))->invoke($service, $context, 'Siapa saja?');

file_put_contents($out.'/konteks_super_admin.json', json_encode(['dibuat' => now()->toDateTimeString(), 'context' => $context], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($out.'/lembar_fakta.txt', FactSheet::build($named));
file_put_contents($out.'/lembar_fakta_minimisasi.txt', FactSheet::build($minimized));
file_put_contents($out.'/konteks_json_minimisasi.txt', json_encode($minimized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n".json_encode($named, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo "ok\n";
