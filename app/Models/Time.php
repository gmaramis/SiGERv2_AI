<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Time extends Model
{
    use HasFactory;

    protected $table = 'time';

    protected $guarded = [];

    public function users()
    {
        return $this->belongsToMany(User::class, 'time_model_user', 'user_id', 'time_model_id');
    }

    public function anggota()
    {
        return $this->hasMany(Anggota::class, 'id_time', 'id');
    }
}
