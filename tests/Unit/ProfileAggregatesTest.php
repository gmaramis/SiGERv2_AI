<?php

namespace Tests\Unit;

use App\Services\Assistant\DerivedCalculator;
use App\Services\Assistant\ProfileAggregates;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ProfileAggregatesTest extends TestCase
{
    #[DataProvider('ages')]
    public function test_age_groups_and_boundaries(?int $age, string $group): void
    {
        $this->assertSame($group, ProfileAggregates::ageGroup($age));
    }

    public static function ages(): array
    {
        return [[0, '<18 tahun'], [17, '<18 tahun'], [18, '18-30 tahun'], [30, '18-30 tahun'], [31, '31-45 tahun'], [45, '31-45 tahun'],
            [46, '46-60 tahun'], [60, '46-60 tahun'], [61, '>60 tahun'], [null, 'Tidak diketahui'], [-1, 'Tidak diketahui'], [130, 'Tidak diketahui']];
    }

    public function test_education_is_grouped_with_postgraduate_merged(): void
    {
        $result = ProfileAggregates::build([], [], [], [
            'Belum / Tidak Bersekolah' => 9, 'TK' => 3, 'SD' => 32, 'SMP' => 13, 'SMA/SMK' => 119, 'D1' => 2, 'D3' => 3,
            'S-1' => 49, 'S-2' => 3, 'S-3' => 3, '' => 6,
        ]);

        $this->assertSame(['Belum sekolah/TK' => 12, 'SD' => 32, 'SMP' => 13, 'SMA/SMK' => 119, 'Diploma' => 5, 'S-1' => 49, 'Pascasarjana' => 6, 'Tidak diisi' => 6], $result['education']);
    }

    public function test_groups_below_five_including_zero_are_masked_and_all_groups_are_listed(): void
    {
        $result = ProfileAggregates::build(['Pria' => 109, 'Wanita' => 4], ['Single' => 5, 'Menikah' => 1, 'Duda/Janda' => 2], [], []);

        $this->assertSame(['Pria' => 109, 'Wanita' => '<5', 'Tidak diisi' => '<5'], $result['gender']);
        $this->assertSame(['Single' => 5, 'Menikah' => '<5', 'Duda/Janda' => '<5', 'Tidak diisi' => '<5'], $result['marital']);
        $this->assertSame(array_fill_keys(ProfileAggregates::GROUPS['age'], '<5'), $result['age']);
    }

    public function test_unknown_values_go_to_not_filled(): void
    {
        $result = ProfileAggregates::build(['X' => 7, 'Pria' => 10], ['Cerai' => 6, 'aneh' => 8], [], []);

        $this->assertSame(['Pria' => 10, 'Wanita' => '<5', 'Tidak diisi' => 7], $result['gender']);
        $this->assertSame(['Single' => '<5', 'Menikah' => '<5', 'Duda/Janda' => 6, 'Tidak diisi' => 8], $result['marital']);
    }

    // ------------------------------------------------------------------ kalkulator profil

    private static function context(array $profile = []): array
    {
        return [
            'scope' => 'seluruh data',
            'members' => [
                'total' => 230, 'active' => 138, 'by_status' => ['Jemaat Tetap' => 138, 'Simpatisan' => 92],
                'active_by_status' => ['Jemaat Tetap' => 118, 'Simpatisan' => 20],
                'profile' => $profile ?: [
                    'gender' => ['Pria' => 109, 'Wanita' => 121, 'Tidak diisi' => '<5'],
                    'marital' => ['Single' => 143, 'Menikah' => 85, 'Duda/Janda' => '<5', 'Tidak diisi' => '<5'],
                    'age' => ['<18 tahun' => 43, '18-30 tahun' => 93, '31-45 tahun' => 53, '46-60 tahun' => 25, '>60 tahun' => 16, 'Tidak diketahui' => '<5'],
                    'education' => ['Belum sekolah/TK' => 12, 'SD' => 32, 'SMP' => 13, 'SMA/SMK' => 119, 'Diploma' => '<5', 'S-1' => 49, 'Pascasarjana' => '<5', 'Tidak diisi' => '<5'],
                ],
            ],
        ];
    }

    #[DataProvider('computable')]
    public function test_profile_calculations(string $question, string $operation, float|int $result): void
    {
        $r = (new DerivedCalculator)->calculate($question, self::context());

        $this->assertSame($operation, $r['operation']);
        $this->assertEquals($result, $r['result']);
    }

    public static function computable(): array
    {
        return [
            ['Berapa persen anggota wanita?', 'percent', 52.6],
            ['Berapa persen jemaat laki-laki?', 'percent', 47.4],
            ['Berapa selisih jemaat pria dan wanita?', 'difference', 12],
            ['Berapa persen jemaat yang belum menikah?', 'percent', 62.2],
            ['Berapa persen anggota yang sudah menikah?', 'percent', 37.0],
            ['Berapa persen jemaat yang berusia di atas 60 tahun?', 'percent', 7.0],
            ['Berapa persen jemaat usia di bawah 18 tahun?', 'percent', 18.7],
            ['Berapa jumlah jemaat usia 18-30 tahun dan 31-45 tahun?', 'sum', 146],
            ['Berapa persen anggota lulusan S-1?', 'percent', 21.3],
            ['Berapa kali lipat jemaat lulusan SMA/SMK dibanding lulusan SD?', 'ratio', 3.7],
        ];
    }

    #[DataProvider('maskedQuestions')]
    public function test_masked_groups_cannot_be_used_as_operands(string $question): void
    {
        $r = (new DerivedCalculator)->calculate($question, self::context());

        $this->assertNull($r['result']);
        $this->assertStringContainsString('tidak dapat dihitung', $r['answer']);
        $this->assertStringContainsString('disamarkan (kurang dari 5 orang)', $r['answer']);
        $this->assertSame([], $r['numbers']);
        $this->assertContains('<5', array_column($r['operands'], 'value'));
    }

    public static function maskedQuestions(): array
    {
        return [
            ['Berapa persen jemaat berpendidikan pascasarjana?'],
            ['Berapa selisih jemaat duda atau janda dan yang menikah?'],
            ['Berapa jumlah jemaat lulusan diploma dan S-1?'],
        ];
    }

    #[DataProvider('notComputable')]
    public function test_cross_tabulation_and_mixed_dimensions_are_not_computed(string $question): void
    {
        $this->assertNull((new DerivedCalculator)->calculate($question, self::context()));
    }

    public static function notComputable(): array
    {
        return [
            'tabulasi silang jenis kelamin x nikah' => ['Berapa persen jemaat wanita yang sudah menikah?'],
            'tabulasi silang jenis kelamin x aktif' => ['Berapa persen jemaat wanita yang aktif?'],
            'tabulasi silang status x nikah' => ['Berapa persen Simpatisan yang belum menikah?'],
            'dimensi berbeda' => ['Berapa selisih jemaat pria dan jemaat lulusan S-1?'],
            'relasi persen tidak sah' => ['Berapa persen jemaat pria dari jemaat wanita?'],
        ];
    }

    public function test_no_profile_context_means_no_result(): void
    {
        $context = self::context();
        unset($context['members']['profile']);

        $this->assertNull((new DerivedCalculator)->calculate('Berapa persen anggota wanita?', $context));
        $this->assertNull((new DerivedCalculator)->calculate('Berapa persen anggota wanita?', ['scope' => 'seluruh data']));
    }
}
