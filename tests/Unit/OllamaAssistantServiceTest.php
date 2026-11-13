<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\ChurchInsightsService;
use App\Services\OllamaAssistantService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class OllamaAssistantServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'assistant.ollama_url' => 'http://127.0.0.1:11434',
            'assistant.ollama_model' => 'qwen2.5:3b',
            'assistant.context_window' => 8192,
        ]);
        Carbon::setTestNow('2026-11-10 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_sends_a_permission_filtered_fact_sheet_to_local_ollama(): void
    {
        Http::fake([
            '127.0.0.1:11434/api/chat' => Http::response(['message' => ['content' => 'Berdasarkan data, kehadiran stabil dengan 42 catatan hadir.']]),
        ]);
        $insights = $this->insights([
            'today' => 'Selasa, 10 November 2026',
            'access' => ['attendance_data' => true, 'member_data' => false],
            'attendance' => ['present_30_days' => 42],
        ]);

        $answer = (new OllamaAssistantService($insights))->answer(Mockery::mock(User::class), 'Bagaimana tren pelayanan?');

        $this->assertSame('Kehadiran stabil dengan 42 catatan hadir.', $answer);
        Http::assertSent(function (Request $request): bool {
            $system = $request['messages'][0]['content'];
            $user = $request['messages'][1]['content'];

            return $request->url() === 'http://127.0.0.1:11434/api/chat'
                && $request['model'] === 'qwen2.5:3b'
                && $request['options']['temperature'] === 0
                && $request['options']['num_ctx'] === 8192
                && str_contains($system, 'Jawab HANYA berdasarkan bagian FAKTA')
                && str_contains($system, 'Jangan pernah mengarang nama orang')
                && str_contains($user, 'Catatan hadir dalam 30 hari terakhir: 42.')
                && str_contains($user, 'Tidak tersedia: akun ini tidak memiliki izin melihat data jemaat.')
                && str_contains($user, 'Hari ini adalah Selasa, 10 November 2026.')
                && ! str_contains($user, 'present_30_days');
        });
    }

    public function test_it_rejects_a_model_answer_with_invented_numbers(): void
    {
        Http::fake([
            '127.0.0.1:11434/api/chat' => Http::sequence()
                ->push(['message' => ['content' => 'Kehadiran naik 37% menjadi 512 orang.']])
                ->push(['message' => ['content' => 'Kehadiran naik menjadi 512 orang.']]),
        ]);
        $insights = $this->insights(['access' => ['attendance_data' => true], 'attendance' => ['present_30_days' => 42]]);

        $answer = (new OllamaAssistantService($insights))->answer(Mockery::mock(User::class), 'Bagaimana tren pelayanan?');

        $this->assertStringStartsWith('Maaf, saya belum dapat menjawab pertanyaan itu secara akurat', $answer);
        Http::assertSentCount(2);
    }

    public function test_it_accepts_a_corrected_answer_after_the_grounding_retry(): void
    {
        Http::fake([
            '127.0.0.1:11434/api/chat' => Http::sequence()
                ->push(['message' => ['content' => 'Ada 999 catatan hadir.']])
                ->push(['message' => ['content' => 'Ada 42 catatan hadir dalam 30 hari terakhir.']]),
        ]);
        $insights = $this->insights(['access' => ['attendance_data' => true], 'attendance' => ['present_30_days' => 42]]);

        $answer = (new OllamaAssistantService($insights))->answer(Mockery::mock(User::class), 'Ceritakan kondisi pelayanan');

        $this->assertSame('Ada 42 catatan hadir dalam 30 hari terakhir.', $answer);
        Http::assertSent(fn (Request $request): bool => count($request['messages']) === 4
            && str_contains($request['messages'][3]['content'], 'angka yang tidak ada di FAKTA (999)'));
    }

    public function test_it_answers_attendance_for_a_period_directly_from_the_database(): void
    {
        Http::fake();
        $user = Mockery::mock(User::class);
        $insights = $this->insights(['access' => ['attendance_data' => true]]);
        $insights->shouldReceive('attendanceSummary')
            ->once()
            ->withArgs(fn ($u, Carbon $start, Carbon $end): bool => $start->toDateString() === '2026-10-01' && $end->toDateString() === '2026-10-31')
            ->andReturn(['present_records' => 1443, 'unique_attendees' => 120, 'service_dates' => 9, 'absent_records' => 30]);

        $answer = (new OllamaAssistantService($insights))->answer($user, 'Berapa kehadiran bulan lalu?');

        $this->assertStringContainsString('bulan lalu (01 Oktober 2026 s.d. 31 Oktober 2026)', $answer);
        $this->assertStringContainsString('1.443 catatan hadir', $answer);
        $this->assertStringContainsString('120 orang berbeda yang hadir', $answer);
        Http::assertNothingSent();
    }

    public function test_it_uses_the_previous_topic_for_a_short_follow_up_question(): void
    {
        Http::fake();
        $insights = $this->insights(['access' => ['attendance_data' => true]]);
        $insights->shouldReceive('attendanceSummary')
            ->once()
            ->withArgs(fn ($u, Carbon $start): bool => $start->toDateString() === '2026-10-01')
            ->andReturn(['present_records' => 4, 'unique_attendees' => 1, 'service_dates' => 4, 'absent_records' => 3]);

        $answer = (new OllamaAssistantService($insights))->answer(
            Mockery::mock(User::class),
            'kalau bulan lalu?',
            [['role' => 'user', 'content' => 'Berapa kehadiran minggu ini?'], ['role' => 'assistant', 'content' => '...']],
        );

        $this->assertStringContainsString('Kehadiran pada bulan lalu', $answer);
        Http::assertNothingSent();
    }

    public function test_it_explains_missing_attendance_permission_without_calling_the_model(): void
    {
        Http::fake();
        $insights = $this->insights(['access' => ['attendance_data' => false]]);

        $answer = (new OllamaAssistantService($insights))->answer(Mockery::mock(User::class), 'Berapa kehadiran 90 hari terakhir?');

        $this->assertSame('Akun Anda belum memiliki izin untuk melihat data absensi. Hubungi administrator bila Anda memerlukan akses tersebut.', $answer);
        Http::assertNothingSent();
    }

    public function test_it_answers_member_counts_by_status_directly(): void
    {
        Http::fake();
        $insights = $this->insights([
            'access' => ['member_data' => true],
            'members' => ['total' => 217, 'active' => 126, 'by_status' => ['Jemaat Tetap' => 133, 'Simpatisan' => 84]],
        ]);
        $service = new OllamaAssistantService($insights);

        $this->assertSame('Jumlah anggota berstatus Simpatisan: 84 orang.', $service->answer(Mockery::mock(User::class), 'Berapa jumlah simpatisan?'));
        Http::assertNothingSent();
    }

    /**
     * Regresi: pertanyaan tentang atribut yang tidak ada di ringkasan atau butuh perhitungan
     * tidak boleh dijawab jalur langsung dengan angka total anggota/kehadiran.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('questionsForTheModel')]
    public function test_unsupported_or_analytical_questions_go_to_the_model(string $question): void
    {
        Http::fake(['127.0.0.1:11434/api/chat' => Http::response(['message' => ['content' => 'Data tersebut belum tersedia di ringkasan asisten.']])]);
        $insights = $this->insights([
            'access' => ['member_data' => true, 'attendance_data' => true, 'class_data' => true],
            'members' => ['total' => 217, 'active' => 126, 'by_status' => ['Jemaat Tetap' => 133, 'Simpatisan' => 84]],
            'classes' => [['name' => 'New Believers', 'members' => 11, 'present_30_days' => 1, 'most_active' => true]],
        ]);

        $answer = (new OllamaAssistantService($insights))->answer(Mockery::mock(User::class), $question);

        $this->assertSame('Data tersebut belum tersedia di ringkasan asisten.', $answer);
        Http::assertSentCount(1);
    }

    public static function questionsForTheModel(): array
    {
        return [
            ['Berapa jumlah jemaat yang sudah dibaptis?'],
            ['Berapa jumlah jemaat laki-laki?'],
            ['Berapa persen anggota yang berstatus Simpatisan?'],
            ['Berapa selisih jumlah Jemaat Tetap dan Simpatisan?'],
            ['Berapa anggota kelas New Believers?'],
            ['Kelas mana yang memiliki anggota terbanyak?'],
            ['Bagaimana tren kehadiran selama enam bulan terakhir?'],
            // Kualifikasi yang tidak didukung ringkasan (di luar 40 soal uji).
            ['Berapa jemaat yang tinggal di Manado?'],
            ['Berapa jumlah anggota yang berprofesi sebagai guru?'],
            ['Berapa anggota TIME REGAIN?'],
            ['Berapa jemaat yang punya anak?'],
            ['Berapa kehadiran ibadah pemuda bulan lalu?'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('ruleQuestions')]
    public function test_rule_parameter_questions_are_answered_from_the_rules(string $question): void
    {
        Http::fake();
        $insights = $this->insights([
            'access' => ['attendance_data' => true, 'newcomer_data' => true],
            'rules' => ['simpatisan_to_jemaat_tetap' => 'Minimal 12 tanggal kehadiran berbeda dalam 180 hari terakhir.'],
        ]);

        $answer = (new OllamaAssistantService($insights))->answer(Mockery::mock(User::class), $question);

        $this->assertStringStartsWith('Aturan yang dijalankan sistem:', $answer);
        Http::assertNothingSent();
    }

    public static function ruleQuestions(): array
    {
        return [
            ['Berapa tanggal hadir minimal agar Simpatisan menjadi Jemaat Tetap?'],
            ['Dalam berapa hari terakhir kehadiran Pendatang Baru dihitung?'],
            ['Berapa minimal catatan tidak hadir agar jemaat direkomendasikan untuk dikunjungi?'],
        ];
    }

    public function test_it_answers_visit_recommendations_directly(): void
    {
        Http::fake();
        $insights = $this->insights([
            'access' => ['visit_recommendations' => true],
            'rules' => ['visit_recommendation' => 'Minimal 3 catatan tidak hadir (Absent) dalam 28 hari terakhir.'],
            'visit_recommendations' => [['name' => 'Budi', 'absences' => 4, 'last_absence' => '08 November 2026']],
        ]);

        $answer = (new OllamaAssistantService($insights))->answer(Mockery::mock(User::class), 'Siapa jemaat yang perlu dikunjungi?');

        $this->assertStringContainsString('- Budi: 4 kali tidak hadir, terakhir 08 November 2026', $answer);
        Http::assertNothingSent();
    }

    public function test_it_answers_member_searches_from_the_matching_member_records(): void
    {
        Http::fake();
        $question = 'Coba carikan data yang berhubungan dengan Glenn D P Maramis';
        $user = Mockery::mock(User::class);
        $insights = Mockery::mock(ChurchInsightsService::class);
        $insights->shouldReceive('forUser')
            ->once()
            ->with($user, $question)
            ->andReturn([
                'access' => ['member_data' => true],
                'person_lookup' => [
                    'search' => 'Glenn D P Maramis',
                    'member_data_available' => true,
                    'user_data_available' => false,
                    'members' => [['name' => 'Glenn D P Maramis', 'status' => 'Jemaat Tetap', 'active' => true, 'time' => 'Kairos']],
                    'users' => [],
                ],
            ]);

        $answer = (new OllamaAssistantService($insights))->answer($user, $question);

        $this->assertSame(
            "Data yang cocok untuk \"Glenn D P Maramis\":\n- Data jemaat: Glenn D P Maramis (status jemaat tetap, aktif, TIME Kairos)",
            $answer,
        );
        Http::assertNothingSent();
    }

    public function test_it_explains_when_member_lookup_permission_is_missing(): void
    {
        Http::fake();
        $insights = $this->insights([
            'access' => ['member_data' => false],
            'person_lookup' => [
                'search' => 'Glenn D P Maramis',
                'member_data_available' => false,
                'user_data_available' => false,
                'members' => [],
                'users' => [],
            ],
        ]);

        $answer = (new OllamaAssistantService($insights))->answer(Mockery::mock(User::class), 'Coba carikan data jemaat bernama Glenn D P Maramis');

        $this->assertSame('Pencarian ini memerlukan izin untuk melihat data jemaat atau akun pengguna.', $answer);
        Http::assertNothingSent();
    }

    public function test_it_finds_a_user_for_a_general_related_data_search(): void
    {
        Http::fake();
        $insights = $this->insights([
            'access' => ['user_data' => true, 'member_data' => false],
            'person_lookup' => [
                'search' => 'zonatan sihombing',
                'member_data_available' => false,
                'user_data_available' => true,
                'members' => [],
                'users' => [['name' => 'Zonatan Sihombing', 'email' => 'zonatan@example.test', 'roles' => ['admin']]],
            ],
        ]);

        $answer = (new OllamaAssistantService($insights))->answer(Mockery::mock(User::class), 'Coba carikan data yang berhubungan dengan zonatan sihombing');

        $this->assertSame(
            "Data yang cocok untuk \"zonatan sihombing\":\n- Akun pengguna: Zonatan Sihombing (zonatan@example.test; peran admin)",
            $answer,
        );
        Http::assertNothingSent();
    }

    public function test_it_reports_an_error_when_ollama_fails(): void
    {
        Http::fake(['127.0.0.1:11434/api/chat' => Http::response([], 503)]);

        $this->expectException(\RuntimeException::class);

        (new OllamaAssistantService($this->insights([])))->answer(Mockery::mock(User::class), 'Tolong bantu');
    }

    public function test_it_corrects_a_model_access_denial_for_a_super_admin(): void
    {
        Http::fake([
            '127.0.0.1:11434/api/chat' => Http::response([
                'message' => ['content' => 'Anda tidak bisa bertanya tentang data jemaat karena akses Anda tidak mencakup data jemaat.'],
            ]),
        ]);
        $insights = $this->insights([
            'access' => ['is_super_admin' => true, 'member_data' => true, 'attendance_data' => true, 'class_data' => true, 'visit_recommendations' => true],
        ]);

        $answer = (new OllamaAssistantService($insights))->answer(Mockery::mock(User::class), 'Mengapa saya tidak bisa melihat data jemaat?');

        $this->assertStringContainsString('Akun Anda adalah Super Admin', $answer);
        $this->assertStringContainsString('rekomendasi kunjungan', $answer);
    }

    public function test_it_does_not_correct_a_denial_for_a_feature_the_user_cannot_access(): void
    {
        $denial = 'Anda tidak dapat melihat rekomendasi kunjungan karena akun Anda tidak memiliki izin.';
        Http::fake(['127.0.0.1:11434/api/chat' => Http::response(['message' => ['content' => $denial]])]);
        $insights = $this->insights(['access' => ['member_data' => true, 'visit_recommendations' => false]]);

        $answer = (new OllamaAssistantService($insights))->answer(Mockery::mock(User::class), 'Mengapa akun saya dibatasi?');

        $this->assertSame($denial, $answer);
    }

    public function test_it_explains_when_the_configured_model_is_missing(): void
    {
        Http::fake(['127.0.0.1:11434/api/chat' => Http::response([], 404)]);

        try {
            (new OllamaAssistantService($this->insights([])))->answer(Mockery::mock(User::class), 'Tolong bantu');
            $this->fail('Expected a missing-model error.');
        } catch (\RuntimeException $exception) {
            $this->assertSame(
                'Model Ollama "qwen2.5:3b" belum tersedia. Jalankan "ollama pull qwen2.5:3b" lalu coba lagi.',
                $exception->getMessage(),
            );
        }
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function insights(array $context): ChurchInsightsService&Mockery\MockInterface
    {
        $insights = Mockery::mock(ChurchInsightsService::class);
        $insights->shouldReceive('forUser')->once()->andReturn($context);

        return $insights;
    }
}
