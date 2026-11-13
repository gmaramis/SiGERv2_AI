<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyPlanning extends Model
{
    use HasFactory;

    protected $table = 'daily_plannings';
    
    protected $guarded = [];
    
    protected $casts = [
        'plan_date' => 'date',
        'plan_end' => 'date',
    ];
        
        

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }
    
    public function tasks()
    {
        return $this->hasMany(\App\Models\DailyTask::class, 'daily_planning_id');
    }

}
