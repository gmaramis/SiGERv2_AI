<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

class NewCommers extends Model implements AuthenticatableContract
{
    use HasFactory;
    protected $table = 'newcommers';
    protected $guarded = [];

    // Login lewat API memakai token Sanctum.
    use Authenticatable, HasApiTokens;

    // Hash kata sandi tidak boleh ikut dalam respons JSON.
    protected $hidden = ['password', 'remember_token'];

    public function jadwal()
    {
        return $this->hasMany(Jadwal::class, 'id_pb', 'id');
    }

    public function attendances()
    {
        return $this->hasMany(AttendancePb::class, 'id_anggota', 'id');
    }

    public function convertedAnggota()
    {
        return $this->belongsTo(Anggota::class, 'converted_anggota_id', 'id');
    }
}
