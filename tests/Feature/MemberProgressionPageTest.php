<?php

namespace Tests\Feature;

use App\Livewire\AnggotaForm;
use App\Livewire\KenaikanStatusIndex;
use App\Models\Anggota;
use App\Models\Attendance;
use App\Models\AttendancePb;
use App\Models\MemberProgression;
use App\Models\NewCommers;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Semua perubahan data dibatalkan (rollback) setelah setiap tes.
 */
class MemberProgressionPageTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private int $type;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::role('super_admin')->first();
        if (! $admin) {
            $this->markTestSkipped('Tidak ada pengguna super_admin di basis data.');
        }
        $this->admin = $admin;
        $this->type = (int) \App\Models\AttendanceType::query()->value('id');
    }

    public function test_member_with_empty_optional_fields_can_be_edited_and_saved(): void
    {
        $member = $this->member('ZZTEST NULL KTP', 'Jemaat Tetap', 300);
        $this->assertNull($member->no_ktp);

        Livewire::actingAs($this->admin)
            ->test(AnggotaForm::class, ['anggota' => $member])
            ->assertSet('no_ktp', '')
            ->set('pekerjaan', 'Diubah lewat tes')
            ->call('save')
            ->assertHasNoErrors();

        $member->refresh();
        $this->assertSame('Diubah lewat tes', $member->pekerjaan);
        $this->assertNull($member->no_ktp, 'Isian kosong harus tetap disimpan sebagai NULL.');
    }

    public function test_page_promotes_qualified_people_and_records_history(): void
    {
        $ready = $this->newcomer('ZZTEST PENDATANG SIAP', 'zz.siap@example.test', 'SMA/SMK');
        $this->presentPb($ready, 8);
        $incomplete = $this->newcomer('ZZTEST PENDATANG KURANG', null, null);
        $this->presentPb($incomplete, 9);
        $simpatisan = $this->member('ZZTEST SIMPATISAN SIAP', 'Simpatisan', 120);
        $this->present($simpatisan, 12);

        $page = Livewire::actingAs($this->admin)->test(KenaikanStatusIndex::class)
            ->assertSee('ZZTEST PENDATANG KURANG')
            ->assertSee('email')
            ->assertSee('pendidikan terakhir');

        $page->call('runNow')->assertDispatched('notify');

        $ready->refresh();
        $this->assertNotNull($ready->converted_anggota_id);
        $this->assertSame('Simpatisan', Anggota::find($ready->converted_anggota_id)->stat_anggota);
        $this->assertSame('Jemaat Tetap', $simpatisan->refresh()->stat_anggota);
        $this->assertNull($incomplete->refresh()->converted_anggota_id);

        $this->assertDatabaseHas('member_progressions', ['nama' => 'ZZTEST PENDATANG SIAP', 'from_status' => 'Pendatang Baru', 'to_status' => 'Simpatisan', 'present_sessions' => 8]);
        $this->assertDatabaseHas('member_progressions', ['nama' => 'ZZTEST SIMPATISAN SIAP', 'from_status' => 'Simpatisan', 'to_status' => 'Jemaat Tetap', 'present_sessions' => 12]);
        $this->assertSame(0, MemberProgression::where('nama', 'ZZTEST PENDATANG KURANG')->count());

        // Setelah pemeriksaan, riwayat langsung tampil.
        $page->assertSee('ZZTEST PENDATANG SIAP')->assertSee('ZZTEST SIMPATISAN SIAP');

        // Anggota hasil konversi belum punya No. KTP -> muncul di bagian "perlu dilengkapi".
        $page->assertSee('Sudah naik, data perlu dilengkapi')->assertSee('No. KTP');

        // Dijalankan ulang tidak membuat catatan ganda.
        $page->call('runNow');
        $this->assertSame(1, MemberProgression::where('nama', 'ZZTEST PENDATANG SIAP')->count());
    }

    public function test_page_lists_visit_recommendations(): void
    {
        $member = $this->member('ZZTEST PERLU DIKUNJUNGI', 'Jemaat Tetap', 300);
        $this->present($member, 3, 'Absent');
        // Hapus sementara absen data lain agar tidak tertutup batas 10 teratas.
        Attendance::where('status', 'Absent')->where('id_anggota', '!=', $member->id)->delete();

        Livewire::actingAs($this->admin)->test(KenaikanStatusIndex::class)
            ->assertSee('Rekomendasi kunjungan')
            ->assertSee('ZZTEST PERLU DIKUNJUNGI');
    }

    public function test_only_super_admin_can_run_the_check_manually(): void
    {
        $user = User::query()->whereDoesntHave('roles', fn ($query) => $query->where('name', 'super_admin'))->first();
        if (! $user) {
            $this->markTestSkipped('Tidak ada pengguna non-super_admin di basis data.');
        }
        $user->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('view_any_anggota', 'web'));

        Livewire::actingAs($user)->test(KenaikanStatusIndex::class)
            ->assertDontSeeHtml('wire:click="runNow"')
            ->call('runNow')
            ->assertForbidden();
    }

    private function newcomer(string $name, ?string $email, ?string $education): NewCommers
    {
        return NewCommers::create([
            'tgl_datang' => today()->subDays(60), 'nama_lengkap' => $name, 'alamat' => 'x', 'tgl_lahir' => '2000-01-01',
            'no_telp' => '0800', 'pekerjaan' => 'x', 'is_layani' => 0, 'jk' => 'Pria', 'tempat_lahir' => 'Manado',
            'email' => $email, 'status_nikah' => 'Single', 'pend_akhir' => $education, 'is_time' => 'Belum',
        ]);
    }

    private function member(string $name, string $status, int $createdDaysAgo): Anggota
    {
        $id = DB::table('anggota')->insertGetId([
            'nama' => $name, 'jk' => 'Pria', 'tempat_lahir' => 'Manado', 'tgl_lahir' => '2000-01-01', 'alamat' => 'x',
            'no_telp' => '0800', 'email' => str()->slug($name).'@example.test', 'pekerjaan' => 'x', 'status_nikah' => 'Single',
            'pend_akhir' => 'SMA/SMK', 'is_time' => 'Belum', 'stat_anggota' => $status, 'st_aktif' => 1,
            'created_at' => today()->subDays($createdDaysAgo), 'updated_at' => now(),
        ]);

        return Anggota::findOrFail($id);
    }

    private function presentPb(NewCommers $newcomer, int $weeks): void
    {
        foreach (range(0, $weeks - 1) as $w) {
            AttendancePb::create(['id_anggota' => $newcomer->id, 'id_attendance_type' => $this->type, 'status' => 'Present',
                'attendance_date' => today()->subWeeks($w)->toDateString(), 'attendance_time' => '09:00:00']);
        }
    }

    private function present(Anggota $member, int $weeks, string $status = 'Present'): void
    {
        foreach (range(0, $weeks - 1) as $w) {
            Attendance::create(['id_anggota' => $member->id, 'id_attendance_type' => $this->type, 'status' => $status,
                'attendance_date' => today()->subWeeks($w)->toDateString(), 'attendance_time' => '09:00:00']);
        }
    }
}
