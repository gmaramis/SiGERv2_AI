<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceUser extends Model
{
    use HasFactory;

    protected $table = 'attendance_users';
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    public function attendance_type()
    {
        return $this->belongsTo(AttendanceType::class, 'id_attendance_type', 'id');
    }
}
