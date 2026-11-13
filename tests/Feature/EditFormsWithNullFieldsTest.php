<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Halaman edit harus tetap terbuka walaupun kolom opsional di database bernilai NULL
 * (sebelumnya memicu TypeError "Cannot assign null to property ... of type string").
 * Hanya melakukan permintaan GET sehingga tidak mengubah data.
 */
class EditFormsWithNullFieldsTest extends TestCase
{
    /**
     * [prefix URL, tabel, kolom yang NULL, syarat tambahan agar halaman boleh diedit]
     */
    private const CASES = [
        ['anggotas', 'anggota', 'no_ktp', []],
        ['simpatisans', 'anggota', 'no_ktp', ['stat_anggota' => 'Simpatisan']],
        ['anaks', 'anak', 'nama_anak2', []],
        ['events', 'events', 'card_font_color', []],
        ['event-registrations', 'event_registrations', 'email', []],
        ['oikos', 'oikos', 'dll', []],
        ['laporans', 'laporan', 'laporan', []],
        ['laporan-ajs', 'laporanaj', 'laporan', []],
        ['jadwals', 'jadwal', 'tgl_kunjungan2', ['status' => '0']],
        ['jadwal-aj', 'jadwalaj', 'tgl_kunjungan2', ['status' => '0']],
    ];

    public function test_edit_pages_open_for_records_with_null_fields(): void
    {
        $admin = User::role('super_admin')->first();
        if (! $admin) {
            $this->markTestSkipped('Tidak ada pengguna super_admin di basis data.');
        }
        $this->actingAs($admin);

        $failures = [];
        $checked = 0;
        foreach (self::CASES as [$prefix, $table, $column, $where]) {
            $id = DB::table($table)->whereNull($column)->where($where)->value('id');
            if ($id === null) {
                continue;
            }
            $checked++;
            $status = $this->get("/admin/{$prefix}/{$id}/edit")->status();
            if ($status !== 200) {
                $failures[] = "/admin/{$prefix}/{$id}/edit ({$column} NULL) => {$status}";
            }
        }

        $this->assertGreaterThan(0, $checked, 'Tidak ada data dengan kolom NULL untuk diuji.');
        $this->assertSame([], $failures, 'Halaman edit gagal: '.implode(', ', $failures));
    }
}
