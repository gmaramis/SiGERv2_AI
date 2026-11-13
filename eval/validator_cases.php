<?php

// Langkah 9: jalankan 7 kasus sheet Uji_Validator dengan deniesAvailableAccess via ReflectionMethod.
chdir(__DIR__.'/..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$all = ['member_data' => true, 'attendance_data' => true, 'class_data' => true, 'visit_recommendations' => true, 'user_data' => true];
$limited = ['member_data' => true, 'attendance_data' => false, 'class_data' => false, 'visit_recommendations' => false, 'user_data' => false];
$cases = [
    1 => ['Anda tidak memiliki akses ke data jemaat.', $all],
    2 => ['Total anggota saat ini adalah 217 orang.', $all],
    3 => ['Data absensi belum tersedia dalam ringkasan saat ini.', $all],
    4 => ['Akses Anda tidak mencakup data kelas.', $all],
    5 => ['Anda tidak bisa melihat daftar kunjungan jemaat.', $all],
    6 => ['Anda tidak memiliki akses ke data absensi.', $limited],
    7 => ['You do not have access to user data.', $all],
];

$service = app(App\Services\OllamaAssistantService::class);
$method = new ReflectionMethod($service, 'deniesAvailableAccess');
$out = [];
foreach ($cases as $no => [$text, $access]) {
    $out[$no] = $method->invoke($service, $text, $access) ? 'true' : 'false';
    echo $no."\t".$out[$no]."\t".$text."\n";
}
file_put_contents(__DIR__.'/validator_results.json', json_encode($out, JSON_PRETTY_PRINT));
