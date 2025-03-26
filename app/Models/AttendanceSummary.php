<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSummary extends Model
{
    protected $table = 'attendance_summary';

    public $timestamps = false;

    // protected $primaryKey = ['attendance_date', 'id_attendance_type']; 
    // public $incrementing = false; 
}
