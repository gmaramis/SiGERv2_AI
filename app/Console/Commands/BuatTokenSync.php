<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class BuatTokenSync extends Command
{
    protected $signature = 'api:token-sync
        {email : Email akun staf pemilik token}
        {--nama=TIME : Nama aplikasi yang memakai token}
        {--cabut : Cabut token tanpa membuat yang baru}';

    protected $description = 'Buat token API khusus endpoint sinkronisasi (token lama dengan nama yang sama dicabut)';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Akun dengan email tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        $nama = 'sync:'.$this->option('nama');
        $user->tokens()->where('name', $nama)->delete();

        if ($this->option('cabut')) {
            $this->info('Token dicabut.');

            return self::SUCCESS;
        }

        $this->info('Simpan token ini sekarang, karena tidak akan ditampilkan lagi:');
        $this->line($user->createToken($nama, ['sync'])->plainTextToken);

        return self::SUCCESS;
    }
}
