<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\ChurchInsightsService;
use App\Services\LlmAssistantService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

/**
 * Regresi 40 soal evaluasi: jawaban jalur langsung harus identik dengan baseline yang
 * direkam dari kode SEBELUM DerivedCalculator (tests/Fixtures/assistant/baseline_40_direct.json).
 * Soal yang dulu dijawab model dicatat sebagai "<<MODEL>>".
 *
 * Merekam ulang baseline (hanya bila disengaja): RECORD_ASSISTANT_BASELINE=1 php artisan test --filter=AssistantDirectRegressionTest
 */
class AssistantDirectRegressionTest extends TestCase
{
    private const FIXTURE = __DIR__.'/../Fixtures/assistant/context_2026-11-18.json';

    private const BASELINE = __DIR__.'/../Fixtures/assistant/baseline_40_direct.json';

    private const MODEL_MARKER = '<<MODEL>>';

    /** Soal yang sengaja berubah, dengan alasan. Semua soal lain harus identik. */
    private const INTENDED_CHANGES = [
        'Q01' => 'label anggota aktif per status',
        'Q06' => 'persentase dihitung kode (DerivedCalculator)',
        'Q08' => 'selisih dihitung kode (DerivedCalculator)',
        'Q32' => 'persembahan ditolak langsung (atribut tidak dicatat), dulu ke model',
        'Q34' => 'baptisan ditolak langsung (tabel baptisan kosong), dulu ke model',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'llm.base_url' => 'https://llm.test/api/chat/completions',
            'llm.api_key' => 'test-key',
            'llm.model' => 'test-model',
            'llm.retry_delay_ms' => 0,
            'llm.log_channel' => 'null',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_direct_answers_for_the_40_evaluation_questions_match_the_baseline(): void
    {
        $answers = $this->answerAll();

        if (getenv('RECORD_ASSISTANT_BASELINE') === '1') {
            file_put_contents(self::BASELINE, json_encode($answers, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
            $this->markTestIncomplete('Baseline direkam ulang: '.count($answers).' soal.');
        }

        $baseline = json_decode((string) file_get_contents(self::BASELINE), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(40, $baseline);

        foreach ($baseline as $id => $expected) {
            if (isset(self::INTENDED_CHANGES[$id])) {
                continue;
            }
            $this->assertSame($expected, $answers[$id], "Jawaban {$id} berubah padahal tidak terkait perubahan.");
        }

        // Perubahan yang disengaja diperiksa isinya.
        $this->assertSame(
            str_replace('Dari jumlah tersebut, 138 berstatus aktif.', 'Total aktif semua status: 138; Jemaat Tetap aktif: 118; Simpatisan aktif: 20.', $baseline['Q01']),
            $answers['Q01'],
        );
        $this->assertSame(self::MODEL_MARKER, $baseline['Q06']);
        $this->assertSame(self::MODEL_MARKER, $baseline['Q08']);
        $this->assertStringContainsString('92 dari 230 anggota = 40,0%', $answers['Q06']);
        $this->assertStringContainsString('138 − 92 = 46', $answers['Q08']);
        $this->assertSame(self::MODEL_MARKER, $baseline['Q32']);
        $this->assertSame(self::MODEL_MARKER, $baseline['Q34']);
        $this->assertStringContainsString('data persembahan atau keuangan tidak tersedia', $answers['Q32']);
        $this->assertStringContainsString('data baptisan atau sidi tidak tersedia', $answers['Q34']);
    }

    public function test_q06_and_q08_make_no_cloud_call(): void
    {
        $fixture = json_decode((string) file_get_contents(self::FIXTURE), true, flags: JSON_THROW_ON_ERROR);
        Carbon::setTestNow($fixture['today']);
        Http::fake();

        foreach (['Q06', 'Q08'] as $id) {
            (new LlmAssistantService($this->insights($fixture, $id)))->answer(Mockery::mock(User::class), $fixture['questions'][$id]);
        }

        Http::assertNothingSent();
    }

    /**
     * @return array<string, string>
     */
    private function answerAll(): array
    {
        $fixture = json_decode((string) file_get_contents(self::FIXTURE), true, flags: JSON_THROW_ON_ERROR);
        Carbon::setTestNow($fixture['today']);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['role' => 'assistant', 'content' => self::MODEL_MARKER]]]])]);

        $answers = [];
        foreach ($fixture['questions'] as $id => $question) {
            $insights = $this->insights($fixture, $id);
            $answers[$id] = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), $question);
        }

        return $answers;
    }

    /**
     * @param  array<string, mixed>  $fixture
     */
    private function insights(array $fixture, string $id): ChurchInsightsService&Mockery\MockInterface
    {
        $context = $fixture['context'];
        if ($id === 'Q37') {
            $context['person_lookup'] = $fixture['person_lookup_Q37'];
        }
        $key = fn (Carbon $start, Carbon $end): string => $start->toDateString().'|'.$end->toDateString();

        $insights = Mockery::mock(ChurchInsightsService::class);
        $insights->shouldReceive('forUser')->andReturn($context);
        $insights->shouldReceive('attendanceSummary')->andReturnUsing(
            fn ($user, Carbon $start, Carbon $end): array => $fixture['attendance_summary'][$key($start, $end)]
                ?? throw new \RuntimeException("attendanceSummary tanpa data fixture: {$id} ".$key($start, $end)),
        );
        $insights->shouldReceive('newMembersBetween')->andReturnUsing(
            fn ($user, Carbon $start, Carbon $end): int => $fixture['new_members_between'][$key($start, $end)]
                ?? throw new \RuntimeException("newMembersBetween tanpa data fixture: {$id} ".$key($start, $end)),
        );
        foreach (['birthdaysBetween', 'eventsBetween'] as $method) {
            $insights->shouldReceive($method)->andThrow(new \RuntimeException("{$method} tidak diharapkan untuk {$id}"));
        }
        $insights->shouldReceive('newcomersBetween')->andThrow(new \RuntimeException("newcomersBetween tidak diharapkan untuk {$id}"));

        return $insights;
    }
}
