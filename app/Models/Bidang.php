<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bidang extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function event_registrations()
    {
        return $this->hasMany(EventRegistration::class, 'id_bidang', 'id');
    }
}
