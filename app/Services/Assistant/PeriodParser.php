<?php

namespace App\Services\Assistant;

use Illuminate\Support\Carbon;

/**
 * Mengenali periode waktu dari pertanyaan berbahasa Indonesia.
 *
 * Contoh: "hari ini", "kemarin", "minggu ini", "minggu lalu", "bulan ini",
 * "bulan lalu", "tahun ini", "30 hari terakhir", "3 bulan terakhir",
 * "Oktober 2026".
 */
class PeriodParser
{
    private const MONTHS = [
        'januari' => 1, 'februari' => 2, 'pebruari' => 2, 'maret' => 3, 'april' => 4,
        'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8, 'september' => 9,
        'oktober' => 10, 'november' => 11, 'nopember' => 11, 'desember' => 12,
    ];

    private const NUMBER_WORDS = [
        'satu' => 1, 'dua' => 2, 'tiga' => 3, 'empat' => 4, 'lima' => 5, 'enam' => 6,
        'tujuh' => 7, 'delapan' => 8, 'sembilan' => 9, 'sepuluh' => 10, 'sebelas' => 11, 'dua belas' => 12,
    ];

    /**
     * @return array{start: Carbon, end: Carbon, label: string}|null
     */
    public function parse(string $text, ?Carbon $today = null): ?array
    {
        $today = ($today ?? today())->copy()->startOfDay();
        $text = mb_strtolower($text);
        $text = preg_replace_callback(
            '/\b(satu|dua belas|sebelas|sepuluh|sembilan|delapan|tujuh|enam|lima|empat|tiga|dua)\b(?=\s*(?:hari|minggu|pekan|bulan|tahun))/u',
            fn (array $m): string => (string) self::NUMBER_WORDS[$m[1]],
            $text,
        ) ?? $text;

        if (preg_match('/\b(\d{1,3})\s*(hari|minggu|pekan|bulan|tahun)\s*(?:terakhir|belakangan|ke\s*belakang|yang\s+lalu)\b/u', $text, $m) === 1) {
            $amount = max(1, min(999, (int) $m[1]));

            return match ($m[2]) {
                'hari' => $this->make($today->copy()->subDays($amount - 1), $today, $amount.' hari terakhir'),
                'minggu', 'pekan' => $this->make($today->copy()->subDays($amount * 7 - 1), $today, $amount.' minggu terakhir'),
                // Sama dengan panel "Pertumbuhan 6 bulan": N bulan kalender termasuk bulan berjalan.
                'bulan' => $this->make($today->copy()->startOfMonth()->subMonthsNoOverflow($amount - 1), $today, $amount.' bulan terakhir'),
                'tahun' => $this->make($today->copy()->subYearsNoOverflow($amount)->addDay(), $today, $amount.' tahun terakhir'),
            };
        }

        if (preg_match('/\bhari\s+ini\b/u', $text) === 1) {
            return $this->make($today, $today, 'hari ini');
        }

        if (preg_match('/\bkemarin\b/u', $text) === 1 && preg_match('/\b(?:minggu|pekan|bulan|tahun)\s+kemarin\b/u', $text) !== 1) {
            return $this->make($today->copy()->subDay(), $today->copy()->subDay(), 'kemarin');
        }

        if (preg_match('/\b(?:minggu|pekan)\s+ini\b/u', $text) === 1) {
            return $this->make($today->copy()->startOfWeek(), $today, 'minggu ini');
        }

        if (preg_match('/\b(?:minggu|pekan)\s+(?:lalu|kemarin|sebelumnya)\b/u', $text) === 1) {
            $start = $today->copy()->startOfWeek()->subWeek();

            return $this->make($start, $start->copy()->endOfWeek()->startOfDay(), 'minggu lalu');
        }

        if (preg_match('/\b(?:minggu|pekan)\s+depan\b/u', $text) === 1) {
            $start = $today->copy()->startOfWeek()->addWeek();

            return $this->make($start, $start->copy()->endOfWeek()->startOfDay(), 'minggu depan');
        }

        if (preg_match('/\bbulan\s+depan\b/u', $text) === 1) {
            $start = $today->copy()->startOfMonth()->addMonthNoOverflow();

            return $this->make($start, $start->copy()->endOfMonth()->startOfDay(), 'bulan depan');
        }

        if (preg_match('/\bbulan\s+ini\b/u', $text) === 1) {
            return $this->make($today->copy()->startOfMonth(), $today, 'bulan ini');
        }

        if (preg_match('/\bbulan\s+(?:lalu|kemarin|sebelumnya)\b/u', $text) === 1) {
            $start = $today->copy()->startOfMonth()->subMonthNoOverflow();

            return $this->make($start, $start->copy()->endOfMonth()->startOfDay(), 'bulan lalu');
        }

        if (preg_match('/\btahun\s+ini\b/u', $text) === 1) {
            return $this->make($today->copy()->startOfYear(), $today, 'tahun ini');
        }

        if (preg_match('/\btahun\s+(?:lalu|kemarin|sebelumnya)\b/u', $text) === 1) {
            $start = $today->copy()->startOfYear()->subYear();

            return $this->make($start, $start->copy()->endOfYear()->startOfDay(), 'tahun lalu');
        }

        $monthPattern = implode('|', array_keys(self::MONTHS));
        if (preg_match('/\b('.$monthPattern.')(?:\s+(\d{4}))?\b/u', $text, $m) === 1) {
            $year = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : $today->year;
            $start = Carbon::create($year, self::MONTHS[$m[1]], 1)->startOfDay();
            $end = $start->copy()->endOfMonth()->startOfDay();

            return $this->make($start, $end->gt($today) && $start->lte($today) ? $today : $end, $start->locale('id')->translatedFormat('F Y'));
        }

        return null;
    }

    /**
     * @return array{start: Carbon, end: Carbon, label: string}
     */
    private function make(Carbon $start, Carbon $end, string $label): array
    {
        return ['start' => $start->copy()->startOfDay(), 'end' => $end->copy()->startOfDay(), 'label' => $label];
    }

    public static function describe(array $period): string
    {
        $start = $period['start']->copy()->locale('id');
        $end = $period['end']->copy()->locale('id');
        $range = $start->isSameDay($end)
            ? $start->translatedFormat('d F Y')
            : $start->translatedFormat('d F Y').' s.d. '.$end->translatedFormat('d F Y');

        return $period['label'].' ('.$range.')';
    }
}
