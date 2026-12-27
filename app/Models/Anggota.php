<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

class Anggota extends Model implements AuthenticatableContract
{
    use HasFactory;

    protected $table = 'anggota';

    protected $guarded = [];

    // Login lewat API memakai token Sanctum.
    use Authenticatable, HasApiTokens;

    // Hash kata sandi tidak boleh ikut dalam respons JSON.
    protected $hidden = ['password', 'remember_token'];

    public function time()
    {
        return $this->belongsTo(Time::class, 'id_time', 'id');
    }
    public function RelasitoTime()
    {
        return $this->belongsTo(Time::class, 'id_time', 'id');
    }

    public function pernikahan()
    {
        return $this->hasOne(Pernikahan::class, 'id_anggota', 'id');
    }

    public function kelas()
    {
        return $this->belongsToMany(Kelas::class, 'anggota_kelas', 'id_anggota', 'id_kelas');
    }

    public function jadwal_aj()
    {
        return $this->hasMany(JadwalAj::class, 'id_aj', 'id');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'id_anggota', 'id');
    }
}
