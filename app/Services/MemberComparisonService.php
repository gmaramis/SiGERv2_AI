<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Baptisan;
use App\Models\MemberUpdateSubmission;
use App\Models\Pernikahan;
use App\Models\Anak;

class MemberComparisonService
{
    public function compare(
        MemberUpdateSubmission $submission,
        Anggota $anggota
    ): array {

        $comparison = [

            // =====================================================
            // IDENTITAS
            // =====================================================

            $this->field(
                'Nomor KTP',
                'no_ktp',
                $anggota->no_ktp,
                $submission->no_ktp
            ),

            $this->field(
                'Nama',
                'nama',
                $anggota->nama,
                $submission->full_name
            ),

            $this->field(
                'Jenis Kelamin',
                'jk',
                $anggota->jk,
                $submission->jk
            ),

            $this->field(
                'Tempat Lahir',
                'tempat_lahir',
                $anggota->tempat_lahir,
                $submission->tempat_lahir
            ),

            $this->field(
                'Tanggal Lahir',
                'tgl_lahir',
                $anggota->tgl_lahir,
                $submission->birth_date
            ),

            $this->field(
                'Alamat',
                'alamat',
                $anggota->alamat,
                $submission->alamat
            ),

            $this->field(
                'Nomor WhatsApp',
                'phone',
                $anggota->no_telp,
                $submission->phone
            ),

            $this->field(
                'Email',
                'email',
                $anggota->email,
                $submission->email
            ),

            // =====================================================
            // PEKERJAAN & PENDIDIKAN
            // =====================================================

            $this->field(
                'Pekerjaan',
                'pekerjaan',
                $anggota->pekerjaan,
                $submission->pekerjaan
            ),

            $this->field(
                'Pendidikan Terakhir',
                'pend_akhir',
                $anggota->pend_akhir,
                $submission->pend_akhir
            ),

            // =====================================================
            // STATUS JEMAAT
            // =====================================================

            $this->field(
                'Status Anggota',
                'stat_anggota',
                $anggota->stat_anggota,
                $submission->stat_anggota
            ),

            $this->field(
                'Status Pernikahan',
                'status_nikah',
                $anggota->status_nikah,
                $submission->marital_status
            ),

            // =====================================================
            // TIME
            // =====================================================

            $this->field(
                'Status TIME',
                'is_time',
                $anggota->is_time,
                $submission->is_time
            ),

            $this->field(
                'ID TIME',
                'id_time',
                $anggota->id_time,
                $submission->id_time
            ),
        ];

        // =========================================================
        // BAPTISAN
        // =========================================================

        $baptisan = Baptisan::where(
            'id_anggota',
            $anggota->id
        )->first();

        $anggotaStatusBaptisan = $baptisan ? 'Sudah' : 'Belum';

        $submissionStatusBaptisan = $submission->status_baptisan;

        $comparison[] = $this->field(
            'Status Baptisan',
            'status_baptisan',
            $anggotaStatusBaptisan,
            $submissionStatusBaptisan
        );

        $comparison[] = $this->field(
            'Tanggal Baptisan',
            'tgl_baptis',
            $baptisan?->tgl_baptis,
            $submission->tgl_baptis
        );

        // =========================================================
        // PERNIKAHAN
        // =========================================================

        if ($submission->marital_status === 'Menikah') {

            $pernikahan = Pernikahan::where(
                'id_anggota',
                $anggota->id
            )->first();

            $comparison[] = $this->field(
                'Nomor Kartu Keluarga',
                'no_kk',
                $pernikahan?->no_kk,
                $submission->no_kk
            );

            $comparison[] = $this->field(
                'Nama Pasangan',
                'nm_pasangan',
                $pernikahan?->nm_pasangan,
                $submission->nm_pasangan
            );

            $comparison[] = $this->field(
                'Tanggal Pernikahan',
                'tgl_nikah',
                $pernikahan?->tgl_nikah,
                $submission->tgl_nikah
            );
        }

        // =========================================================
        // ANAK
        // =========================================================

        if ($submission->has_children) {

            $pernikahan = Pernikahan::where(
                'id_anggota',
                $anggota->id
            )->first();

            $anak = $pernikahan
                ? Anak::where('id_pernikahan', $pernikahan->id)->first()
                : null;

            $existingChildren = [];

            for ($i = 1; $i <= 6; $i++) {

                $existingChildren[$i] = $anak
                    ? $anak->{'nama_anak' . $i}
                    : null;
            }

            $submittedChildren = collect($submission->children ?? [])
                ->map(fn ($nama) => trim((string) $nama))
                ->values()
                ->all();

            for ($i = 1; $i <= 6; $i++) {

                $comparison[] = $this->field(
                    'Anak ' . $i,
                    'nama_anak' . $i,
                    $existingChildren[$i] ?? null,
                    $submittedChildren[$i - 1] ?? null
                );
            }
        }

        return $comparison;
    }

    /**
     * Membuat struktur comparison satu field.
     */
    private function field(
        string $label,
        string $field,
        mixed $old,
        mixed $new
    ): array {

        return [

            'label' => $label,

            'field' => $field,

            'old' => $old,

            'new' => $new,

            'changed' => trim((string) $old)
                !== trim((string) $new),

        ];
    }
}
