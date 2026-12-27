<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Anggota extends Model
{
    use HasFactory;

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

    /**
     * Cocokkan setiap kata yang diketik dengan awal salah satu kata pada nama
     * (nama depan, tengah, atau belakang).
     */
    public function scopeCariNama(Builder $query, string $kata): void
    {
        $words = preg_split('/\s+/u', str_replace(['%', '_', '\\'], ' ', $kata), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            $query->where(fn (Builder $query) => $query
                ->where('nama', 'like', $word.'%')
                ->orWhere('nama', 'like', '% '.$word.'%'));
        }
    }
}
