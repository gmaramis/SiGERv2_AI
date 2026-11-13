<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MemberUpdateSubmission;

class MemberUpdateSubmissionDummySeeder extends Seeder
{
    public function run(): void
    {
        MemberUpdateSubmission::create([

            'submission_code'   => 'JMT-DUMMY-' . now()->format('His'),

            'member_number'     => null,

            'no_ktp'            => '7171070101900001',

            'nama'              => 'Testing Sinkronisasi',
            'full_name'         => 'Testing Sinkronisasi',

            'jk'                => 'Pria',

            'tempat_lahir'      => 'Manado',

            'birth_date'        => '1990-01-01',

            'alamat'            => 'Jl. Testing No. 1',

            'phone'             => '081234567891',

            'email'             => 'testing@siger.local',

            'pekerjaan'         => 'Programmer',

            'pend_akhir'        => 'S-1',

            'is_time'           => 'Ya',

            'id_time'           => 25,

            'stat_anggota'      => 'Jemaat Tetap',

            'status_baptisan'   => 'Sudah',

            'tgl_baptisan'      => null,

            'marital_status'    => 'Single',

            'marriage_date'     => null,

            'tgl_nikah'         => null,

            'spouse_name'       => null,

            'nm_pasangan'       => null,

            'has_children'      => false,

            'children'          => [],

            'notes'             => 'Dummy untuk testing sinkronisasi.',

            'privacy_consent'   => true,

            'status'            => 'pending',

            'ip_address'        => '127.0.0.1',

            'user_agent'        => 'Seeder',

            'submitted_at'      => now(),

        ]);
    }
}