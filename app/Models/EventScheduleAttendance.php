<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventScheduleAttendance extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function event_schedule()
    {
        return $this->belongsTo(EventSchedule::class);
    }

    public function event_registration()
    {
        return $this->belongsTo(EventRegistration::class);
    }
}
