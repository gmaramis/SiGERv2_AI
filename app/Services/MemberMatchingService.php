<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\MemberUpdateSubmission;
use Illuminate\Support\Collection;

class MemberMatchingService
{
    public function find(MemberUpdateSubmission $submission): Collection
    {
        $matches = collect();

        foreach (Anggota::all() as $anggota) {

            $score = 0;
            $reasons = [];

            /*
            |--------------------------------------------------------------------------
            | Nomor KTP
            |--------------------------------------------------------------------------
            */

            if (
                filled($submission->no_ktp) &&
                filled($anggota->no_ktp) &&
                trim($submission->no_ktp) === trim($anggota->no_ktp)
            ) {

                $score += 100;

                $reasons[] = 'Nomor KTP sama';

            }

            /*
            |--------------------------------------------------------------------------
            | Nomor HP
            |--------------------------------------------------------------------------
            */

            if (
                filled($submission->phone) &&
                filled($anggota->no_telp)
            ) {

                if (
                    $this->normalizePhone($submission->phone)
                    ===
                    $this->normalizePhone($anggota->no_telp)
                ) {

                    $score += 80;

                    $reasons[] = 'Nomor WhatsApp sama';

                }

            }

            /*
            |-------------------------------------------------------------------
            | Matching Nama Berbasis Token
            |-------------------------------------------------------------------
            */
            
            $nameScore = $this->calculateNameScore(
                $submission->full_name,
                $anggota->nama
            );
            
            if ($nameScore > 0) {
            
                $score += $nameScore;
            
                $reasons[] = "Kemiripan nama {$nameScore}%";
            
            }
            
            /*
            |--------------------------------------------------------------------------
            | Tanggal Lahir
            |--------------------------------------------------------------------------
            */

            if (
                filled($submission->birth_date) &&
                filled($anggota->tgl_lahir) &&
                $submission->birth_date == $anggota->tgl_lahir
            ) {

                $score += 30;

                $reasons[] = 'Tanggal lahir sama';

            }

            if ($score > 0) {

                $matches->push([

                    'anggota' => $anggota,

                    'score' => $score,

                    'reasons' => $reasons,

                ]);

            }

        }

        return $matches
            ->sortByDesc('score')
            ->values();
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9+]/', '', $phone) ?? '';

        if (str_starts_with($phone, '08')) {
            return '+62'.substr($phone, 1);
        }

        if (str_starts_with($phone, '62')) {
            return '+'.$phone;
        }

        return $phone;
    }
    
    private function calculateNameScore(
    string $submissionName,
    string $anggotaName
): int
{
    $submission = collect(
        preg_split('/\s+/', mb_strtolower(trim($submissionName)))
    );

    $anggota = collect(
        preg_split('/\s+/', mb_strtolower(trim($anggotaName)))
    );

    $matched = 0;

    foreach ($submission as $word) {

        foreach ($anggota as $target) {

            // sama persis
            if ($word === $target) {

                $matched++;
                break;

            }

            // singkatan
            if (
                strlen($word) == 1 &&
                str_starts_with($target, $word)
            ) {

                $matched++;
                break;

            }

            if (
                strlen($target) == 1 &&
                str_starts_with($word, $target)
            ) {

                $matched++;
                break;

            }

        }

    }

    if ($submission->count() == 0) {
        return 0;
    }

    return (int) round(
        ($matched / $submission->count()) * 100
    );
}
}