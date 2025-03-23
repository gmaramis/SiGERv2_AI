<?php

use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendancePbController;
use App\Http\Controllers\PendatangBaruController;
use App\Http\Controllers\PernikahanController;
use App\Models\Pernikahan;
use Illuminate\Support\Facades\Route;

Route::get('/cetak/pernikahan', [PernikahanController::class, 'cetak']);
Route::get('/cetak/pendatang_baru', [PendatangBaruController::class, 'cetak']);
Route::get('/cetak/jemaat_tetap', [AnggotaController::class, 'jemaat_tetap']);
Route::get('/cetak/simpatisan', [AnggotaController::class, 'simpatisan']);
Route::get('/laporan_absensi/jemaat', [AttendanceController::class, 'cetak']);
Route::get('/laporan_ketidakhadiran/jemaat', [AttendanceController::class, 'cetakKetidakhadiran']);
Route::get('/laporan_absensi/pb', [AttendancePbController::class, 'cetak']);
Route::get('/laporan_ketidakhadiran/pb', [AttendancePbController::class, 'cetakKetidakhadiran']);
