<?php

use App\Http\Controllers\MemberUpdateListController;
use Illuminate\Support\Facades\Route;

/*
 * Daftar pengajuan pemutakhiran data jemaat.
 * URL: /daftar-pemutakhiran
 *
 * Berisi data pribadi jemaat sehingga wajib login dan memerlukan izin
 * melihat data jemaat (view_any_anggota). Formulir pengisian publik tetap
 * tersedia di /pemutakhiran-data.
 */
Route::prefix('daftar-pemutakhiran')
    ->middleware(['auth', 'can:view_any_anggota'])
    ->name('member-update-list.')
    ->group(function () {
        Route::get('/', [MemberUpdateListController::class, 'index'])
            ->name('index');

        Route::post('/hapus-massal', [MemberUpdateListController::class, 'bulkDestroy'])
            ->name('bulk-destroy');

        Route::get('/{submission}', [MemberUpdateListController::class, 'show'])
            ->whereNumber('submission')
            ->name('show');

        Route::get('/{submission}/edit', [MemberUpdateListController::class, 'edit'])
            ->whereNumber('submission')
            ->name('edit');

        Route::put('/{submission}', [MemberUpdateListController::class, 'update'])
            ->whereNumber('submission')
            ->name('update');
            
        Route::post('/{submission}/sync-create', [MemberUpdateListController::class, 'syncCreate'])
            ->whereNumber('submission')
            ->name('sync-create');
            
        Route::post('/{submission}/sync-update', [MemberUpdateListController::class, 'syncUpdate'])
            ->whereNumber('submission')
            ->name('sync-update');
            
        Route::delete('/{submission}', [MemberUpdateListController::class, 'destroy'])
            ->whereNumber('submission')
            ->name('destroy');
    });
