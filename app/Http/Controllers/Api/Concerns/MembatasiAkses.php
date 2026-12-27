<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Anggota;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Aturan akses API. Akun yang login bisa berupa User (staf), Anggota (jemaat), atau NewCommers (pendatang baru).
 * Staf mengikuti izin yang sama dengan panel admin; jemaat dan pendatang baru hanya boleh menyentuh datanya sendiri.
 */
trait MembatasiAkses
{
    protected function punyaIzin(Request $request, string ...$izin): bool
    {
        $akun = $request->user();

        return $akun instanceof User && ($akun->hasRole('super_admin') || $akun->canAny($izin));
    }

    /** Hanya staf yang memiliki salah satu izin. */
    protected function wajibIzin(Request $request, string ...$izin): void
    {
        abort_unless($this->punyaIzin($request, ...$izin), 403, 'Anda tidak memiliki izin untuk tindakan ini.');
    }

    /** Akun staf yang sedang login. */
    protected function staf(Request $request): User
    {
        $akun = $request->user();
        abort_unless($akun instanceof User, 403, 'Hanya untuk akun staf.');

        return $akun;
    }

    /**
     * Staf berizin bebas memilih id. Akun lain hanya boleh memakai id miliknya sendiri,
     * dan id itu diisi otomatis bila tidak dikirim.
     *
     * @param  class-string  $pemilik  jenis akun yang dirujuk oleh id tersebut
     */
    protected function batasiId(Request $request, string $pemilik, ?string $izin, string $kolom = 'id'): void
    {
        if ($izin !== null && $this->punyaIzin($request, $izin)) {
            return;
        }

        $akun = $request->user();
        $id = $request->input($kolom);

        abort_unless(
            $akun instanceof $pemilik
                && ($id === null || (is_scalar($id) && (string) $id === (string) $akun->getKey())),
            403,
            'Anda hanya dapat mengakses data milik sendiri.'
        );

        $request->merge([$kolom => $akun->getKey()]);
    }

    /** Staf berizin, atau jemaat pemilik data tersebut. */
    protected function wajibPemilikAtauIzin(Request $request, mixed $idAnggota, string ...$izin): void
    {
        $akun = $request->user();
        $pemilik = $akun instanceof Anggota && $idAnggota !== null && (string) $idAnggota === (string) $akun->getKey();

        abort_unless($pemilik || $this->punyaIzin($request, ...$izin), 403, 'Anda hanya dapat mengakses data milik sendiri.');
    }

    /** Setelah kata sandi diganti, perangkat lain harus login ulang. */
    protected function keluarkanPerangkatLain(Request $request): void
    {
        $akun = $request->user();
        $akun->tokens()
            ->where('name', 'login')
            ->whereKeyNot($akun->currentAccessToken()->getKey())
            ->delete();
    }
}
