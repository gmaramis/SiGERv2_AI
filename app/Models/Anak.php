<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Anak extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'anak';

    protected $guarded = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable();
    }

    public function pernikahan()
    {
        return $this->belongsTo(Pernikahan::class, 'id_pernikahan', 'id');
    }
}
