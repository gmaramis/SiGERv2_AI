<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberUpdateSubmission extends Model
{
    use HasFactory;

    protected $fillable = [

        'submission_code',
        'member_number',
        'no_ktp',

        // IDENTITAS
        'nama',
        'full_name',
        'jk',
        'tempat_lahir',
        'birth_date',
        'alamat',
        'phone',
        'email',

        // PEKERJAAN
        'pekerjaan',
        'pend_akhir',

        // TIME
        'is_time',
        'id_time',

        // STATUS
        'stat_anggota',

        // BAPTISAN
        'status_baptisan',
        'tgl_baptisan',

        // PERNIKAHAN
        'marital_status',
        'no_kk',
        'marriage_date',
        'tgl_nikah',
        'spouse_name',
        'nm_pasangan',

        // ANAK
        'has_children',
        'children',

        // LAINNYA
        'notes',
        'privacy_consent',
        'status',
        'ip_address',
        'user_agent',
        'submitted_at',

    ];

    protected $casts = [

        'birth_date' => 'date',

        'marriage_date' => 'date',

        'tgl_nikah' => 'date',

        'tgl_baptisan' => 'date',

        'has_children' => 'boolean',

        'children' => 'array',

        'privacy_consent' => 'boolean',

        'submitted_at' => 'datetime',

    ];
}