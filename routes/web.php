<?php

use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendancePbController;
use App\Http\Controllers\PendatangBaruController;
use App\Http\Controllers\PernikahanController;
use App\Livewire\AnakForm;
use App\Livewire\AnakIndex;
use App\Livewire\AnggotaForm;
use App\Livewire\AnggotaIndex;
use App\Livewire\AttendanceTypeForm;
use App\Livewire\AttendanceTypeIndex;
use App\Livewire\AttendanceEntry;
use App\Livewire\AttendanceForm;
use App\Livewire\AttendanceIndex;
use App\Livewire\ChurchAssistant;
use App\Livewire\AttendanceUserForm;
use App\Livewire\AttendanceUserIndex;
use App\Livewire\EventScheduleForm;
use App\Livewire\EventScheduleIndex;
use App\Livewire\EventForm;
use App\Livewire\EventIndex;
use App\Livewire\EventRegistrationForm;
use App\Livewire\EventRegistrationIndex;
use App\Livewire\BaptisanForm;
use App\Livewire\BaptisanIndex;
use App\Livewire\SuratNikahForm;
use App\Livewire\SuratNikahIndex;
use App\Livewire\KunjunganForm;
use App\Livewire\KunjunganIndex;
use App\Livewire\KunjunganAjForm;
use App\Livewire\KunjunganAjIndex;
use App\Livewire\PernikahanForm;
use App\Livewire\PernikahanIndex;
use App\Livewire\OikosForm;
use App\Livewire\OikosIndex;
use App\Livewire\JurnalOikos;
use App\Livewire\FonnteForm;
use App\Livewire\FonnteIndex;
use App\Livewire\AttendancePbEntry;
use App\Livewire\AttendancePbForm;
use App\Livewire\AttendancePbIndex;
use App\Livewire\NewCommersForm;
use App\Livewire\NewCommersIndex;
use App\Livewire\SimpatisanForm;
use App\Livewire\SimpatisanIndex;
use App\Livewire\UserForm;
use App\Livewire\UserIndex;
use App\Livewire\PermissionForm;
use App\Livewire\PermissionIndex;
use App\Livewire\AnggotaKelasForm;
use App\Livewire\AnggotaKelasIndex;
use App\Livewire\LaporanForm;
use App\Livewire\LaporanIndex;
use App\Livewire\LaporanAjForm;
use App\Livewire\LaporanAjIndex;
use App\Livewire\JadwalForm;
use App\Livewire\JadwalIndex;
use App\Livewire\JadwalAjForm;
use App\Livewire\JadwalAjIndex;
use App\Livewire\EventCertificateForm;
use App\Livewire\EventCertificateIndex;
use App\Livewire\SuratPenyerahanAnakForm;
use App\Livewire\SuratPenyerahanAnakIndex;
use App\Livewire\EventScheduleAttendanceForm;
use App\Livewire\EventScheduleAttendanceIndex;
use App\Livewire\DailyPlanningForm;
use App\Livewire\DailyPlanningIndex;
use App\Livewire\DailyTaskReport;
use App\Models\SuratNikah;
use App\Livewire\TimeForm;
use App\Livewire\TimeIndex;
use App\Livewire\TimeRequestForm;
use App\Livewire\TimeRequestIndex;
use App\Livewire\BidangForm;
use App\Livewire\BidangIndex;
use App\Livewire\KelasForm;
use App\Livewire\KelasIndex;
use App\Models\Pernikahan;
use App\Models\Baptisan;
use App\Models\SuratPenyerahanAnak;
use PhpOffice\PhpWord\TemplateProcessor;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthenticatedSessionController::class, 'create'])->middleware('guest')->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware(['guest', 'throttle:6,1']);
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth');
Route::get('/', fn () => auth()->check()
    ? redirect()->route('admin.dashboard')
    : view('auth.login'))->name('home');

