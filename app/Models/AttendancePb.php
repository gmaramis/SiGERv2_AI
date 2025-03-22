<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendancePb extends Model
{
    use HasFactory;

    protected $table = 'attendance_pb';
    protected $guarded = [];

    public function attendance_type()
    {
        return $this->belongsTo(AttendanceType::class, 'id_attendance_type', 'id');
    }

    public function newcomers()
    {
        return $this->belongsTo(NewCommers::class, 'id_anggota', 'id');
    }

    public function anggota()
    {
        return $this->belongsTo(NewCommers::class, 'id_anggota', 'id');
    }
}
