<?php

namespace Tests\Unit;

use App\Services\Assistant\AnswerGuard;
use App\Services\Assistant\PeriodParser;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AssistantHelpersTest extends TestCase
{
    #[DataProvider('periods')]
    public function test_it_parses_indonesian_periods(string $question, string $start, string $end, string $label): void
    {
        $period = (new PeriodParser)->parse($question, Carbon::parse('2026-11-10'));

        $this->assertNotNull($period);
        $this->assertSame($start, $period['start']->toDateString());
        $this->assertSame($end, $period['end']->toDateString());
        $this->assertSame($label, $period['label']);
    }

    public static function periods(): array
    {
        return [
            ['berapa kehadiran hari ini', '2026-11-10', '2026-11-10', 'hari ini'],
            ['kehadiran kemarin', '2026-11-09', '2026-11-09', 'kemarin'],
            ['ibadah minggu ini', '2026-11-09', '2026-11-10', 'minggu ini'],
            ['ibadah minggu lalu', '2026-11-02', '2026-11-08', 'minggu lalu'],
            ['bulan lalu', '2026-10-01', '2026-10-31', 'bulan lalu'],
            ['bulan depan', '2026-12-01', '2026-12-31', 'bulan depan'],
            ['30 hari terakhir', '2026-10-12', '2026-11-10', '30 hari terakhir'],
            ['3 bulan terakhir', '2026-09-01', '2026-11-10', '3 bulan terakhir'],
            ['enam bulan terakhir', '2026-06-01', '2026-11-10', '6 bulan terakhir'],
            ['kehadiran oktober 2026', '2026-10-01', '2026-10-31', 'Oktober 2026'],
        ];
    }

    public function test_sunday_service_without_a_period_is_not_treated_as_a_week(): void
    {
        $this->assertNull((new PeriodParser)->parse('berapa yang hadir ibadah minggu?', Carbon::parse('2026-11-10')));
    }

    public function test_it_flags_numbers_that_are_not_in_the_facts(): void
    {
        $facts = "- Catatan hadir dalam 30 hari terakhir: 1.443.\n- Total anggota: 217 orang.";

        $this->assertSame([], AnswerGuard::ungroundedNumbers('Ada 1.443 catatan hadir dalam 30 hari dan 217 anggota.', $facts));
        $this->assertSame([], AnswerGuard::ungroundedNumbers("1. Total 217 anggota\n2. 1443 catatan", $facts));
        $this->assertSame(['25'], AnswerGuard::ungroundedNumbers('Kehadiran naik 25% dari 217 anggota.', $facts));
    }

    public function test_computed_numbers_are_allowed_but_invented_numbers_are_still_blocked(): void
    {
        $facts = "- Total anggota terdata: 230 orang.\n- Anggota dengan status Simpatisan (aktif dan tidak aktif): 92 orang.";
        $answer = 'Persentase Simpatisan: 40,0%. Perhitungan: 92 dari 230 anggota = 40,0%.';

        // Tanpa daftar angka terhitung (perilaku jalur model): 40,0 diblokir.
        $this->assertSame(['400'], AnswerGuard::ungroundedNumbers($answer, $facts));
        // Dengan angka terhitung dari DerivedCalculator: lolos.
        $this->assertSame([], AnswerGuard::ungroundedNumbers($answer, $facts, ['40,0%', '92', '230']));
        // Angka karangan tetap diblokir walau ada angka terhitung.
        $this->assertSame(['41'], AnswerGuard::ungroundedNumbers($answer.' Naik menjadi 41%.', $facts, ['40,0%', '92', '230']));
    }

    public function test_it_tidies_technical_openers(): void
    {
        $this->assertSame('Ada 3 kelas.', AnswerGuard::tidy('Berdasarkan fakta yang diberikan, ada 3 kelas.'));
    }

    public function test_it_strips_markdown_emphasis_for_the_plain_text_chat(): void
    {
        $this->assertSame(
            "Ringkasan\n- Jun 2026: 92 orang dari 230 anggota.",
            AnswerGuard::tidy("## Ringkasan\n- **Jun 2026**: 92 orang dari __230__ anggota."),
        );
    }
}
