<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\MemberProgressionService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('members:apply-progress-rules', function (MemberProgressionService $progression): void {
    $result = $progression->apply();

    $this->info('Pendatang menjadi simpatisan: '.$result['newcomers_promoted']);
    $this->info('Simpatisan menjadi Jemaat Tetap: '.$result['sympathizers_promoted']);
    $this->info('Profil pendatang belum lengkap: '.$result['profiles_incomplete']);
})->purpose('Apply attendance-based member progression rules');

Schedule::command('members:apply-progress-rules')
    ->dailyAt('02:00')
    ->timezone(config('app.timezone'));
