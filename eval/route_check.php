<?php

// Memeriksa pertanyaan mana yang dijawab jalur langsung (tanpa model). Hanya membaca data.
chdir(__DIR__.'/..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$questions = json_decode(file_get_contents($argv[1]), true);
$user = App\Models\User::find(2);
$service = app(App\Services\OllamaAssistantService::class);
$insights = app(App\Services\ChurchInsightsService::class);
$direct = new ReflectionMethod($service, 'directAnswer');

foreach ($questions as $id => $q) {
    $context = $insights->forUser($user, $q);
    if (isset($context['person_lookup'])) {
        $route = 'LOOKUP';
        $answer = '';
    } else {
        $answer = $direct->invoke($service, $user, $q, $q, $context);
        $route = $answer === null ? 'MODEL' : 'DIRECT';
    }
    echo $id."\t".$route."\t".str_replace("\n", ' / ', (string) $answer)."\n";
}
