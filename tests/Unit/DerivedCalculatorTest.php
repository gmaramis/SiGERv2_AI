<?php

namespace Tests\Unit;

use App\Services\Assistant\DerivedCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DerivedCalculatorTest extends TestCase
{
    /**
     * Konteks Super Admin 18 Nov 2026 (angka sesuai basis data; aktif per status diverifikasi dengan SQL).
     *
     * @return array<string, mixed>
     */
    private static function context(): array
    {
        return [
            'scope' => 'seluruh data',
            'access' => ['member_data' => true, 'attendance_data' => true, 'class_data' => true, 'newcomer_data' => true],
            'members' => [
                'total' => 230, 'active' => 138,
                'by_status' => ['Jemaat Tetap' => 138, 'Simpatisan' => 92],
                'active_by_status' => ['Jemaat Tetap' => 118, 'Simpatisan' => 20],
            ],
            'classes' => [
                ['name' => 'Kelas Orang Tua Rohani', 'members' => 4, 'present_30_days' => 0],
                ['name' => 'New Believers', 'members' => 11, 'present_30_days' => 1],
                ['name' => 'New Joiners', 'members' => 5, 'present_30_days' => 0],
                ['name' => 'Time Leaders I', 'members' => 4, 'present_30_days' => 0],
                ['name' => 'Time Leaders II', 'members' => 1, 'present_30_days' => 0],
                ['name' => 'Time Leaders III', 'members' => 1, 'present_30_days' => 0],
            ],
            'growth_by_month' => [
                ['month' => 'Jun 2026', 'new_members' => 2, 'unique_attendees' => 92],
                ['month' => 'Jul 2026', 'new_members' => 12, 'unique_attendees' => 128],
                ['month' => 'Agt 2026', 'new_members' => 1, 'unique_attendees' => 116],
                ['month' => 'Sep 2026', 'new_members' => 3, 'unique_attendees' => 7],
                ['month' => 'Okt 2026', 'new_members' => 4, 'unique_attendees' => 6],
                ['month' => 'Nov 2026', 'new_members' => 4, 'unique_attendees' => 5],
            ],
            'newcomers' => ['this_month' => 0, 'last_month' => 0, 'total' => 998, 'converted_to_simpatisan' => 6],
        ];
    }

    private function calc(string $question, ?array $context = null): ?array
    {
        return (new DerivedCalculator)->calculate($question, $context ?? self::context());
    }

    // ------------------------------------------------------------------ persentase

    public function test_percentage_of_a_status_uses_total_members_as_the_implicit_whole(): void
    {
        $result = $this->calc('Berapa persen anggota yang berstatus Simpatisan?');

        $this->assertSame('percent', $result['operation']);
        $this->assertSame(40.0, $result['result']);
        $this->assertStringContainsString('40,0%', $result['answer']);
        $this->assertStringContainsString('92 dari 230 anggota = 40,0%', $result['answer']);
        $this->assertSame([['label' => 'anggota berstatus Simpatisan', 'value' => 92], ['label' => 'anggota terdata', 'value' => 230]], $result['operands']);
    }

    public function test_percentage_is_rounded_to_one_decimal_with_a_comma(): void
    {
        $this->assertSame(46.2, $this->calc('Berapa persen anggota baru Juli 2026 dari total anggota baru enam bulan terakhir?')['result']); // 12/26 = 46,15...
        $this->assertStringContainsString('85,5%', $this->calc('Berapa persen Jemaat Tetap yang aktif?')['answer']); // 118/138 = 85,51...

        $context = self::context();
        $context['members'] = ['total' => 3, 'active' => 1, 'by_status' => ['Simpatisan' => 1, 'Jemaat Tetap' => 2]];
        $this->assertStringContainsString('33,3%', $this->calc('Berapa persen Simpatisan?', $context)['answer']);
    }

    public function test_percentage_of_active_members_per_status_uses_that_status_as_the_whole(): void
    {
        $result = $this->calc('Berapa persen Jemaat Tetap yang aktif?');

        $this->assertSame([['label' => 'Jemaat Tetap yang aktif', 'value' => 118], ['label' => 'anggota berstatus Jemaat Tetap', 'value' => 138]], $result['operands']);
    }

    public function test_percentage_with_a_zero_denominator_returns_a_safe_answer(): void
    {
        $context = self::context();
        $context['members'] = ['total' => 0, 'active' => 0, 'by_status' => [], 'active_by_status' => []];

        $result = $this->calc('Berapa persen anggota yang berstatus Simpatisan?', $context);

        $this->assertNull($result['result']);
        $this->assertStringContainsString('tidak dapat dihitung karena pembagi', $result['answer']);
        $this->assertStringContainsString('bernilai 0', $result['answer']);
    }

    // ------------------------------------------------------------------ selisih

    public function test_difference_shows_the_absolute_value_and_who_is_larger(): void
    {
        $result = $this->calc('Berapa selisih jumlah Jemaat Tetap dan Simpatisan?');
        $this->assertSame(46, $result['result']);
        $this->assertStringContainsString(': 46 anggota. Anggota berstatus Jemaat Tetap lebih banyak.', $result['answer']);
        $this->assertStringContainsString('138 − 92 = 46', $result['answer']);

        // Urutan terbalik tetap menghasilkan nilai mutlak.
        $reversed = $this->calc('Berapa selisih Simpatisan dan Jemaat Tetap?');
        $this->assertSame(46, $reversed['result']);
        $this->assertStringContainsString('Jemaat Tetap lebih banyak', $reversed['answer']);
    }

    public function test_difference_between_classes_and_months(): void
    {
        $this->assertSame(6, $this->calc('Berapa selisih anggota kelas New Believers dan New Joiners?')['result']);
        $this->assertSame(12, $this->calc('Berapa selisih kehadiran unik Juli dan Agustus 2026?')['result']);
        $this->assertSame(11, $this->calc('Berapa selisih anggota baru Juli dan Agustus 2026?')['result']);
    }

    public function test_difference_of_equal_values_says_both_are_equal(): void
    {
        $this->assertStringContainsString('Keduanya sama banyak.', $this->calc('Berapa selisih anggota kelas Time Leaders II dan Time Leaders III?')['answer']);
    }

    // ------------------------------------------------------------------ rasio

    public function test_ratio(): void
    {
        $result = $this->calc('Berapa kali lipat jumlah Jemaat Tetap dibanding Simpatisan?');

        $this->assertSame('ratio', $result['operation']);
        $this->assertSame(1.5, $result['result']);
        $this->assertStringContainsString('adalah 1,5 kali', $result['answer']);
        $this->assertSame(25.6, $this->calc('Berapa kali lipat kehadiran unik Juli 2026 dibanding November 2026?')['result']);
    }

    public function test_ratio_with_a_zero_denominator_returns_a_safe_answer(): void
    {
        $result = $this->calc('Berapa kali lipat pendatang baru bulan lalu dibanding pendatang baru bulan ini?');

        $this->assertNull($result['result']);
        $this->assertStringContainsString('tidak dapat dihitung karena pembagi (pendatang baru bulan ini) bernilai 0', $result['answer']);
    }

    // ------------------------------------------------------------------ jumlah

    #[DataProvider('classSums')]
    public function test_sum_of_classes_with_shorthand_names(string $question): void
    {
        $result = $this->calc($question);

        $this->assertSame('sum', $result['operation']);
        $this->assertSame(6, $result['result']);
        $this->assertStringContainsString('4 + 1 + 1 = 6', $result['answer']);
        $this->assertStringContainsString('lebih dari satu kelas', $result['answer']);
    }

    public static function classSums(): array
    {
        return [
            ['Berapa total anggota kelas Time Leaders I, II, dan III?'],
            ['Berapa total anggota Time Leaders I+II+III?'],
            ['Berapa jumlah anggota Time Leaders I, Time Leaders II, dan Time Leaders III?'],
        ];
    }

    public function test_sum_of_active_members_per_status(): void
    {
        $this->assertSame(138, $this->calc('Berapa jumlah Simpatisan aktif dan Jemaat Tetap aktif?')['result']);
    }

    // ------------------------------------------------------------------ fallback (tidak menebak)

    #[DataProvider('ambiguousQuestions')]
    public function test_ambiguous_or_unsupported_questions_fall_back_to_the_model(string $question): void
    {
        $this->assertNull($this->calc($question));
    }

    public static function ambiguousQuestions(): array
    {
        return [
            'kehadiran tanpa "unik": catatan atau orang?' => ['Berapa selisih kehadiran Juli dan Agustus 2026?'],
            'kualifikasi tidak dikenal' => ['Berapa persen Simpatisan laki-laki?'],
            'kota' => ['Berapa persen anggota yang tinggal di Manado?'],
            'data keuangan' => ['Berapa persen persembahan bulan ini dibanding bulan lalu?'],
            'baptisan' => ['Berapa selisih jumlah baptisan tahun ini dan tahun lalu?'],
            'tanpa operand' => ['Berapa persen jemaat?'],
            'selisih tiga operand' => ['Berapa selisih anggota kelas New Believers, New Joiners, dan Time Leaders I?'],
            'relasi persen tidak sah' => ['Berapa persen Jemaat Tetap dari Simpatisan?'],
            'satuan berbeda' => ['Berapa selisih anggota baru Juli 2026 dan Simpatisan?'],
            'bulan di luar 6 bulan' => ['Berapa selisih anggota baru Januari dan Februari 2026?'],
            'entitas disebut dua kali' => ['Berapa selisih Simpatisan dan Simpatisan?'],
            'dua operasi' => ['Berapa persen selisih Jemaat Tetap dan Simpatisan?'],
            'perbandingan, bukan jumlah' => ['Apakah jumlah Jemaat Tetap lebih banyak daripada Simpatisan?'],
            'jumlah satu operand' => ['Berapa total anggota baru selama enam bulan terakhir?'],
            'rata-rata bukan 4 jenis' => ['Berapa rata-rata orang berbeda yang hadir per bulan dalam enam bulan terakhir?'],
            'persen anggota baru tanpa penyebut' => ['Berapa persen anggota baru Juli 2026?'],
            'jumlah tumpang tindih' => ['Berapa jumlah anggota aktif dan Simpatisan?'],
        ];
    }

    // ------------------------------------------------------------------ izin

    public function test_no_result_from_data_the_user_may_not_see(): void
    {
        $noMembers = self::context();
        unset($noMembers['members']);
        $this->assertNull($this->calc('Berapa persen anggota yang berstatus Simpatisan?', $noMembers));
        $this->assertNull($this->calc('Berapa selisih jumlah Jemaat Tetap dan Simpatisan?', $noMembers));

        $noClasses = self::context();
        unset($noClasses['classes']);
        $this->assertNull($this->calc('Berapa selisih anggota kelas New Believers dan New Joiners?', $noClasses));

        $noGrowth = self::context();
        unset($noGrowth['growth_by_month']);
        $this->assertNull($this->calc('Berapa selisih kehadiran unik Juli dan Agustus 2026?', $noGrowth));

        $noNewcomers = self::context();
        unset($noNewcomers['newcomers']);
        $this->assertNull($this->calc('Berapa persen pendatang baru yang sudah naik menjadi simpatisan?', $noNewcomers));

        $noActiveBreakdown = self::context();
        unset($noActiveBreakdown['members']['active_by_status']);
        $this->assertNull($this->calc('Berapa persen Jemaat Tetap yang aktif?', $noActiveBreakdown));
    }

    public function test_time_scoped_results_say_so(): void
    {
        $context = self::context();
        $context['scope'] = 'TIME yang terhubung dengan akun';
        $context['members'] = ['total' => 24, 'active' => 19, 'by_status' => ['Jemaat Tetap' => 20, 'Simpatisan' => 4], 'active_by_status' => ['Jemaat Tetap' => 16, 'Simpatisan' => 3]];

        $result = $this->calc('Berapa persen anggota yang berstatus Simpatisan?', $context);

        $this->assertStringContainsString('4 dari 24 anggota = 16,7%', $result['answer']);
        $this->assertStringContainsString('Cakupan data: TIME yang terhubung dengan akun.', $result['answer']);
    }

    public function test_reported_numbers_are_the_result_and_its_operands(): void
    {
        $this->assertSame(['40,0%', '92', '230'], $this->calc('Berapa persen anggota yang berstatus Simpatisan?')['numbers']);
    }
}
