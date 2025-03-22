<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    use HasFactory;

    protected $table = 'jadwal';

    protected $guarded = [];

    public function pb()
    {
        return $this->belongsTo(NewCommers::class, 'id_pb', 'id');
    }

    public function pendatang_baru()
    {
        return $this->belongsTo(NewCommers::class, 'id_pb', 'id');
    }

    public function laporan()
    {
        return $this->hasMany(Laporan::class, 'id_jadwal', 'id');
    }
}
