<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NewCommers extends Model
{
    use HasFactory;
    protected $table = 'newcommers';
    protected $guarded = [];

    public function jadwal()
    {
        return $this->hasMany(Jadwal::class, 'id_pb', 'id');
    }

    public function attendances()
    {
        return $this->hasMany(AttendancePb::class, 'id_anggota', 'id');
    }

    public function convertedAnggota()
    {
        return $this->belongsTo(Anggota::class, 'converted_anggota_id', 'id');
    }
}
