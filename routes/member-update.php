<?php

use App\Http\Controllers\MemberUpdateSubmissionController;
use Illuminate\Support\Facades\Route;

Route::prefix('pemutakhiran-data')
    ->name('member-update.')
    ->group(function () {
        Route::get('/', [MemberUpdateSubmissionController::class, 'create'])
            ->name('create');

        Route::post('/', [MemberUpdateSubmissionController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('store');

        Route::get('/berhasil/{submissionCode}', [MemberUpdateSubmissionController::class, 'success'])
            ->where('submissionCode', 'JMT-[0-9]{8}-[A-Z0-9]{7}')
            ->name('success');
    });
