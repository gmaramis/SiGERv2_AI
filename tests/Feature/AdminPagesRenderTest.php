<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Memastikan semua halaman admin (daftar & formulir tambah) dapat dirender.
 * Hanya melakukan permintaan GET sehingga tidak mengubah data.
 */
class AdminPagesRenderTest extends TestCase
{
    public function test_every_admin_index_and_create_page_renders_for_a_super_admin(): void
    {
        $admin = User::role('super_admin')->first();

        if (! $admin) {
            $this->markTestSkipped('Tidak ada pengguna super_admin di basis data.');
        }

        $this->actingAs($admin);

        $uris = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => in_array('GET', $route->methods(), true))
            ->map(fn ($route) => $route->uri())
            ->filter(fn (string $uri) => str_starts_with($uri, 'admin') || $uri === 'daftar-pemutakhiran')
            ->reject(fn (string $uri) => str_contains($uri, '{'))
            ->values();

        $this->assertNotEmpty($uris);

        $failures = [];
        foreach ($uris as $uri) {
            $status = $this->get('/'.$uri)->status();
            if ($status !== 200) {
                $failures[] = $uri.' => '.$status;
            }
        }

        $this->assertSame([], $failures, 'Halaman gagal dirender: '.implode(', ', $failures));
    }

    public function test_print_routes_and_member_update_list_require_login(): void
    {
        foreach (['/cetak/jemaat_tetap', '/laporan_absensi/jemaat', '/daftar-pemutakhiran', '/clear'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }
}
