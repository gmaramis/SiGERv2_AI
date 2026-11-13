<?php

namespace Tests\Feature;

use App\Models\User;
use Mockery;
use Tests\TestCase;

class AdminNavigationTest extends TestCase
{
    public function test_navigation_only_shows_items_allowed_by_the_users_permissions(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasRole')->with('super_admin')->andReturn(false);
        $user->shouldReceive('can')
            ->andReturnUsing(fn (string $permission): bool => $permission === 'view_any_attendance');

        $this->actingAs($user);

        $this->view('components.admin-navigation')
            ->assertSee('Absensi Jemaat')
            ->assertSee('Laporan Kehadiran')
            ->assertDontSee('Data Anak')
            ->assertDontSee('Pengguna')
            ->assertDontSee('DATA JEMAAT')
            ->assertDontSee('KEGIATAN');
    }

    public function test_super_admin_keeps_access_to_all_navigation_items(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasRole')->with('super_admin')->andReturn(true);

        $this->actingAs($user);

        $this->view('components.admin-navigation')
            ->assertSee('Data Anak')
            ->assertSee('Pengguna')
            ->assertSee('DATA JEMAAT')
            ->assertSee('KEGIATAN');
    }
}
