<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventCertificate extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function event_registration()
    {
        return $this->belongsTo(EventRegistration::class, 'event_registration_id', 'id');
    }
}
