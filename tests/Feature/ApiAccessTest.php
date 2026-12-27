<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\NewCommers;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Memakai SQLite di memori, jadi basis data asli tidak tersentuh. */
class ApiAccessTest extends TestCase
{
    private const PUBLIK = ['api/login_member', 'api/login_newcommers', 'api/login_user', 'api/register_newcommers'];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        ]);
        DB::purge('sqlite');

        (require database_path('migrations/2024_04_18_134340_create_permission_tables.php'))->up();
        // Susunan tabel di server: dibuat Sanctum lama, tanpa expires_at.
        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_28_000000_prepare_personal_access_tokens_table.php'))->up();

        $tabel = [
            'users' => ['name', 'email', 'password', 'remember_token', 'custom_fields', 'photo', 'qrcode'],
            'anggota' => ['nama', 'alamat', 'no_telp', 'pekerjaan', 'password', 'email', 'tgl_lahir', 'id_time', 'qrcode', 'st_aktif', 'is_time'],
            'newcommers' => ['nama_lengkap', 'alamat', 'no_telp', 'pekerjaan', 'password', 'qrcode'],
            'pernikahan' => ['id_anggota'],
            'time' => ['nama_time'],
            'time_model_user' => ['user_id', 'time_model_id'],
            'attendances' => ['id_anggota', 'id_attendance_type', 'attendance_date'],
            'attendance_types' => ['name', 'qrcode', 'expired'],
            'laporanaj' => ['id_jadwal', 'id_aj', 'laporan'],
            'events' => ['event_title', 'card_template', 'certificate_template', 'card_name_x', 'card_name_y'],
            'event_registrations' => ['event_id', 'id_anggota', 'name', 'photo', 'qrcode'],
        ];
        foreach ($tabel as $nama => $kolom) {
            Schema::create($nama, function (Blueprint $table) use ($kolom): void {
                $table->id();
                foreach ($kolom as $k) {
                    $table->string($k)->nullable();
                }
                $table->timestamps();
            });
        }
        foreach (['super_admin', 'Leaders', 'Partners', 'Koordinator Bidang', 'Orang Tua Rohani', 'Staff Kantor', 'Hospitality', 'Attendance', 'panel_user'] as $role) {
            Role::create(['name' => $role]);
        }
    }

    public function test_every_route_except_login_and_registration_rejects_anonymous_requests(): void
    {
        $diperiksa = 0;
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/') || in_array($route->uri(), self::PUBLIK, true)) {
                continue;
            }
            $this->assertContains('auth:sanctum', $route->gatherMiddleware(), $route->uri());
            $this->json($route->methods()[0], str_replace('{id}', '1', $route->uri()))->assertUnauthorized();
            $diperiksa++;
        }
        $this->assertGreaterThan(40, $diperiksa);

        // Tanpa header Accept pun jawabannya 401, bukan pengalihan ke halaman login.
        $this->post('/api/anggotas')->assertUnauthorized();
        // Tautan kartu yang dibuka di peramban diarahkan ke halaman login.
        $this->get('/api/card/1')->assertRedirect('/login');
    }

    public function test_member_login_returns_working_token_without_password_hash(): void
    {
        $budi = $this->anggota('Budi', '0811');
        $sari = $this->anggota('Sari', '0822');

        $respons = $this->postJson('/api/login_member', ['phone' => '0811', 'password' => 'rahasia'])
            ->assertOk()->assertJsonPath('status', true)->assertJsonMissingPath('anggota.password');
        $token = $respons->json('token');

        DB::table('attendances')->insert([['id_anggota' => $budi->id], ['id_anggota' => $sari->id]]);
        $milikBudi = $this->api($token, 'attendances')->assertOk();
        $this->assertCount(1, $milikBudi->json('attendances'));
        $this->assertStringNotContainsString('$2y$', $milikBudi->getContent());

        $this->api($token, 'attendances', ['id' => $sari->id])->assertForbidden();
        $this->api($token, 'attendances', ['id' => [$sari->id]])->assertForbidden();

        $isi = ['nama' => 'X', 'alamat' => 'X', 'no_telp' => '1', 'pekerjaan' => 'X'];
        $this->api($token, 'update_member', ['id' => $sari->id] + $isi)->assertForbidden();
        $this->api($token, 'update_member', ['id' => $budi->id] + $isi)->assertCreated();
        $this->assertSame('Sari', $sari->fresh()->nama);
        $this->assertSame('X', $budi->fresh()->nama);

        foreach (['anggotas', 'laporans', 'jadwals', 'pbs', 'destroy_laporan', 'update_user', 'get-all-jemaat-for-sync'] as $rute) {
            $this->api($token, $rute, ['id' => 1])->assertForbidden();
        }
    }

    public function test_wrong_password_gives_no_token_and_login_is_rate_limited(): void
    {
        $this->anggota('Budi', '0811');
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/login_member', ['phone' => '0811', 'password' => 'salah'])
                ->assertOk()->assertJsonPath('status', false)->assertJsonMissingPath('token');
        }
        $this->postJson('/api/login_member', ['phone' => '0811', 'password' => 'salah'])->assertTooManyRequests();
        $this->postJson('/api/login_member', ['phone' => '0899', 'password' => 'salah'])->assertOk();
    }

    public function test_member_changes_own_password_and_other_devices_are_signed_out(): void
    {
        $budi = $this->anggota('Budi', '0811');
        $user = $this->staf('staf@example.test');
        $this->assertSame($budi->id, $user->id);
        $hashStaf = $user->password;

        $ini = $budi->createToken('login', ['app'])->plainTextToken;
        $lain = $budi->createToken('login', ['app'])->plainTextToken;
        $this->api($ini, 'update_password_member', ['id' => $budi->id, 'password_lama' => 'rahasia', 'password_baru' => 'baru123', 'ketik_ulang' => 'baru123'])
            ->assertCreated();

        $this->assertTrue(Hash::check('baru123', $budi->fresh()->password));
        $this->assertSame($hashStaf, $user->fresh()->password, 'Akun staf ber-id sama tidak boleh ikut berubah.');
        $this->api($ini, 'attendances')->assertOk();
        $this->api($lain, 'attendances')->assertUnauthorized();
    }

    public function test_newcomer_only_sees_own_record(): void
    {
        $a = NewCommers::create(['nama_lengkap' => 'A', 'no_telp' => '1', 'password' => Hash::make('rahasia')]);
        $b = NewCommers::create(['nama_lengkap' => 'B', 'no_telp' => '2']);
        $token = $this->postJson('/api/login_newcommers', ['phone' => '1', 'password' => 'rahasia'])->json('token');

        $this->assertSame([$a->id], array_column($this->api($token, 'pbs')->assertOk()->json('pbs'), 'id'));
        $this->api($token, 'pbs', ['id' => $b->id])->assertForbidden();
        // Id sama, tetapi jenis akunnya berbeda.
        $this->api($token, 'attendances', ['id' => $a->id])->assertForbidden();
    }

    public function test_attendance_can_only_be_recorded_for_oneself_without_permission(): void
    {
        $budi = $this->anggota('Budi', '0811');
        $token = $budi->createToken('login', ['app'])->plainTextToken;
        $isi = ['id_attendance_type' => 1, 'kode' => 'x', 'status' => 'member', 'action' => '2.0'];

        $this->api($token, 'store_attendance', ['id' => 99] + $isi)->assertForbidden();
        $this->api($token, 'store_attendance', ['id' => $budi->id, 'status' => 'pb'] + $isi)->assertForbidden();
        $this->api($token, 'store_attendance', ['id' => $budi->id] + $isi)->assertOk();

        DB::table('attendance_types')->insert(['name' => 'Ibadah', 'qrcode' => 'KODE-RAHASIA']);
        $this->assertStringNotContainsString('KODE-RAHASIA', $this->api($token, 'attendance_types')->assertOk()->getContent());
    }

    public function test_staff_actions_follow_permissions(): void
    {
        DB::table('laporanaj')->insert(['laporan' => 'Isi']);
        $biasa = $this->staf('biasa@example.test')->createToken('login', ['app'])->plainTextToken;
        $berizin = $this->staf('izin@example.test', ['delete_laporan::aj'])->createToken('login', ['app'])->plainTextToken;

        $this->api($biasa, 'destroy_laporan', ['id' => 1])->assertForbidden();
        $this->assertDatabaseCount('laporanaj', 1);
        $this->api($berizin, 'destroy_laporan', ['id' => 1])->assertOk()->assertJsonPath('status', true);
        $this->assertDatabaseCount('laporanaj', 0);

        // Id akun lain tidak lagi bisa dipinjam untuk melihat data sebagai super admin.
        $admin = $this->staf('admin@example.test');
        $admin->assignRole('super_admin');
        $this->anggota('Budi', '0811');
        $this->assertSame([], $this->api($biasa, 'anggotas', ['id' => $admin->id])->assertOk()->json('anggotas'));

        $this->api($biasa, 'update_user', ['id' => $admin->id, 'name' => 'X', 'email' => 'x@example.test'])->assertForbidden();
        $this->api($biasa, 'update_password_user', ['id' => $admin->id, 'password_lama' => 'x', 'password_baru' => 'x'])->assertForbidden();
        $tokenAdmin = $admin->createToken('login', ['app'])->plainTextToken;
        $semua = $this->api($tokenAdmin, 'anggotas')->assertOk();
        $this->assertCount(1, $semua->json('anggotas'));
        $this->assertStringNotContainsString('$2y$', $semua->getContent());
    }

    public function test_sync_needs_dedicated_token_and_never_returns_password_hash(): void
    {
        $admin = $this->staf('admin@example.test');
        $admin->assignRole('super_admin');
        $this->api($admin->createToken('login', ['app'])->plainTextToken, 'get-all-leaders-for-sync')->assertForbidden();

        $this->artisan('api:token-sync', ['email' => 'admin@example.test'])->assertSuccessful();
        $this->assertSame(['sync'], $admin->tokens()->where('name', 'sync:TIME')->sole()->abilities);
        $token = $admin->createToken('sync:TES', ['sync'])->plainTextToken;

        $respons = $this->api($token, 'get-all-leaders-for-sync')->assertOk()->assertJsonPath('data_pemimpin.0.email', 'admin@example.test')
            ->assertJsonMissingPath('data_pemimpin.0.password');
        $this->assertStringNotContainsString('$2y$', $respons->getContent());
        foreach (['get-all-jemaat-for-sync', 'get-all-komsels-for-sync', 'get-oikos-pelayan-for-sync'] as $rute) {
            $this->api($token, $rute)->assertOk();
        }
        $this->api($token, 'anggotas')->assertForbidden();

        $this->artisan('api:token-sync', ['email' => 'admin@example.test', '--cabut' => true])->assertSuccessful();
        $this->assertSame(0, $admin->tokens()->where('name', 'sync:TIME')->count());
    }

    public function test_admin_panel_session_still_opens_cards_and_saves_settings(): void
    {
        DB::table('events')->insert(['event_title' => 'Retret']);
        $budi = $this->anggota('Budi', '0811');
        DB::table('event_registrations')->insert(['event_id' => 1, 'id_anggota' => $budi->id, 'name' => 'Budi']);

        $admin = $this->staf('kartu@example.test', ['view_any_event::registration', 'update_event']);
        $this->actingAs($admin)->get('/api/card/1')->assertNotFound()->assertJson(['message' => 'Template not found']);
        $this->actingAs($admin)->postJson('/api/setting-card', ['id' => 1, 'posisi_x2' => 5, 'posisi_y2' => 6])->assertCreated();
        $this->assertDatabaseHas('events', ['id' => 1, 'card_name_x' => '5']);

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->staf('biasa@example.test'), 'web')->get('/api/card/1')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->withToken($budi->createToken('login', ['app'])->plainTextToken)->getJson('/api/card/1')->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->withToken($this->anggota('Sari', '0822')->createToken('login', ['app'])->plainTextToken)->getJson('/api/card/1')->assertForbidden();
    }

    public function test_migration_creates_token_table_when_missing_and_can_run_twice(): void
    {
        Schema::drop('personal_access_tokens');
        $migrasi = require database_path('migrations/2026_12_28_000000_prepare_personal_access_tokens_table.php');
        $migrasi->up();
        $migrasi->up();
        $this->assertTrue(Schema::hasColumn('personal_access_tokens', 'expires_at'));
    }

    public function test_logout_revokes_token(): void
    {
        $token = $this->anggota('Budi', '0811')->createToken('login', ['app'])->plainTextToken;
        $this->api($token, 'logout')->assertOk();
        $this->api($token, 'attendances')->assertUnauthorized();
    }

    private function api(string $token, string $rute, array $data = [])
    {
        // Setiap permintaan API berdiri sendiri, jadi akun dari permintaan sebelumnya dilupakan.
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->postJson('/api/'.$rute, $data);
    }

    private function anggota(string $nama, string $telepon): Anggota
    {
        return Anggota::create(['nama' => $nama, 'no_telp' => $telepon, 'password' => Hash::make('rahasia')]);
    }

    private function staf(string $email, array $izin = []): User
    {
        $user = User::create(['name' => $email, 'email' => $email, 'password' => 'rahasia']);
        foreach ($izin as $nama) {
            $user->givePermissionTo(Permission::findOrCreate($nama));
        }

        return $user;
    }
}
