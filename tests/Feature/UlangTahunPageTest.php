<?php

namespace Tests\Feature;

use App\Livewire\UlangTahunIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Semua perubahan data dibatalkan (rollback) setelah setiap tes.
 */
class UlangTahunPageTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::role('super_admin')->first();
        if (! $admin) {
            $this->markTestSkipped('Tidak ada pengguna super_admin di basis data.');
        }
        $this->admin = $admin;
    }

    public function test_page_requires_login_and_renders_for_admin(): void
    {
        $this->get(route('ulang-tahun.index'))->assertRedirect(route('login'));

        $this->actingAs($this->admin)->get(route('ulang-tahun.index'))
            ->assertOk()
            ->assertSee('Ulang Tahun Jemaat');
    }

    public function test_lists_members_of_selected_month_sorted_by_day(): void
    {
        $this->member('ZZTEST ULTAH MARET 20', '1990-03-20', 'Jemaat Tetap');
        $this->member('ZZTEST ULTAH MARET 05', '1985-03-05', 'Simpatisan');
        $this->member('ZZTEST ULTAH APRIL', '1990-04-02', 'Jemaat Tetap');

        Livewire::actingAs($this->admin)->test(UlangTahunIndex::class)
            ->call('setMonth', 3)
            ->assertSeeInOrder(['ZZTEST ULTAH MARET 05', 'ZZTEST ULTAH MARET 20'])
            ->assertDontSee('ZZTEST ULTAH APRIL')
            ->call('setStatus', 'Jemaat Tetap')
            ->assertSee('ZZTEST ULTAH MARET 20')
            ->assertDontSee('ZZTEST ULTAH MARET 05')
            ->set('search', 'tidak-ada-yang-cocok')
            ->assertDontSee('ZZTEST ULTAH MARET 20');
    }

    public function test_defaults_to_current_month_and_rejects_invalid_month(): void
    {
        $this->member('ZZTEST ULTAH HARI INI', today()->subYears(30)->toDateString(), 'Jemaat Tetap');

        Livewire::actingAs($this->admin)->test(UlangTahunIndex::class)
            ->assertSet('month', today()->month)
            ->assertSee('ZZTEST ULTAH HARI INI')
            ->assertSee('Hari ini')
            ->call('setMonth', 13)
            ->assertStatus(404);
    }

    private function member(string $name, string $birthDate, string $status): void
    {
        DB::table('anggota')->insert([
            'nama' => $name, 'jk' => 'Pria', 'tempat_lahir' => 'Manado', 'tgl_lahir' => $birthDate, 'alamat' => 'x',
            'no_telp' => '0800', 'email' => str()->slug($name).'@example.test', 'pekerjaan' => 'x', 'status_nikah' => 'Single',
            'pend_akhir' => 'SMA/SMK', 'is_time' => 'Belum', 'stat_anggota' => $status, 'st_aktif' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
