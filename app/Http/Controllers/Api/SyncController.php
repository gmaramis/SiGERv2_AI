<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Anggota;
use App\Models\Time;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    private $leaderRoles = [
        'super_admin',
        'Leaders',
        'Partners',
        'Koordinator Bidang',
        'Orang Tua Rohani',
        'Staff Kantor',
        'Hospitality',
        'Attendance',
        'panel_user',
    ];

    public function getAllLeaders()
    {
        try {
            $leaders = User::role($this->leaderRoles)->with('times')->get();
            $formattedLeaders = $leaders->map(function ($user) {
                // LOGIKA: Cari data di tabel Anggota berdasarkan kesamaan EMAIL
                $anggotaFound = null;
                if (!empty($user->email)) {
                    $anggotaFound = Anggota::where('email', $user->email)->first();
                }

                // Cek Custom Fields (Fallback)
                $customFields = $user->custom_fields ? json_decode($user->custom_fields, true) : [];

                $komsels = [];
                if ($user->hasRole('Leaders')) {
                    $komsels = $user->times->pluck('id')->toArray();
                } elseif ($anggotaFound && $anggotaFound->id_time) {
                    $komsels = [$anggotaFound->id_time];
                }

                return [
                    'id' => $user->id,
                    'nama' => $user->name,
                    'email' => $user->email,
                    'password' => $user->password,
                    // Prioritas: Anggota (by Email) -> Custom Fields -> Null
                    'no_hp' => $anggotaFound ? $anggotaFound->no_telp : ($customFields['no_hp'] ?? $customFields['phone'] ?? null),
                    'tgl_lahir' => $anggotaFound ? $anggotaFound->tgl_lahir : ($customFields['tgl_lahir'] ?? $customFields['dob'] ?? null),
                    'roles' => $user->getRoleNames()->toArray(),
                    'komsels' => $komsels,
                ];
            });

            return response()->json(['status' => true, 'data_pemimpin' => $formattedLeaders]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Error', 'error' => $e->getMessage()], 500);
        }
    }

    public function getOikosPelayan()
    {
        try {
            $oikosRoles = ['Leaders', 'Partners', 'Orang Tua Rohani'];
            $pelayans = User::role($oikosRoles)->with('times')->get();
            $formattedPelayans = $pelayans->map(function ($user) {
                $anggotaFound = null;
                if (!empty($user->email)) {
                    $anggotaFound = Anggota::where('email', $user->email)->first();
                }

                $customFields = $user->custom_fields ? json_decode($user->custom_fields, true) : [];

                $komsels = [];
                if ($user->times->isNotEmpty()) {
                    $komsels = $user->times->pluck('id')->toArray();
                } elseif ($anggotaFound && $anggotaFound->id_time) {
                    $komsels = [$anggotaFound->id_time];
                }

                return [
                    'id' => $user->id,
                    'nama' => $user->name,
                    'email' => $user->email,
                    'no_hp' => $anggotaFound ? $anggotaFound->no_telp : ($customFields['no_hp'] ?? null),
                    'tgl_lahir' => $anggotaFound ? $anggotaFound->tgl_lahir : ($customFields['tgl_lahir'] ?? null),

                    'roles' => $user->getRoleNames()->toArray(),
                    'komsels' => $komsels,
                ];
            });

            return response()->json(['status' => true, 'data_pelayan' => $formattedPelayans]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Error', 'error' => $e->getMessage()], 500);
        }
    }

    public function getAllJemaat()
    {
        try {
            $allAnggota = Anggota::all();
            $formattedJemaat = $allAnggota->map(function ($anggota) {
                return [
                    'id' => $anggota->id,
                    'nama' => $anggota->nama,
                    'no_hp' => $anggota->no_telp,
                    'tgl_lahir' => $anggota->tgl_lahir,
                    'email' => $anggota->email ?? null,
                    'password' => null,
                    'roles' => [],
                    'komsel_id' => $anggota->id_time ?? null,
                ];
            });
            return response()->json(['status' => true, 'data_jemaat' => $formattedJemaat]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Error', 'error' => $e->getMessage()], 500);
        }
    }

    public function getAllKomsels()
    {
        try {
            $komsels = Time::all();
            return response()->json(['status' => true, 'data_komsel' => $komsels]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Error', 'error' => $e->getMessage()], 500);
        }
    }
}