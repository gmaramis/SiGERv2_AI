<?php

namespace Tests\Feature;

use App\Livewire\AttendanceEntry;
use App\Livewire\AttendanceForm;
use App\Livewire\AttendanceIndex;
use App\Livewire\AttendancePbEntry;
use App\Livewire\AttendancePbForm;
use App\Livewire\AttendancePbIndex;
use App\Models\Anggota;
use App\Models\Attendance;
use App\Models\AttendancePb;
use App\Models\AttendanceType;
use App\Models\NewCommers;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Memakai basis data SQLite sementara di memori, jadi tidak menyentuh data asli.
 */
class AttendanceEntryTest extends TestCase
{
    private AttendanceType $service;

    private AttendanceType $oldService;

    private array $denied = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.absensi_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'database.default' => 'absensi_test', 'app.church_timezone' => 'Asia/Makassar']);

        $this->artisan('migrate', ['--database' => 'absensi_test', '--path' => 'database/migrations/2024_04_18_134340_create_permission_tables.php']);
        Schema::create('time', function (Blueprint $table) {
            $table->id();
            $table->string('nama_time');
        });
        Schema::create('anggota', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('stat_anggota')->nullable();
            $table->unsignedBigInteger('id_time')->nullable();
            $table->timestamps();
        });
        Schema::create('attendance_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        foreach (['attendances', 'attendance_pb'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_anggota');
                $table->unsignedBigInteger('id_attendance_type');
                $table->date('attendance_date');
                $table->time('attendance_time');
                $table->string('status');
                $table->timestamps();
            });
        }
        Schema::create('newcommers', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->date('tgl_datang')->nullable();
            $table->unsignedBigInteger('converted_anggota_id')->nullable();
            $table->timestamps();
        });

        Gate::before(fn ($user, string $ability) => ! in_array($ability, $this->denied, true));
        $this->actingAs((new User)->forceFill(['id' => 1, 'name' => 'Petugas']));

        // Minggu 27 Des 2026 pukul 00.30 WITA masih Sabtu menurut UTC.
        $this->travelTo('2026-12-26 16:30:00');

        $this->oldService = AttendanceType::create(['name' => 'Ibadah Paskah']);
        $this->service = AttendanceType::create(['name' => 'Ibadah Raya 1']);
    }

    protected function tearDown(): void
    {
        DB::purge('absensi_test');
        parent::tearDown();
    }

    public function test_search_matches_the_start_of_any_word_in_the_name(): void
    {
        foreach (['Jessica Oley', 'Olefina Umpama', 'Soleman Rekaan', 'Budi Jessen Contoh'] as $name) {
            $this->member($name);
        }
        $page = Livewire::test(AttendanceEntry::class);

        $page->set('search', 'ole')->assertSee('Jessica Oley')->assertSee('Olefina Umpama')->assertDontSee('Soleman Rekaan');
        $page->set('search', 'jess')->assertSee('Jessica Oley')->assertSee('Budi Jessen Contoh')->assertDontSee('Olefina Umpama');
        $page->set('search', 'jess ol')->assertSee('Jessica Oley')->assertDontSee('Budi Jessen Contoh');
        $page->set('search', '%%')->assertDontSee('Jessica Oley')->assertSee('Ketik minimal 2 huruf.');
    }

    public function test_same_day_entry_uses_the_current_church_time(): void
    {
        $member = $this->member('Jessica Oley');

        Livewire::test(AttendanceEntry::class)
            ->assertSet('attendance_date', '2026-12-27')
            ->call('chooseType', $this->service->id)
            ->set('search', 'jess')
            ->call('record', $member->id)
            ->assertSet('search', '')
            ->assertSee('Jessica Oley tercatat hadir.');

        $record = Attendance::sole();
        $this->assertSame('2026-12-27', $record->attendance_date);
        $this->assertSame('00:30:00', $record->attendance_time);
        $this->assertSame('Present', $record->status);
    }

    public function test_other_day_requires_a_time_to_be_chosen(): void
    {
        $member = $this->member('Jessica Oley');

        $page = Livewire::test(AttendanceEntry::class)
            ->call('chooseType', $this->service->id)
            ->set('attendance_date', '2026-12-20')
            ->call('record', $member->id)
            ->assertSee('Isi waktu dulu di bagian atas.');
        $this->assertSame(0, Attendance::count());

        $page->set('attendance_time', '09:00')->call('record', $member->id);
        $this->assertSame(['2026-12-20', '09:00:00'], [Attendance::sole()->attendance_date, Attendance::sole()->attendance_time]);
    }

    public function test_type_is_required_and_recent_types_come_first(): void
    {
        $member = $this->member('Jessica Oley');
        $this->attend($member, $this->service, '2026-12-20');
        $newest = AttendanceType::create(['name' => 'Retret Baru']);

        Livewire::test(AttendanceEntry::class)
            ->assertSeeInOrder(['Ibadah Raya 1', $newest->name, 'Ibadah Paskah'])
            ->call('record', $member->id)
            ->assertSee('Pilih jenis ibadah dulu.')
            ->set('typeSearch', 'paskah')
            ->assertSee('Ibadah Paskah')
            ->assertDontSee('Ibadah Raya 1');
        $this->assertSame(1, Attendance::count());
    }

    public function test_the_same_member_is_not_recorded_twice(): void
    {
        $member = $this->member('Jessica Oley');

        Livewire::test(AttendanceEntry::class)
            ->call('chooseType', $this->service->id)
            ->call('record', $member->id)
            ->set('search', 'jess')
            ->assertSee('Sudah hadir')
            ->assertDontSeeHtml('data-teratas ')
            ->call('record', $member->id)
            ->assertSee('Jessica Oley sudah tercatat di ibadah ini.')
            // Ibadah lain di hari yang sama tetap boleh.
            ->call('chooseType', $this->oldService->id)
            ->call('record', $member->id);
        $this->assertSame(2, Attendance::count());
    }

    public function test_present_list_is_paginated_and_can_be_undone(): void
    {
        foreach (range(1, 9) as $i) {
            $this->attend($this->member("Jemaat Nomor{$i}"), $this->service, '2026-12-27');
        }

        $page = Livewire::test(AttendanceEntry::class)
            ->call('chooseType', $this->service->id)
            ->assertSee('Nomor9')->assertDontSee('Nomor1')
            ->call('gotoPage', 2, 'hadir')
            ->assertSee('Nomor1')
            // Halaman terakhir menjadi kosong, jadi kembali ke halaman sebelumnya.
            ->call('undo', Attendance::min('id'))
            ->assertSee('Nomor9');
        $this->assertSame(8, Attendance::count());

        $this->denied = ['delete'];
        $page->call('undo', Attendance::max('id'))->assertForbidden();
        $this->assertSame(8, Attendance::count());
    }

    public function test_invalid_url_values_are_ignored(): void
    {
        foreach (['abc', '999'] as $type) {
            Livewire::withQueryParams(['jenis' => $type, 'tanggal' => 'xx'])->test(AttendanceEntry::class)
                ->assertSet('id_attendance_type', null)
                ->assertSet('attendance_date', '2026-12-27');
        }
        Livewire::withQueryParams(['jenis' => (string) $this->service->id])->test(AttendanceEntry::class)
            ->assertSet('id_attendance_type', $this->service->id);
    }

    public function test_page_requires_permission_to_create(): void
    {
        $this->denied = ['create'];
        Livewire::test(AttendanceEntry::class)->assertForbidden();
    }

    public function test_index_opens_on_the_latest_date_with_counts_and_filters(): void
    {
        $this->attend($this->member('Jessica Oley'), $this->service, '2026-12-20');
        $this->attend($this->member('Budi Rekaan'), $this->service, '2026-12-20', 'Absent');
        $this->attend($this->member('Citra Paskah'), $this->oldService, '2026-04-05');

        $page = Livewire::test(AttendanceIndex::class)
            ->assertSet('tanggal', '2026-12-20')
            ->assertSee('Minggu, 20 Desember 2026')
            ->assertViewHas('presentTotal', 1)->assertViewHas('absentTotal', 1)
            ->assertSee('Tidak hadir')->assertDontSee('Citra Paskah');

        $page->set('search', 'oley')->assertSee('Jessica Oley')->assertDontSee('Budi Rekaan');
        $page->set('search', '')->call('showAllDates')->assertSee('Citra Paskah')->assertSee('Semua tanggal');
        $page->set('jenis', (string) $this->oldService->id)->assertDontSee('Jessica Oley');
        $page->set('tanggal', 'bukan-tanggal')->assertSet('tanggal', '');
    }

    public function test_index_paginates_and_toggles_status(): void
    {
        foreach (range(1, 16) as $i) {
            $this->attend($this->member("Jemaat Nomor{$i}x"), $this->service, '2026-12-27');
        }

        $page = Livewire::test(AttendanceIndex::class)
            ->assertSee('Nomor16x')->assertDontSee('Nomor1x')
            ->call('nextPage')->assertSee('Nomor1x')
            ->call('toggleStatus', 1);
        $this->assertSame('Absent', Attendance::find(1)->status);
        $page->call('toggleStatus', 1);
        $this->assertSame('Present', Attendance::find(1)->status);

        $this->denied = ['update'];
        $page->call('toggleStatus', 1)->assertForbidden();
        $this->assertSame('Present', Attendance::find(1)->status);
    }

    public function test_edit_form_can_change_status(): void
    {
        $record = $this->attend($this->member('Jessica Oley'), $this->service, '2026-12-27');

        Livewire::test(AttendanceForm::class, ['attendance' => $record])
            ->assertSee('Tidak hadir')
            ->set('status', 'Absent')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('Absent', $record->fresh()->status);
    }

    public function test_newcomers_use_the_same_entry_screen_with_their_own_records(): void
    {
        $newcomer = NewCommers::create(['nama_lengkap' => 'Jessica Oley', 'tgl_datang' => '2026-12-20']);
        NewCommers::create(['nama_lengkap' => 'Soleman Rekaan']);
        $this->member('Oleana Jemaat');

        Livewire::test(AttendancePbEntry::class)
            ->assertSee('Absen Pendatang Baru')
            ->call('chooseType', $this->service->id)
            ->set('search', 'ole')
            ->assertSee('Jessica Oley')->assertSee('Datang 20 Desember 2026')
            ->assertDontSee('Soleman Rekaan')->assertDontSee('Oleana Jemaat')
            ->call('record', $newcomer->id)
            ->assertSee('Jessica Oley tercatat hadir.')
            ->call('record', $newcomer->id)
            ->assertSee('Jessica Oley sudah tercatat di ibadah ini.')
            ->call('undo', AttendancePb::sole()->id)
            ->assertSee('Jessica Oley dibatalkan.');
        $this->assertSame([0, 0], [Attendance::count(), AttendancePb::count()]);
    }

    public function test_newcomer_who_became_a_member_is_not_recorded_as_newcomer(): void
    {
        $member = $this->member('Jessica Oley');
        $converted = NewCommers::create(['nama_lengkap' => 'Jessica Oley', 'converted_anggota_id' => $member->id]);

        Livewire::test(AttendancePbEntry::class)
            ->call('chooseType', $this->service->id)
            ->set('search', 'jess')
            ->assertSee('Catat di Absensi Jemaat')
            ->assertDontSee('Tekan Enter')
            ->call('record', $converted->id)
            ->assertSee('sudah menjadi Simpatisan, catat di Absensi Jemaat.');
        $this->assertSame(0, AttendancePb::count());
    }

    public function test_newcomer_index_and_edit_form(): void
    {
        $newcomer = NewCommers::create(['nama_lengkap' => 'Jessica Oley']);
        $record = AttendancePb::create(['id_anggota' => $newcomer->id, 'id_attendance_type' => $this->service->id,
            'attendance_date' => '2026-12-20', 'attendance_time' => '09:00:00', 'status' => 'Present']);
        $this->attend($this->member('Budi Jemaat'), $this->service, '2026-12-27');

        Livewire::test(AttendancePbIndex::class)
            ->assertSet('tanggal', '2026-12-20')
            ->assertSee('Absensi Pendatang Baru')
            ->assertSee('Jessica Oley')->assertDontSee('Budi Jemaat')
            ->assertSee("/admin/attendance-pb/{$record->id}/edit")
            ->set('search', 'zzz')->assertDontSee('Jessica Oley')
            ->call('toggleStatus', $record->id);
        $this->assertSame('Absent', $record->fresh()->status);

        Livewire::test(AttendancePbForm::class, ['attendancePb' => $record->fresh()])
            ->set('status', 'Present')->call('save')->assertHasNoErrors();
        $this->assertSame('Present', $record->fresh()->status);

        $this->denied = ['create'];
        Livewire::test(AttendancePbEntry::class)->assertForbidden();
    }

    private function member(string $name): Anggota
    {
        return Anggota::create(['nama' => $name, 'stat_anggota' => 'Jemaat Tetap']);
    }

    private function attend(Anggota $member, AttendanceType $type, string $date, string $status = 'Present'): Attendance
    {
        return Attendance::create(['id_anggota' => $member->id, 'id_attendance_type' => $type->id,
            'attendance_date' => $date, 'attendance_time' => '09:00:00', 'status' => $status]);
    }
}