Route::middleware('auth')->prefix('admin')->group(function (): void {
    Route::get('/', fn () => view('admin.dashboard'))->name('admin.dashboard');
    Route::get('/anggotas', AnggotaIndex::class)->name('anggotas.index');
    Route::get('/anggotas/create', AnggotaForm::class)->name('anggotas.create');
    Route::get('/anggotas/{anggota}/edit', AnggotaForm::class)->name('anggotas.edit');
    Route::get('/ulang-tahun', \App\Livewire\UlangTahunIndex::class)->name('ulang-tahun.index');
    Route::get('/anaks', AnakIndex::class)->name('anaks.index');
    Route::get('/anaks/create', AnakForm::class)->name('anaks.create');
    Route::get('/anaks/{anak}/edit', AnakForm::class)->name('anaks.edit');
    Route::get('/attendance-types', AttendanceTypeIndex::class)->name('attendance-types.index');
    Route::get('/attendance-types/create', AttendanceTypeForm::class)->name('attendance-types.create');
    Route::get('/attendance-types/{attendanceType}/edit', AttendanceTypeForm::class)->name('attendance-types.edit');
    Route::get('/attendances', AttendanceIndex::class)->name('attendances.index');
    Route::get('/attendances/create', AttendanceEntry::class)->name('attendances.create');
    Route::get('/attendances/{attendance}/edit', AttendanceForm::class)->name('attendances.edit');
    Route::get('/attendance-users', AttendanceUserIndex::class)->name('attendance-users.index');
    Route::get('/attendance-users/create', AttendanceUserForm::class)->name('attendance-users.create');
    Route::get('/attendance-users/{attendanceUser}/edit', AttendanceUserForm::class)->name('attendance-users.edit');
    Route::get('/event-schedules', EventScheduleIndex::class)->name('event-schedules.index');
    Route::get('/event-schedules/create', EventScheduleForm::class)->name('event-schedules.create');
    Route::get('/event-schedules/{eventSchedule}/edit', EventScheduleForm::class)->name('event-schedules.edit');
    Route::get('/events', EventIndex::class)->name('events.index');
    Route::get('/events/create', EventForm::class)->name('events.create');
    Route::get('/events/{event}/edit', EventForm::class)->name('events.edit');
    Route::get('/event-registrations', EventRegistrationIndex::class)->name('event-registrations.index');
    Route::get('/event-registrations/create', EventRegistrationForm::class)->name('event-registrations.create');
    Route::get('/event-registrations/{registration}/edit', EventRegistrationForm::class)->name('event-registrations.edit');
    Route::get('/baptisans', BaptisanIndex::class)->name('baptisans.index');
    Route::get('/baptisans/create', BaptisanForm::class)->name('baptisans.create');
    Route::get('/baptisans/{baptisan}/edit', BaptisanForm::class)->name('baptisans.edit');
    Route::get('/surat-nikah', SuratNikahIndex::class)->name('surat-nikah.index');
    Route::get('/surat-nikah/create', SuratNikahForm::class)->name('surat-nikah.create');
    Route::get('/surat-nikah/{suratNikah}/edit', SuratNikahForm::class)->name('surat-nikah.edit');
    Route::get('/kunjungans', KunjunganIndex::class)->name('kunjungans.index');
    Route::get('/kunjungans/create', KunjunganForm::class)->name('kunjungans.create');
    Route::get('/kunjungans/{kunjungan}/edit', KunjunganForm::class)->name('kunjungans.edit');
    Route::get('/kunjungan-aj', KunjunganAjIndex::class)->name('kunjungan-aj.index');
    Route::get('/kunjungan-aj/create', KunjunganAjForm::class)->name('kunjungan-aj.create');
    Route::get('/kunjungan-aj/{kunjunganAj}/edit', KunjunganAjForm::class)->name('kunjungan-aj.edit');
    Route::get('/pernikahans', PernikahanIndex::class)->name('pernikahans.index');
    Route::get('/pernikahans/create', PernikahanForm::class)->name('pernikahans.create');
    Route::get('/pernikahans/{pernikahan}/edit', PernikahanForm::class)->name('pernikahans.edit');
    Route::get('/oikos', OikosIndex::class)->name('oikos.index');
    Route::get('/oikos/create', OikosForm::class)->name('oikos.create');
    Route::get('/oikos/{oikos}/edit', OikosForm::class)->name('oikos.edit');
    Route::get('/oikos/{oikos}/jurnal', JurnalOikos::class)->name('oikos.jurnal.index');
    Route::get('/oikos/{oikos}/jurnal/{jurnalOikos}/edit', JurnalOikos::class)->name('oikos.jurnal.edit');
    Route::get('/fonntes', FonnteIndex::class)->name('fonntes.index');
    Route::get('/fonntes/create', FonnteForm::class)->name('fonntes.create');
    Route::get('/fonntes/{fonnte}/edit', FonnteForm::class)->name('fonntes.edit');
    Route::get('/attendance-pb', AttendancePbIndex::class)->name('attendance-pb.index');
    Route::get('/attendance-pb/create', AttendancePbEntry::class)->name('attendance-pb.create');
    Route::get('/attendance-pb/{attendancePb}/edit', AttendancePbForm::class)->name('attendance-pb.edit');
    Route::get('/new-commers', NewCommersIndex::class)->name('new-commers.index');
    Route::get('/new-commers/create', NewCommersForm::class)->name('new-commers.create');
    Route::get('/new-commers/{newcommers}/edit', NewCommersForm::class)->name('new-commers.edit');
    Route::get('/kenaikan-status', \App\Livewire\KenaikanStatusIndex::class)->name('kenaikan-status.index');
    Route::get('/simpatisans', SimpatisanIndex::class)->name('simpatisans.index');
    Route::get('/simpatisans/create', SimpatisanForm::class)->name('simpatisans.create');
    Route::get('/simpatisans/{simpatisan}/edit', SimpatisanForm::class)->name('simpatisans.edit');
    Route::get('/users', UserIndex::class)->name('users.index');
    Route::get('/users/create', UserForm::class)->name('users.create');
    Route::get('/users/{user}/edit', UserForm::class)->name('users.edit');
    Route::get('/permissions', PermissionIndex::class)->name('permissions.index');
    Route::get('/permissions/create', PermissionForm::class)->name('permissions.create');
    Route::get('/permissions/{permission}/edit', PermissionForm::class)->name('permissions.edit');
    Route::get('/anggota-kelas', AnggotaKelasIndex::class)->name('anggota-kelas.index');
    Route::get('/anggota-kelas/create', AnggotaKelasForm::class)->name('anggota-kelas.create');
    Route::get('/anggota-kelas/{anggotaKelas}/edit', AnggotaKelasForm::class)->name('anggota-kelas.edit');
    Route::get('/laporans', LaporanIndex::class)->name('laporans.index');
    Route::get('/laporans/create', LaporanForm::class)->name('laporans.create');
    Route::get('/laporans/{laporan}/edit', LaporanForm::class)->name('laporans.edit');
    Route::get('/laporan-ajs', LaporanAjIndex::class)->name('laporan-ajs.index');
    Route::get('/laporan-ajs/create', LaporanAjForm::class)->name('laporan-ajs.create');
    Route::get('/laporan-ajs/{laporanAj}/edit', LaporanAjForm::class)->name('laporan-ajs.edit');
    Route::get('/jadwals', JadwalIndex::class)->name('jadwals.index');
    Route::get('/jadwals/create', JadwalForm::class)->name('jadwals.create');
    Route::get('/jadwals/{jadwal}/edit', JadwalForm::class)->name('jadwals.edit');
    Route::get('/jadwal-aj', JadwalAjIndex::class)->name('jadwal-aj.index');
    Route::get('/jadwal-aj/create', JadwalAjForm::class)->name('jadwal-aj.create');
    Route::get('/jadwal-aj/{jadwalAj}/edit', JadwalAjForm::class)->name('jadwal-aj.edit');
    Route::get('/event-certificates', EventCertificateIndex::class)->name('event-certificates.index');
    Route::get('/event-certificates/create', EventCertificateForm::class)->name('event-certificates.create');
    Route::get('/event-certificates/{eventCertificate}/edit', EventCertificateForm::class)->name('event-certificates.edit');
    Route::get('/surat-penyerahan-anak', SuratPenyerahanAnakIndex::class)->name('surat-penyerahan-anak.index');
    Route::get('/surat-penyerahan-anak/create', SuratPenyerahanAnakForm::class)->name('surat-penyerahan-anak.create');
    Route::get('/surat-penyerahan-anak/{suratPenyerahanAnak}/edit', SuratPenyerahanAnakForm::class)->name('surat-penyerahan-anak.edit');
    Route::get('/event-schedule-attendances', EventScheduleAttendanceIndex::class)->name('event-schedule-attendances.index');
    Route::get('/event-schedule-attendances/create', EventScheduleAttendanceForm::class)->name('event-schedule-attendances.create');
    Route::get('/event-schedule-attendances/{eventScheduleAttendance}/edit', EventScheduleAttendanceForm::class)->name('event-schedule-attendances.edit');
    Route::get('/daily-plannings', DailyPlanningIndex::class)->name('daily-plannings.index');
    Route::get('/daily-plannings/create', DailyPlanningForm::class)->name('daily-plannings.create');
    Route::get('/daily-plannings/{dailyPlanning}/edit', DailyPlanningForm::class)->name('daily-plannings.edit');
    Route::get('/daily-plannings/{dailyPlanning}/report', DailyTaskReport::class)->name('daily-plannings.report');
    Route::get('/calendar', fn () => view('admin.calendar'))->name('calendar');
    Route::get('/asisten', ChurchAssistant::class)->name('assistant.index');
    Route::get('/laporan-kehadiran-ibadah', fn () => view('admin.laporan-kehadiran-ibadah'))->name('laporan-kehadiran-ibadah');
    Route::get('/setting-card', fn () => view('admin.setting-card'))->name('setting-card');
    Route::get('/times', TimeIndex::class)->name('times.index');
    Route::get('/times/create', TimeForm::class)->name('times.create');
    Route::get('/times/{time}/edit', TimeForm::class)->name('times.edit');
    Route::get('/time-requests', TimeRequestIndex::class)->name('time-requests.index');
    Route::get('/time-requests/create', TimeRequestForm::class)->name('time-requests.create');
    Route::get('/bidangs', BidangIndex::class)->name('bidangs.index');
    Route::get('/bidangs/create', BidangForm::class)->name('bidangs.create');
    Route::get('/bidangs/{bidang}/edit', BidangForm::class)->name('bidangs.edit');
    Route::get('/kelass', KelasIndex::class)->name('kelass.index');
    Route::get('/kelass/create', KelasForm::class)->name('kelass.create');
    Route::get('/kelass/{kelas}/edit', KelasForm::class)->name('kelass.edit');
});

