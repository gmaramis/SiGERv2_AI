<?php

namespace App\Services\Assistant;

/**
 * Pemeriksa jawaban model agar tidak memuat angka karangan.
 *
 * Setiap angka di jawaban harus muncul di sumber (lembar fakta, pertanyaan,
 * atau riwayat percakapan). Penomoran daftar ("1.", "2)") diabaikan.
 */
class AnswerGuard
{
    /**
     * @param  list<string>  $computed  angka hasil DerivedCalculator dan operandnya (persis seperti ditampilkan).
     *                                  Hanya diisi untuk jawaban jalur hitung; jalur model memakai bawaan [].
     * @return list<string> angka di jawaban yang tidak ditemukan pada sumber
     */
    public static function ungroundedNumbers(string $answer, string $source, array $computed = []): array
    {
        $allowed = array_flip(self::numbers($source));
        foreach (self::numbers(implode(' ', $computed)) as $number) {
            $allowed[$number] = true;
        }
        $allowed['0'] = true;

        $answer = preg_replace('/^\s*(?:\d{1,2}[.)]|[-*•])\s+/mu', '', $answer) ?? $answer;

        return array_values(array_filter(
            self::numbers($answer),
            fn (string $number): bool => ! isset($allowed[$number]),
        ));
    }

    /**
     * @return list<string>
     */
    public static function numbers(string $text): array
    {
        preg_match_all('/\d+(?:[.,]\d+)*/u', $text, $matches);

        return array_values(array_unique(array_map(
            static function (string $raw): string {
                $digits = str_replace(['.', ','], '', $raw);
                $trimmed = ltrim($digits, '0');

                return $trimmed === '' ? '0' : $trimmed;
            },
            $matches[0],
        )));
    }

    /**
     * Merapikan frasa pembuka yang sering muncul pada model kecil.
     */
    public static function tidy(string $answer): string
    {
        $answer = trim($answer);
        // UI menampilkan teks polos: buang penanda tebal dan judul markdown dari model cloud.
        $answer = preg_replace('/\*\*(.+?)\*\*|__(.+?)__/su', '$1$2', $answer) ?? $answer;
        $answer = preg_replace('/^#{1,6}\s+/mu', '', $answer) ?? $answer;
        $answer = preg_replace('/^(?:berdasarkan|menurut|dari)\s+(?:fakta|konteks|data|informasi|ringkasan)(?:\s+yang\s+(?:diberikan|tersedia|ada))?\s*,?\s*/iu', '', $answer) ?? $answer;
        $answer = preg_replace('/\b(?:pada|di)\s+bagian\s+fakta\b/iu', 'pada data', $answer) ?? $answer;

        return $answer === '' ? $answer : mb_strtoupper(mb_substr($answer, 0, 1)).mb_substr($answer, 1);
    }
}
