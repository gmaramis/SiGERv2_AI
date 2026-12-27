<?php

namespace App\Models;

use App\Models\Concerns\CariNama;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Anggota extends Model
{
    use CariNama, HasFactory;

    protected $table = 'anggota';

    protected $guarded = [];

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