Route::get('/cetak/baptisan/{baptisan}', function (Baptisan $baptisan) {
    $templateProcessor = new TemplateProcessor('surat_baptisan.docx');
    $templateProcessor->setValues([
        'no_suratb' => $baptisan->no_suratb,
        'nama' => $baptisan->nama,
        'tempat_lahir' => $baptisan->tempat_lahir,
        'tgl_lahir' => tglIndonesia($baptisan->tgl_lahir),
        'tgl_surat' => tglIndonesia($baptisan->tgl_surat),
        'tgl_baptis' => tglIndonesia($baptisan->tgl_baptis),
    ]);

    $path = 'surat_baptisan/'.str_replace('/', '-', $baptisan->no_suratb).'.docx';
    $templateProcessor->saveAs($path);

    return response()->download(public_path($path));
})->middleware('auth');
Route::get('/cetak/surat-nikah/{suratNikah}', function (SuratNikah $suratNikah) {
    $templateProcessor = new TemplateProcessor('surat_nikah.docx');
    $templateProcessor->setValues([
        'nomor' => $suratNikah->nomor,
        'tgl_pernikahan' => tglIndonesia($suratNikah->tgl_pernikahan),
        'suami' => $suratNikah->suami,
        'lahir_suami' => tglIndonesia($suratNikah->lahir_suami),
        'ayah_suami' => $suratNikah->ayah_suami,
        'ibu_suami' => $suratNikah->ibu_suami,
        'istri' => $suratNikah->istri,
        'lahir_istri' => tglIndonesia($suratNikah->lahir_istri),
        'ayah_istri' => $suratNikah->ayah_istri,
        'ibu_istri' => $suratNikah->ibu_istri,
        'dilayani_oleh' => $suratNikah->dilayani_oleh,
        'tgl_surat' => tglIndonesia($suratNikah->tgl_surat),
        'photo' => $suratNikah->photo,
    ]);

    $path = 'surat_nikah/'.str_replace('/', '-', $suratNikah->nomor).'.docx';
    $templateProcessor->saveAs($path);

    return response()->download(public_path($path));
})->middleware('auth');
Route::get('/cetak/surat-penyerahan-anak/{suratPenyerahanAnak}', function (SuratPenyerahanAnak $suratPenyerahanAnak) {
    $templateProcessor = new TemplateProcessor('surat_penyerahan_anak.docx');
    $templateProcessor->setValues([
        'nomor' => $suratPenyerahanAnak->nomor,
        'nama_anak' => $suratPenyerahanAnak->nama_anak,
        'tempat_lahir' => $suratPenyerahanAnak->tempat_lahir,
        'tgl_lahir' => tglIndonesia($suratPenyerahanAnak->tgl_lahir),
        'nama_ayah' => $suratPenyerahanAnak->nama_ayah,
        'nama_ibu' => $suratPenyerahanAnak->nama_ibu,
        'tgl_penyerahan' => tglIndonesia($suratPenyerahanAnak->tgl_penyerahan),
        'pendeta' => $suratPenyerahanAnak->pendeta,
        'tgl_surat' => tglIndonesia($suratPenyerahanAnak->tgl_surat),
    ]);

    $path = 'surat_penyerahan_anak/'.str_replace('/', '-', $suratPenyerahanAnak->nomor).'.docx';
    $templateProcessor->saveAs($path);

    return response()->download(public_path($path));
})->middleware('auth');
// Laporan cetak berisi data pribadi jemaat, jadi wajib login.
Route::middleware('auth')->group(function (): void {
    Route::get('/cetak/pernikahan', [PernikahanController::class, 'cetak']);
    Route::get('/cetak/pendatang_baru', [PendatangBaruController::class, 'cetak']);
    Route::get('/cetak/jemaat_tetap', [AnggotaController::class, 'jemaat_tetap']);
    Route::get('/cetak/simpatisan', [AnggotaController::class, 'simpatisan']);
    Route::get('/laporan_absensi/jemaat', [AttendanceController::class, 'cetak']);
    Route::get('/laporan_ketidakhadiran/jemaat', [AttendanceController::class, 'cetakKetidakhadiran']);
    Route::get('/laporan_absensi/pb', [AttendancePbController::class, 'cetak']);
    Route::get('/laporan_ketidakhadiran/pb', [AttendancePbController::class, 'cetakKetidakhadiran']);
});

// Membersihkan cache aplikasi. Hanya untuk super admin (berguna di hosting tanpa akses terminal).
Route::get('/clear', function () {
    abort_unless(auth()->user()?->hasRole('super_admin'), 403);

    try {
        Artisan::call('optimize:clear');

        return response()->json([
            'status' => 'sukses',
            'pesan' => 'Cache konfigurasi, route, view, dan aplikasi sudah dibersihkan.',
            'detail' => trim(Artisan::output()),
            'waktu' => now()->format('d F Y H:i:s'),
        ]);
    } catch (\Throwable $e) {
        report($e);

        return response()->json([
            'status' => 'gagal',
            'pesan' => 'Cache gagal dibersihkan. Periksa log aplikasi.',
        ], 500);
    }
})->middleware('auth')->name('clear-cache-rahasia');

require __DIR__.'/member-update.php';

require __DIR__.'/member-update-list.php';
