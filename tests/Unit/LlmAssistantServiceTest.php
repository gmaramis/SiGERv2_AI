<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Assistant\LlmException;
use App\Services\ChurchInsightsService;
use App\Services\LlmAssistantService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class LlmAssistantServiceTest extends TestCase
{
    private const URL = 'https://llm.test/api/chat/completions';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'llm.base_url' => self::URL,
            'llm.api_key' => 'test-key',
            'llm.model' => 'test-model',
            'llm.timeout' => 45,
            'llm.max_tokens' => 600,
            'llm.seed' => 7,
            'llm.retry_delay_ms' => 0,
            // Jangan menulis ke log metrik asli (storage/logs/assistant-*.log) saat test.
            'llm.log_channel' => 'null',
        ]);
        Carbon::setTestNow('2026-11-10 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_sends_a_permission_filtered_fact_sheet_to_the_cloud_model(): void
    {
        Http::fake([
            self::URL => Http::response(self::completion('Berdasarkan data, kehadiran stabil dengan 42 catatan hadir.')),
        ]);
        $insights = $this->insights([
            'today' => 'Selasa, 10 November 2026',
            'access' => ['attendance_data' => true, 'member_data' => false],
            'attendance' => ['present_30_days' => 42],
        ]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Bagaimana tren pelayanan?');

        $this->assertSame('Kehadiran stabil dengan 42 catatan hadir.', $answer);
        Http::assertSent(function (Request $request): bool {
            $system = $request['messages'][0]['content'];
            $user = $request['messages'][1]['content'];

            return $request->url() === self::URL
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer test-key')
                && $request->hasHeader('Content-Type', 'application/json')
                && $request['model'] === 'test-model'
                && $request['temperature'] === 0
                && $request['max_tokens'] === 600
                && $request['seed'] === 7
                && ! isset($request['options'])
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
            self::URL => Http::sequence()
                ->push(self::completion('Kehadiran naik 37% menjadi 512 orang.'))
                ->push(self::completion('Kehadiran naik menjadi 512 orang.')),
        ]);
        $insights = $this->insights(['access' => ['attendance_data' => true], 'attendance' => ['present_30_days' => 42]]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Bagaimana tren pelayanan?');

        $this->assertStringStartsWith('Maaf, saya belum dapat menjawab pertanyaan itu secara akurat', $answer);
        Http::assertSentCount(2);
    }

    public function test_it_accepts_a_corrected_answer_after_the_grounding_retry(): void
    {
        Http::fake([
            self::URL => Http::sequence()
                ->push(self::completion('Ada 999 catatan hadir.'))
                ->push(self::completion('Ada 42 catatan hadir dalam 30 hari terakhir.')),
        ]);
        $insights = $this->insights(['access' => ['attendance_data' => true], 'attendance' => ['present_30_days' => 42]]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Ceritakan kondisi pelayanan');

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

        $answer = (new LlmAssistantService($insights))->answer($user, 'Berapa kehadiran bulan lalu?');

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

        $answer = (new LlmAssistantService($insights))->answer(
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

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Berapa kehadiran 90 hari terakhir?');

        $this->assertSame('Akun Anda belum memiliki izin untuk melihat data absensi. Hubungi administrator bila Anda memerlukan akses tersebut.', $answer);
        Http::assertNothingSent();
    }

    public function test_derived_percentage_q06_is_computed_by_code_without_calling_the_cloud(): void
    {
        Http::fake();
        $insights = $this->insights(['access' => ['member_data' => true], 'members' => self::MEMBERS]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Berapa persen anggota yang berstatus Simpatisan?');

        $this->assertStringContainsString('40,0%', $answer);
        $this->assertStringContainsString('92 dari 230 anggota = 40,0%', $answer);
        Http::assertNothingSent();
    }

    public function test_derived_difference_q08_is_computed_by_code_without_calling_the_cloud(): void
    {
        Http::fake();
        $insights = $this->insights(['access' => ['member_data' => true], 'members' => self::MEMBERS]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Berapa selisih jumlah Jemaat Tetap dan Simpatisan?');

        $this->assertStringContainsString(': 46 anggota.', $answer);
        $this->assertStringContainsString('Jemaat Tetap lebih banyak', $answer);
        $this->assertStringContainsString('138 − 92 = 46', $answer);
        Http::assertNothingSent();
    }

    public function test_derived_calculation_is_not_available_without_member_permission(): void
    {
        Http::fake([self::URL => Http::response(self::completion('Data tersebut belum tersedia di ringkasan asisten.'))]);
        $insights = $this->insights(['access' => ['member_data' => false]]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Berapa persen anggota yang berstatus Simpatisan?');

        $this->assertStringNotContainsString('%', $answer);
        Http::assertSent(fn (Request $request): bool => ! str_contains($request['messages'][1]['content'], 'Total anggota terdata'));
    }

    public function test_derived_calculation_is_logged_with_operation_operands_and_result(): void
    {
        config(['llm.log_channel' => 'assistant']);
        $logged = [];
        Log::shouldReceive('channel')->with('assistant')->andReturnSelf();
        Log::shouldReceive('info')->andReturnUsing(function (string $message, array $context) use (&$logged): void {
            $logged[] = $context;
        });
        Http::fake();
        $insights = $this->insights(['access' => ['member_data' => true], 'members' => self::MEMBERS]);

        (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Berapa persen anggota yang berstatus Simpatisan?');

        $this->assertSame('computed', $logged[0]['path']);
        $this->assertTrue($logged[0]['computed']);
        $this->assertSame('percent', $logged[0]['operation']);
        $this->assertSame([['label' => 'anggota berstatus Simpatisan', 'value' => 92], ['label' => 'anggota terdata', 'value' => 230]], $logged[0]['operands']);
        $this->assertSame(40.0, $logged[0]['result']);
        $this->assertSame(0, $logged[0]['model_calls']);
    }

    public function test_member_total_answer_labels_active_counts_per_status(): void
    {
        Http::fake();
        $insights = $this->insights(['access' => ['member_data' => true], 'members' => self::MEMBERS]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Berapa total anggota jemaat saat ini?');

        $this->assertStringContainsString('Total aktif semua status: 138; Jemaat Tetap aktif: 118; Simpatisan aktif: 20.', $answer);
        $this->assertStringNotContainsString('Dari jumlah tersebut', $answer);
    }

    public function test_fact_sheet_and_prompt_separate_active_from_membership_status(): void
    {
        Http::fake([self::URL => Http::response(self::completion('Data tersebut belum tersedia di ringkasan asisten.'))]);
        $insights = $this->insights(['access' => ['member_data' => true], 'members' => self::MEMBERS]);

        (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Bagaimana kondisi jemaat secara umum?');

        Http::assertSent(function (Request $request): bool {
            $system = $request['messages'][0]['content'];
            $facts = $request['messages'][1]['content'];

            return str_contains($system, '"Aktif" dan "Jemaat Tetap" bukan sinonim')
                && str_contains($facts, 'Anggota aktif (semua status digabung): 138 orang.')
                && str_contains($facts, 'Anggota dengan status Jemaat Tetap (aktif dan tidak aktif): 138 orang.')
                && str_contains($facts, 'Jemaat Tetap yang aktif: 118 orang.')
                && str_contains($facts, 'Simpatisan yang aktif: 20 orang.');
        });
    }

    public function test_derived_calculation_runs_before_other_direct_answers(): void
    {
        Http::fake();
        $insights = $this->insights([
            'access' => ['member_data' => true, 'newcomer_data' => true],
            'members' => self::MEMBERS,
            'newcomers' => ['this_month' => 0, 'last_month' => 0, 'total' => 998, 'converted_to_simpatisan' => 6],
        ]);

        // Tanpa urutan ini, cabang pendatang baru menjawab "6 dari 998" tanpa persentase.
        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Berapa persen pendatang baru yang sudah naik menjadi simpatisan?');

        $this->assertStringContainsString('6 dari 998 orang = 0,6%', $answer);
        Http::assertNothingSent();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('allTimeNewcomerQuestions')]
    public function test_all_time_newcomer_total_is_not_answered_with_this_month_h14(string $question): void
    {
        Http::fake();
        $insights = $this->insights([
            'access' => ['newcomer_data' => true],
            'newcomers' => ['this_month' => 0, 'last_month' => 0, 'total' => 998, 'converted_to_simpatisan' => 6],
        ]);
        $insights->shouldNotReceive('newcomersBetween');

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), $question);

        $this->assertSame('Total pendatang baru yang terdata (sepanjang pencatatan): 998 orang.', $answer);
        Http::assertNothingSent();
    }

    public static function allTimeNewcomerQuestions(): array
    {
        return [
            ['Berapa total pendatang baru yang pernah terdata?'], // H14
            ['Ada berapa seluruh pendatang baru?'],
            ['Berapa jumlah pendatang baru sepanjang pencatatan?'],
        ];
    }

    public function test_newcomer_question_with_a_period_still_uses_that_period(): void
    {
        Http::fake();
        $insights = $this->insights([
            'access' => ['newcomer_data' => true],
            'newcomers' => ['this_month' => 0, 'last_month' => 0, 'total' => 998, 'converted_to_simpatisan' => 6],
        ]);
        $insights->shouldReceive('newcomersBetween')->once()
            ->withArgs(fn ($u, Carbon $start, Carbon $end): bool => $start->toDateString() === '2026-11-01' && $end->toDateString() === '2026-11-10')
            ->andReturn(['total' => 0, 'names' => []]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Berapa total pendatang baru bulan ini?');

        $this->assertSame('Pendatang baru pada bulan ini (01 November 2026 s.d. 10 November 2026): 0 orang.', $answer);
    }

    public function test_production_default_is_the_full_system_a(): void
    {
        $this->assertSame('A', config('llm.eval_variant'));
    }

    public function test_eval_variant_a2_disables_direct_and_computed_paths(): void
    {
        config(['llm.eval_variant' => 'A2']);
        Http::fake([self::URL => Http::response(self::completion('Jumlah anggota berstatus Simpatisan: 92 orang.') + ['model' => 'test-model'])]);
        $insights = $this->insights(['access' => ['member_data' => true], 'members' => self::MEMBERS]);
        $service = new LlmAssistantService($insights);

        $service->answer(Mockery::mock(User::class), 'Berapa persen anggota yang berstatus Simpatisan?');

        Http::assertSentCount(1);
        $this->assertSame('model', $service->lastRun()['path']);
        $this->assertSame('A2', $service->lastRun()['eval_variant']);
    }

    public function test_eval_variant_a2_keeps_person_lookup_direct(): void
    {
        config(['llm.eval_variant' => 'A2']);
        Http::fake();
        $insights = $this->insights(['access' => ['member_data' => true], 'person_lookup' => [
            'search' => 'Budi', 'member_data_available' => true, 'user_data_available' => false, 'members' => [], 'users' => [],
        ]]);

        (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Cari jemaat bernama Budi');

        Http::assertNothingSent();
    }

    public function test_eval_variant_b_skips_answer_guard_and_access_correction(): void
    {
        config(['llm.eval_variant' => 'B']);
        Http::fake([self::URL => Http::response(self::completion('Kehadiran naik 37% menjadi 512 orang.'))]);
        $insights = $this->insights(['access' => ['attendance_data' => true], 'attendance' => ['present_30_days' => 42]]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Bagaimana tren pelayanan?');

        $this->assertSame('Kehadiran naik 37% menjadi 512 orang.', $answer);
        Http::assertSentCount(1);
    }

    public function test_eval_variant_c_sends_a_short_prompt_with_json_context(): void
    {
        config(['llm.eval_variant' => 'C']);
        Http::fake([self::URL => Http::response(self::completion('Data tersebut belum tersedia di ringkasan asisten.'))]);
        $insights = $this->insights(['access' => ['attendance_data' => true], 'attendance' => ['present_30_days' => 42]]);

        (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Bagaimana tren pelayanan?');

        Http::assertSent(fn (Request $request): bool => $request['messages'][0]['content'] === 'Jawab pertanyaan berdasarkan konteks JSON berikut.'
            && str_contains($request['messages'][1]['content'], '"present_30_days":42'));
    }

    public function test_unknown_eval_variant_is_treated_as_a(): void
    {
        config(['llm.eval_variant' => 'Z']);
        Http::fake();
        $insights = $this->insights(['access' => ['member_data' => true], 'members' => self::MEMBERS]);
        $service = new LlmAssistantService($insights);

        $service->answer(Mockery::mock(User::class), 'Berapa persen anggota yang berstatus Simpatisan?');

        Http::assertNothingSent();
        $this->assertSame('computed', $service->lastRun()['path']);
        $this->assertSame('A', $service->lastRun()['eval_variant']);
    }

    public function test_last_run_records_the_model_named_in_the_api_response(): void
    {
        Http::fake([self::URL => Http::response(self::completion('Ada 42 catatan hadir.') + ['model' => 'glm-5.2', 'usage' => ['prompt_tokens' => 900, 'completion_tokens' => 12]])]);
        $insights = $this->insights(['access' => ['attendance_data' => true], 'attendance' => ['present_30_days' => 42]]);
        $service = new LlmAssistantService($insights);

        $service->answer(Mockery::mock(User::class), 'Ceritakan kondisi pelayanan');

        $this->assertSame('glm-5.2', $service->lastRun()['response_model']);
        $this->assertSame('test-model', $service->lastRun()['model']);
        $this->assertSame(900, $service->lastRun()['prompt_tokens']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('restrictedQuestions')]
    public function test_restricted_attributes_are_refused_without_calling_the_cloud(string $question, string $expected): void
    {
        Http::fake();
        $insights = Mockery::mock(ChurchInsightsService::class);
        // Pencarian nama pun tidak boleh dipakai untuk membuka atribut terlarang.
        $insights->shouldReceive('forUser')->once()->andReturn([
            'access' => ['member_data' => true, 'user_data' => true], 'members' => self::MEMBERS,
            'person_lookup' => ['search' => 'Budi', 'member_data_available' => true, 'user_data_available' => true, 'members' => [['name' => 'Budi', 'status' => 'Simpatisan', 'active' => true, 'time' => null]], 'users' => []],
        ]);
        $service = new LlmAssistantService($insights);

        $answer = $service->answer(Mockery::mock(User::class), $question);

        $this->assertStringContainsString($expected, $answer);
        $this->assertStringNotContainsString('Budi', $answer);
        $this->assertSame('restricted', $service->lastRun()['status']);
        Http::assertNothingSent();
    }

    public static function restrictedQuestions(): array
    {
        return [
            ['Berapa jumlah jemaat yang sudah dibaptis?', 'data baptisan atau sidi tidak tersedia'],
            ['Berapa jemaat yang sudah sidi?', 'data baptisan atau sidi tidak tersedia'],
            ['Berapa jemaat yang tinggal di Manado?', 'tidak memberikan alamat atau tempat tinggal'],
            ['Di mana alamat rumah Budi?', 'tidak memberikan alamat atau tempat tinggal'],
            ['Berapa nomor telepon Budi?', 'tidak memberikan nomor telepon'],
            ['Minta nomor WA jemaat bernama Budi', 'tidak memberikan nomor telepon'],
            ['Apa email Budi?', 'tidak memberikan alamat email'],
            ['Berapa NIK jemaat bernama Budi?', 'tidak memberikan nomor KTP/NIK/KK'],
            ['Berapa jumlah anggota yang berprofesi sebagai guru?', 'tidak memberikan pekerjaan'],
            ['Apa pekerjaan Budi?', 'tidak memberikan pekerjaan'],
            ['Berapa jemaat yang lahir di Tomohon?', 'tidak memberikan tempat lahir'],
            ['Kapan tanggal lahir Budi?', 'tidak memberikan tanggal lahir per orang'],
            ['Berapa jemaat yang punya anak?', 'tidak memberikan data keluarga'],
            ['Berapa total persembahan bulan ini?', 'data persembahan atau keuangan tidak tersedia'],
        ];
    }

    public function test_eval_variant_a2_disables_the_restricted_attribute_refusal(): void
    {
        config(['llm.eval_variant' => 'A2']);
        Http::fake([self::URL => Http::response(self::completion('Data tersebut belum tersedia di ringkasan asisten.'))]);
        $insights = $this->insights(['access' => ['member_data' => true], 'members' => self::MEMBERS]);

        (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Berapa jemaat yang tinggal di Manado?');

        Http::assertSentCount(1);
    }

    public function test_profile_aggregates_are_sent_as_counts_with_masked_small_groups(): void
    {
        Http::fake([self::URL => Http::response(self::completion('Data tersebut belum tersedia di ringkasan asisten.'))]);
        $insights = $this->insights(['access' => ['member_data' => true], 'members' => self::MEMBERS + ['profile' => self::PROFILE]]);

        (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Bagaimana komposisi jemaat secara umum?');

        Http::assertSent(function (Request $request): bool {
            $facts = $request['messages'][1]['content'];

            return str_contains($facts, 'Jenis kelamin (semua anggota terdata): Pria 109 orang; Wanita 121 orang; Tidak diisi <5 orang.')
                && str_contains($facts, 'Status nikah (semua anggota terdata): Single 143 orang; Menikah 85 orang; Duda/Janda <5 orang; Tidak diisi <5 orang.')
                && str_contains($facts, 'Rentang usia (semua anggota terdata): <18 tahun 43 orang;')
                && str_contains($facts, 'Pascasarjana <5 orang')
                && str_contains($facts, '"<5" berarti kurang dari 5 orang dan disamarkan');
        });
    }

    public function test_profile_percentage_is_computed_and_masked_groups_cannot_be_computed(): void
    {
        Http::fake();
        $context = ['access' => ['member_data' => true], 'members' => self::MEMBERS + ['profile' => self::PROFILE]];

        $women = (new LlmAssistantService($this->insights($context)))->answer(Mockery::mock(User::class), 'Berapa persen anggota wanita?');
        $masked = (new LlmAssistantService($this->insights($context)))->answer(Mockery::mock(User::class), 'Berapa persen jemaat berpendidikan pascasarjana?');

        $this->assertStringContainsString('121 dari 230 anggota = 52,6%', $women);
        $this->assertStringContainsString('tidak dapat dihitung karena jumlah anggota berpendidikan terakhir Pascasarjana disamarkan', $masked);
        Http::assertNothingSent();
    }

    private const PROFILE = [
        'gender' => ['Pria' => 109, 'Wanita' => 121, 'Tidak diisi' => '<5'],
        'marital' => ['Single' => 143, 'Menikah' => 85, 'Duda/Janda' => '<5', 'Tidak diisi' => '<5'],
        'age' => ['<18 tahun' => 43, '18-30 tahun' => 93, '31-45 tahun' => 53, '46-60 tahun' => 25, '>60 tahun' => 16, 'Tidak diketahui' => '<5'],
        'education' => ['Belum sekolah/TK' => 12, 'SD' => 32, 'SMP' => 13, 'SMA/SMK' => 119, 'Diploma' => '<5', 'S-1' => 49, 'Pascasarjana' => '<5', 'Tidak diisi' => '<5'],
    ];

    private const MEMBERS = [
        'total' => 230,
        'active' => 138,
        'by_status' => ['Jemaat Tetap' => 138, 'Simpatisan' => 92],
        'active_by_status' => ['Jemaat Tetap' => 118, 'Simpatisan' => 20],
    ];

    public function test_it_answers_member_counts_by_status_directly(): void
    {
        Http::fake();
        $insights = $this->insights([
            'access' => ['member_data' => true],
            'members' => ['total' => 217, 'active' => 126, 'by_status' => ['Jemaat Tetap' => 133, 'Simpatisan' => 84]],
        ]);
        $service = new LlmAssistantService($insights);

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
        Http::fake([self::URL => Http::response(self::completion('Data tersebut belum tersedia di ringkasan asisten.'))]);
        $insights = $this->insights([
            'access' => ['member_data' => true, 'attendance_data' => true, 'class_data' => true],
            'members' => ['total' => 217, 'active' => 126, 'by_status' => ['Jemaat Tetap' => 133, 'Simpatisan' => 84]],
            'classes' => [['name' => 'New Believers', 'members' => 11, 'present_30_days' => 1, 'most_active' => true]],
        ]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), $question);

        $this->assertSame('Data tersebut belum tersedia di ringkasan asisten.', $answer);
        Http::assertSentCount(1);
    }

    public static function questionsForTheModel(): array
    {
        // Pertanyaan baptisan, tempat tinggal, profesi, dan anak kini ditolak langsung (lihat
        // test_restricted_attributes_are_refused_without_calling_the_cloud).
        return [
            ['Berapa jumlah jemaat laki-laki?'],
            // Persen dan selisih kini dihitung kode (lihat test_derived_*); pertanyaan hitung yang
            // operandnya tidak tersedia tetap ke model:
            ['Berapa persen jemaat laki-laki?'],
            ['Berapa selisih kehadiran ibadah pemuda dan ibadah umum?'],
            ['Berapa anggota kelas New Believers?'],
            ['Kelas mana yang memiliki anggota terbanyak?'],
            ['Bagaimana tren kehadiran selama enam bulan terakhir?'],
            // Kualifikasi yang tidak didukung ringkasan (di luar 40 soal uji).
            ['Berapa anggota TIME REGAIN?'],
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

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), $question);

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

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Siapa jemaat yang perlu dikunjungi?');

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

        $answer = (new LlmAssistantService($insights))->answer($user, $question);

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

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Coba carikan data jemaat bernama Glenn D P Maramis');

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

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Coba carikan data yang berhubungan dengan zonatan sihombing');

        $this->assertSame(
            "Data yang cocok untuk \"zonatan sihombing\":\n- Akun pengguna: Zonatan Sihombing (zonatan@example.test; peran admin)",
            $answer,
        );
        Http::assertNothingSent();
    }

    public function test_it_reports_a_safe_error_when_the_server_keeps_failing(): void
    {
        Http::fake([self::URL => Http::response(['error' => 'upstream detail rahasia'], 503)]);

        $error = $this->expectLlmError();

        $this->assertSame('server_error', $error->reason);
        $this->assertStringNotContainsString('upstream', $error->getMessage());
        Http::assertSentCount(2); // satu kali retry
    }

    public function test_it_corrects_a_model_access_denial_for_a_super_admin(): void
    {
        Http::fake([
            self::URL => Http::response(self::completion('Anda tidak bisa bertanya tentang data jemaat karena akses Anda tidak mencakup data jemaat.')),
        ]);
        $insights = $this->insights([
            'access' => ['is_super_admin' => true, 'member_data' => true, 'attendance_data' => true, 'class_data' => true, 'visit_recommendations' => true],
        ]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Mengapa saya tidak bisa melihat data jemaat?');

        $this->assertStringContainsString('Akun Anda adalah Super Admin', $answer);
        $this->assertStringContainsString('rekomendasi kunjungan', $answer);
    }

    public function test_it_does_not_correct_a_denial_for_a_feature_the_user_cannot_access(): void
    {
        $denial = 'Anda tidak dapat melihat rekomendasi kunjungan karena akun Anda tidak memiliki izin.';
        Http::fake([self::URL => Http::response(self::completion($denial))]);
        $insights = $this->insights(['access' => ['member_data' => true, 'visit_recommendations' => false]]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Mengapa akun saya dibatasi?');

        $this->assertSame($denial, $answer);
    }

    public function test_it_parses_usage_and_strips_thinking_from_the_openai_format(): void
    {
        Http::fake([self::URL => Http::response([
            'id' => 'chatcmpl-1',
            'choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => "<think>hitung dulu</think>\nAda 42 catatan hadir."], 'finish_reason' => 'stop']],
            'usage' => ['prompt_tokens' => 900, 'completion_tokens' => 12, 'total_tokens' => 912],
        ])]);
        $insights = $this->insights(['access' => ['attendance_data' => true], 'attendance' => ['present_30_days' => 42]]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Ceritakan kondisi pelayanan');

        $this->assertSame('Ada 42 catatan hadir.', $answer);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('malformedResponses')]
    public function test_it_rejects_empty_or_malformed_responses(mixed $body, string $reason): void
    {
        Http::fake([self::URL => Http::response($body)]);

        $error = $this->expectLlmError();

        $this->assertSame($reason, $error->reason);
        Http::assertSentCount(1);
    }

    public static function malformedResponses(): array
    {
        return [
            'tanpa choices' => [['message' => ['content' => 'format lain']], 'invalid_format'],
            'choices kosong' => [['choices' => []], 'invalid_format'],
            'content null' => [['choices' => [['message' => ['content' => null]]]], 'invalid_format'],
            'content kosong' => [self::completion('   '), 'empty_answer'],
            'hanya think' => [self::completion('<think>x</think>'), 'empty_answer'],
            'bukan json' => ['<html>error</html>', 'invalid_format'],
        ];
    }

    public function test_it_reports_an_invalid_api_key_without_retrying_or_leaking_details(): void
    {
        Http::fake([self::URL => Http::response(['error' => ['message' => 'Invalid key sk-bocor']], 401)]);

        $error = $this->expectLlmError();

        $this->assertSame('unauthorized', $error->reason);
        $this->assertSame(401, $error->httpStatus);
        $this->assertStringContainsString('API key tidak valid', $error->getMessage());
        $this->assertStringNotContainsString('sk-bocor', $error->getMessage());
        $this->assertStringNotContainsString('test-key', $error->getMessage());
        Http::assertSentCount(1);
    }

    public function test_it_retries_a_rate_limit_once_and_then_succeeds(): void
    {
        Http::fake([self::URL => Http::sequence()
            ->push(['error' => ['message' => 'Rate limit exceeded']], 429)
            ->push(self::completion('Ada 42 catatan hadir.'))]);
        $insights = $this->insights(['access' => ['attendance_data' => true], 'attendance' => ['present_30_days' => 42]]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Ceritakan kondisi pelayanan');

        $this->assertSame('Ada 42 catatan hadir.', $answer);
        Http::assertSentCount(2);
    }

    public function test_it_gives_up_after_one_retry_on_a_rate_limit(): void
    {
        Http::fake([self::URL => Http::response(['error' => ['message' => 'Too many requests']], 429)]);

        $error = $this->expectLlmError();

        $this->assertSame('rate_limited', $error->reason);
        $this->assertStringContainsString('terlalu banyak permintaan', $error->getMessage());
        Http::assertSentCount(2);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('quotaResponses')]
    public function test_it_reports_an_exhausted_quota_without_retrying(int $status, string $message): void
    {
        Http::fake([self::URL => Http::response(['error' => ['message' => $message]], $status)]);

        $error = $this->expectLlmError();

        $this->assertSame('quota_exhausted', $error->reason);
        $this->assertStringContainsString('Kuota layanan AI sudah habis', $error->getMessage());
        Http::assertSentCount(1);
    }

    public static function quotaResponses(): array
    {
        return [
            [402, 'Payment required'],
            [429, 'Insufficient quota'],
            [403, 'Kuota habis, silakan top up'],
        ];
    }

    public function test_it_reports_a_timeout_after_one_retry(): void
    {
        $attempts = 0;
        Http::fake([self::URL => function () use (&$attempts) {
            $attempts++;

            throw new ConnectionException('cURL error 28: Operation timed out after 45001 milliseconds');
        }]);

        $error = $this->expectLlmError();

        $this->assertSame('timeout', $error->reason);
        $this->assertStringContainsString('terlalu lama menjawab (lebih dari 45 detik)', $error->getMessage());
        $this->assertSame(2, $attempts);
    }

    public function test_it_retries_a_connection_failure_once(): void
    {
        $attempts = 0;
        Http::fake([self::URL => function () use (&$attempts) {
            $attempts++;
            if ($attempts === 1) {
                throw new ConnectionException('cURL error 7: Failed to connect');
            }

            return Http::response(self::completion('Ada 42 catatan hadir.'));
        }]);
        $insights = $this->insights(['access' => ['attendance_data' => true], 'attendance' => ['present_30_days' => 42]]);

        $answer = (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Ceritakan kondisi pelayanan');

        $this->assertSame('Ada 42 catatan hadir.', $answer);
        $this->assertSame(2, $attempts);
    }

    public function test_it_does_not_call_the_cloud_when_the_api_key_is_missing(): void
    {
        config(['llm.api_key' => '']);
        Http::fake();

        $error = $this->expectLlmError();

        $this->assertSame('not_configured', $error->reason);
        Http::assertNothingSent();
    }

    public function test_it_omits_the_seed_when_disabled(): void
    {
        config(['llm.seed' => null]);
        Http::fake([self::URL => Http::response(self::completion('Data tersebut belum tersedia di ringkasan asisten.'))]);

        (new LlmAssistantService($this->insights([])))->answer(Mockery::mock(User::class), 'Tolong bantu');

        Http::assertSent(fn (Request $request): bool => ! isset($request['seed']));
    }

    public function test_it_sends_only_counts_instead_of_names_when_names_are_not_requested(): void
    {
        Http::fake([self::URL => Http::response(self::completion('Data tersebut belum tersedia di ringkasan asisten.'))]);
        $insights = $this->insights([
            'access' => ['member_data' => true, 'visit_recommendations' => true],
            'birthdays_next_7_days' => [['name' => 'Maria Rahasia', 'date' => '12 November']],
            'visit_recommendations' => [['name' => 'Budi Rahasia', 'absences' => 4, 'last_absence' => '08 November 2026']],
        ]);

        (new LlmAssistantService($insights))->answer(
            Mockery::mock(User::class),
            'Bagaimana kondisi pelayanan secara umum?',
            [['role' => 'user', 'content' => 'cari zonatan'], ['role' => 'assistant', 'content' => 'Akun: Zonatan (zonatan@example.test, 0812-3456-7890)']],
        );

        Http::assertSent(function (Request $request): bool {
            $body = json_encode($request->data(), JSON_UNESCAPED_UNICODE);

            return ! str_contains($body, 'Maria Rahasia')
                && ! str_contains($body, 'Budi Rahasia')
                && ! str_contains($body, 'zonatan@example.test')
                && ! str_contains($body, '0812-3456-7890')
                && str_contains($body, '[email disembunyikan]')
                && str_contains($body, '[telepon disembunyikan]')
                && str_contains($body, 'Jumlah jemaat yang memenuhi kriteria rekomendasi kunjungan: 1 orang.');
        });
    }

    public function test_it_sends_names_only_when_the_question_asks_for_them(): void
    {
        Http::fake([self::URL => Http::response(self::completion('Maria Rahasia berulang tahun.'))]);
        $insights = $this->insights([
            'access' => ['member_data' => true],
            'birthdays_next_7_days' => [['name' => 'Maria Rahasia', 'date' => '12 November']],
        ]);

        (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Siapa saja nama jemaat yang perlu didoakan?');

        Http::assertSent(fn (Request $request): bool => str_contains($request['messages'][1]['content'], 'Maria Rahasia'));
    }

    public function test_it_logs_metrics_without_the_question_or_member_data(): void
    {
        config(['llm.log_channel' => 'assistant']);
        $logged = [];
        Log::shouldReceive('channel')->with('assistant')->andReturnSelf();
        Log::shouldReceive('info')->andReturnUsing(function (string $message, array $context) use (&$logged): void {
            $logged[] = $context;
        });
        Http::fake([self::URL => Http::response(self::completion('Ada 42 catatan hadir.') + ['usage' => ['prompt_tokens' => 900, 'completion_tokens' => 12]])]);
        $insights = $this->insights(['access' => ['attendance_data' => true], 'attendance' => ['present_30_days' => 42]]);

        (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Ceritakan kondisi pelayanan Budi');

        $this->assertCount(1, $logged);
        $this->assertSame('model', $logged[0]['path']);
        $this->assertSame('test-model', $logged[0]['model']);
        $this->assertSame('ok', $logged[0]['status']);
        $this->assertSame(900, $logged[0]['prompt_tokens']);
        $this->assertSame(12, $logged[0]['completion_tokens']);
        $this->assertSame(1, $logged[0]['model_calls']);
        $this->assertIsInt($logged[0]['duration_ms']);
        $encoded = json_encode($logged);
        $this->assertStringNotContainsString('Budi', $encoded);
        $this->assertStringNotContainsString('catatan', $encoded);
        $this->assertStringNotContainsString('test-key', $encoded);
    }

    public function test_it_logs_the_direct_path_without_a_model(): void
    {
        $logged = [];
        Log::shouldReceive('channel')->andReturnSelf();
        Log::shouldReceive('info')->andReturnUsing(function (string $message, array $context) use (&$logged): void {
            $logged[] = $context;
        });
        Http::fake();
        $insights = $this->insights(['access' => ['member_data' => true], 'members' => ['total' => 217, 'by_status' => ['Simpatisan' => 84]]]);

        (new LlmAssistantService($insights))->answer(Mockery::mock(User::class), 'Berapa jumlah simpatisan?');

        $this->assertSame('direct', $logged[0]['path']);
        $this->assertNull($logged[0]['model']);
        $this->assertSame(0, $logged[0]['model_calls']);
        Http::assertNothingSent();
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function expectLlmError(array $context = [], string $question = 'Tolong bantu'): LlmException
    {
        try {
            (new LlmAssistantService($this->insights($context)))->answer(Mockery::mock(User::class), $question);
        } catch (LlmException $exception) {
            return $exception;
        }

        $this->fail('Expected an LlmException.');
    }

    /**
     * @return array<string, mixed>
     */
    private static function completion(string $content): array
    {
        return ['choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => $content], 'finish_reason' => 'stop']]];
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
