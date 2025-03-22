<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Laporan extends Model
{
    use HasFactory;

    protected $table = 'laporan';

    protected $guarded = [];

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class, 'id_jadwal', 'id');
    }

    public function pendatang_baru()
    {
        return $this->belongsTo(NewCommers::class, 'id_pb', 'id');
    }

    public function RelasitoPB()
    {
        return $this->belongsTo(NewCommers::class, 'id_pb', 'id');
    }

    public function RelasitoJadwal()
    {
        return $this->belongsTo(Jadwal::class, 'id_jadwal', 'id');
    }
}
