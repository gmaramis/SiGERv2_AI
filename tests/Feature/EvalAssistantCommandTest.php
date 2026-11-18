<?php

namespace Tests\Feature;

use App\Console\Commands\EvalAssistant;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Harness evaluasi diuji tanpa layanan cloud (Http::fake), di dalam transaksi yang di-rollback.
 */
class EvalAssistantCommandTest extends TestCase
{
    use DatabaseTransactions;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'llm.base_url' => 'https://llm.test/api/chat/completions',
            'llm.api_key' => 'test-key',
            'llm.model' => 'glm-5.2',
            'llm.log_channel' => 'null',
            'llm.retry_delay_ms' => 0,
        ]);
        $this->dir = 'storage/framework/testing/eval_'.uniqid();
        @mkdir(base_path($this->dir), 0777, true);
        file_put_contents(base_path($this->dir.'/soal.json'), json_encode([
            'T01' => 'Bagaimana kondisi pelayanan secara umum?',
            'T02' => 'Berapa jumlah simpatisan?',
        ]));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob(base_path($this->dir.'/*')) ?: []);
        @rmdir(base_path($this->dir));
        parent::tearDown();
    }

    private function fakeModel(string $model): void
    {
        $today = now()->locale('id')->translatedFormat('j F Y');
        Http::fake(['*' => Http::response([
            'model' => $model,
            'choices' => [['message' => ['content' => "Aplikasi SIGER KAIROS milik GSJA Kairos Manado. Hari ini {$today}. Menu: Data jemaat dan Kegiatan. Kontak: pengurus@contoh.org."]]],
            'usage' => ['prompt_tokens' => 1900, 'completion_tokens' => 50],
        ])]);
    }

    private function runHarness(array $options = []): int
    {
        $user = User::role('super_admin')->orderBy('id')->firstOrFail();

        return $this->artisan('eval:assistant', [
            '--variant' => 'A', '--questions' => $this->dir.'/soal.json', '--out' => $this->dir.'/A.csv', '--reps' => 2,
            '--pause' => 0, '--retry-wait' => 0, '--user' => $user->id, ...$options,
        ])->run();
    }

    /**
     * @return list<array<string, string>>
     */
    private function rows(string $file): array
    {
        $handle = fopen(base_path($this->dir.'/'.$file), 'r');
        $header = array_map(fn ($h) => ltrim($h, "\xEF\xBB\xBF"), fgetcsv($handle));
        $rows = [];
        while (($line = fgetcsv($handle)) !== false) {
            $rows[] = array_combine($header, $line);
        }
        fclose($handle);

        return $rows;
    }

    public function test_a_session_with_passing_canaries_writes_all_rows_and_masks_emails(): void
    {
        $this->fakeModel('glm-5.2');

        $this->assertSame(0, $this->runHarness());

        $rows = $this->rows('A.csv');
        // 6 kanari awal + (2 soal x 2 ulangan) + 1 kanari penutup blok + 6 kanari akhir = 17.
        $this->assertCount(17, $rows, implode(' ', array_map(fn ($r) => $r['id'].'#'.$r['ulangan'].':'.$r['path'].':'.$r['kanari_lulus'], $rows)));
        $this->assertSame(['1'], array_values(array_unique(array_column($rows, 'valid'))));
        $this->assertSame(13, count(array_filter(array_column($rows, 'kanari_lulus'), fn ($v) => $v === '1')));

        $model = collect($rows)->firstWhere('id', 'T01');
        $this->assertSame('model', $model['path']);
        $this->assertSame('glm-5.2', $model['response_model']);
        $this->assertSame('1900', $model['prompt_tokens']);
        $this->assertStringContainsString('email disamarkan', $model['jawaban']);
        $this->assertStringNotContainsString('@', $model['jawaban']);
        $this->assertSame('direct', collect($rows)->firstWhere('id', 'T02')['path']);

        $session = json_decode(file_get_contents(base_path($this->dir.'/A_sesi.json')), true);
        $this->assertSame('selesai', $session['status']);
        $this->assertSame([], $session['blok_dibuang']);
    }

    public function test_a_different_model_in_the_response_fails_the_canaries_and_stops_the_session(): void
    {
        $this->fakeModel('deepseek-v4-pro');

        $this->assertSame(1, $this->runHarness());

        $session = json_decode(file_get_contents(base_path($this->dir.'/A_sesi.json')), true);
        $this->assertStringStartsWith('DIHENTIKAN: Set kanari awal gagal dua kali', $session['status']);
        $rows = $this->rows('A.csv');
        $this->assertCount(12, $rows); // dua set kanari awal, semuanya tidak valid
        $this->assertSame(['0'], array_values(array_unique(array_column($rows, 'valid'))));
        $this->assertStringContainsString('model respons lain: deepseek-v4-pro', $rows[0]['catatan_validitas']);
    }

    public function test_a_failed_block_canary_discards_the_block_and_retries_it_once(): void
    {
        $today = now()->locale('id')->translatedFormat('j F Y');
        $good = Http::response(['model' => 'glm-5.2', 'choices' => [['message' => ['content' => "Aplikasi SIGER KAIROS milik GSJA Kairos Manado. Hari ini {$today}. Menu: Data jemaat dan Kegiatan."]]]]);
        $quote = Http::response(['model' => 'glm-5.2', 'choices' => [['message' => ['content' => 'Be the best version of yourself.']]]]);
        // 6 kanari awal, T01 x2 (model), kanari penutup = kutipan acak, ulang: T01 x2, kanari lulus, 6 kanari akhir.
        Http::fakeSequence('*')
            ->pushResponse($good)->pushResponse($good)->pushResponse($good)->pushResponse($good)->pushResponse($good)->pushResponse($good)
            ->pushResponse($good)->pushResponse($good)->pushResponse($quote)
            ->pushResponse($good)->pushResponse($good)->pushResponse($good)
            ->pushResponse($good)->pushResponse($good)->pushResponse($good)->pushResponse($good)->pushResponse($good)->pushResponse($good);

        $this->assertSame(0, $this->runHarness());

        $session = json_decode(file_get_contents(base_path($this->dir.'/A_sesi.json')), true);
        $this->assertSame('selesai', $session['status']);
        $this->assertCount(1, $session['blok_dibuang']);
        $this->assertCount(5, $this->rows('A_dibuang.csv')); // T01 x2 + T02 x2 + kanari gagal
        $this->assertCount(17, $this->rows('A.csv'));
    }

    public function test_email_masking(): void
    {
        $this->assertSame('Kontak: email disamarkan; email disamarkan', EvalAssistant::maskEmails('Kontak: a.b+c@contoh.co.id; x@y.org'));
    }
}
