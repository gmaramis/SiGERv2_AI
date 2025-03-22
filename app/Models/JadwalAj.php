<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JadwalAj extends Model
{
    use HasFactory;

    protected $table = 'jadwalaj';

    protected $guarded = [];

    public function anggota()
    {
        return $this->belongsTo(Anggota::class, 'id_aj', 'id');
    }

    public function laporan()
    {
        return $this->hasMany(LaporanAj::class, 'id_jadwal', 'id');
    }
}
