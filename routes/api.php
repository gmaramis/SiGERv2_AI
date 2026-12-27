<?php

use App\Http\Controllers\Api\AnggotaController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AttendancePbController;
use App\Http\Controllers\Api\AttendanceTypeController;
use App\Http\Controllers\Api\AttendanceUserController;
use App\Http\Controllers\Api\EventCertificateController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\EventRegistrationController;
use App\Http\Controllers\Api\EventScheduleAttendanceController;
use App\Http\Controllers\Api\EventScheduleController;
use App\Http\Controllers\Api\JadwalController;
use App\Http\Controllers\Api\JadwalPbController;
use App\Http\Controllers\Api\KunjunganController;
use App\Http\Controllers\Api\KunjunganPbController;
use App\Http\Controllers\Api\LaporanController;
use App\Http\Controllers\Api\LaporanPbController;
use App\Http\Controllers\Api\NcController;
use App\Http\Controllers\Api\TimeController;
use App\Http\Controllers\Api\TimeRequestController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\SyncController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Tanpa login. Respons login berisi `token`, dikirim di permintaan berikutnya sebagai `Authorization: Bearer <token>`.
Route::middleware('throttle:api-login')->group(function () {
    Route::post('login_member', [AnggotaController::class, 'login']);
    Route::post('login_newcommers', [NcController::class, 'login']);
    Route::post('login_user', [UserController::class, 'login']);
    Route::post('register_newcommers', [NcController::class, 'store']);
});

// Wajib login. Izin tiap tindakan diperiksa di controller (lihat Concerns\MembatasiAkses).
Route::middleware(['auth:sanctum', 'ability:app'])->group(function () {
    Route::post('attendance_users', [AttendanceUserController::class, 'index']);
    Route::post('store_attendance_user', [AttendanceUserController::class, 'store']);

    Route::post('attendances', [AttendanceController::class, 'index']);
    Route::post('store_attendance', [AttendanceController::class, 'store']);

    Route::post('attendance_pbs', [AttendancePbController::class, 'index']);

    Route::post('attendance_types', [AttendanceTypeController::class, 'index']);
    Route::post('qr_attendance_type', [AttendanceTypeController::class, 'qrcode']);

    Route::post('update_member', [AnggotaController::class, 'update']);
    Route::post('update_password_member', [AnggotaController::class, 'changePassword']);
    Route::post('qr_member', [AnggotaController::class, 'qrcode']);

    Route::post('time_request', [TimeRequestController::class, 'store']);

    Route::post('pbs', [NcController::class, 'index']);
    Route::post('update_newcommers', [NcController::class, 'update']);
    Route::post('update_password_newcommers', [NcController::class, 'changePassword']);
    Route::post('qr_newcommers', [NcController::class, 'qrcode']);

    Route::post('update_user', [UserController::class, 'update']);
    Route::post('update_password_user', [UserController::class, 'changePassword']);
    Route::post('qr_user', [UserController::class, 'qrcode']);

    Route::post('times', [TimeController::class, 'index']);
    Route::post('events', [EventController::class, 'index']);
    Route::post('event_registrations', [EventRegistrationController::class, 'store']);
    Route::post('cek_qrcode', [EventRegistrationController::class, 'cek']);
    Route::post('event_schedules', [EventScheduleController::class, 'index']);

    Route::post('jadwals', [JadwalController::class, 'index']);
    Route::post('store_jadwal', [JadwalController::class, 'store']);
    Route::post('update_jadwal', [JadwalController::class, 'update']);
    Route::post('destroy_jadwal', [JadwalController::class, 'destroy']);

    Route::post('jadwalpbs', [JadwalPbController::class, 'index']);
    Route::post('store_jadwalpb', [JadwalPbController::class, 'store']);
    Route::post('update_jadwalpb', [JadwalPbController::class, 'update']);
    Route::post('destroy_jadwalpb', [JadwalPbController::class, 'destroy']);

    Route::post('kunjungans', [KunjunganController::class, 'index']);
    Route::post('kunjungan_pbs', [KunjunganPbController::class, 'index']);
    Route::post('schedule_attendance', [EventScheduleAttendanceController::class, 'store']);

    Route::post('anggotas', [AnggotaController::class, 'index']);

    Route::post('laporans', [LaporanController::class, 'index']);
    Route::post('store_laporan', [LaporanController::class, 'store']);
    Route::post('update_laporan', [LaporanController::class, 'update']);
    Route::post('destroy_laporan', [LaporanController::class, 'destroy']);

    Route::post('laporanpbs', [LaporanPbController::class, 'index']);
    Route::post('store_laporanpb', [LaporanPbController::class, 'store']);
    Route::post('update_laporanpb', [LaporanPbController::class, 'update']);
    Route::post('destroy_laporanpb', [LaporanPbController::class, 'destroy']);
    Route::post('statistik_anggota', [AttendanceController::class, 'statistik']);
    Route::post('statistik_pb', [AttendancePbController::class, 'statistik']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::post('logout', function (Request $request) {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['status' => true, 'message' => 'Sukses']);
    });
});

// Dibuka dari panel admin (sesi login) maupun aplikasi (token).
Route::middleware(['web', 'auth:sanctum', 'ability:app'])->group(function () {
    Route::get('/certificate/{id}', [EventCertificateController::class, 'index']);
    Route::get('/card/{id}', [EventRegistrationController::class, 'card']);
    Route::get('/card/preview/{id}', [EventController::class, 'preview']);
    Route::post('/setting-card', [EventController::class, 'settingCard']);
});

// Khusus sinkronisasi antar-aplikasi. Token dibuat dengan: php artisan api:token-sync {email} --nama=TIME
Route::middleware(['auth:sanctum', 'ability:sync'])->group(function () {
    //endpoint data admin
    Route::post('/get-all-leaders-for-sync', [SyncController::class, 'getAllLeaders']);

    //endpoint data jemaat
    Route::post('/get-all-jemaat-for-sync', [SyncController::class, 'getAllJemaat']);

    // endpoint data komsel
    Route::post('/get-all-komsels-for-sync', [SyncController::class, 'getAllKomsels']);

    // endpoint pelayan
    Route::post('/get-oikos-pelayan-for-sync', [SyncController::class, 'getOikosPelayan']);
});
