<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimeRequest extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function anggota()
    {
        return $this->belongsTo(Anggota::class, 'id_anggota', 'id');
    }

    public function time()
    {
        return $this->belongsTo(Time::class, 'id_time', 'id');
    }
}
