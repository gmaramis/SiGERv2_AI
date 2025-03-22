<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LaporanAj extends Model
{
    use HasFactory;

    protected $table = 'laporanaj';

    protected $guarded = [];

    public function jadwal()
    {
        return $this->belongsTo(JadwalAj::class, 'id_jadwal', 'id');
    }

    public function anggota()
    {
        return $this->belongsTo(Anggota::class, 'id_aj', 'id');
    }
}
