<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan setiap kenaikan status yang dilakukan otomatis oleh sistem.
 */
class MemberProgression extends Model
{
    protected $guarded = [];

    protected $casts = [
        'promoted_at' => 'datetime',
        'present_sessions' => 'integer',
        'window_days' => 'integer',
    ];

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class, 'anggota_id');
    }
}
