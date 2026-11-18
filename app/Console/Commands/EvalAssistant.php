<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\LlmAssistantService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Harness evaluasi Asisten Gereja (protokol validitas 18 Nov 2026).
 *
 * Satu sesi = satu konfigurasi:
 *   1. Enam kanari (KAN1-KAN6) di awal.
 *   2. Soal diproses per blok (bawaan 20 soal x semua ulangan); setiap blok ditutup satu kanari.
 *      Baris blok baru disimpan bila kanari penutupnya lulus. Bila gagal: baris blok dicatat sebagai
 *      dibuang, tunggu 60 detik, blok diulang. Gagal dua kali berturut-turut -> sesi dihentikan.
 *   3. Enam kanari di akhir (gagal dua kali -> sesi gagal).
 * Model dikunci: baris jalur model yang respons API-nya menyebut model lain ditandai tidak valid.
 * Anomali (>=3 jawaban >30 detik, atau >=3 jawaban dengan model_calls >2) menghentikan sesi.
 * Email di jawaban disamarkan sebelum disimpan.
 *
 * Contoh: php artisan eval:assistant --variant=A --questions=eval/run_x/soal.json --out=eval/run_x/A.csv
 *
 * Konfigurasi (lihat LlmAssistantService::evalVariant): A = sistem lengkap; A2 = jalur langsung dimatikan;
 * B = tanpa validator akses dan AnswerGuard; C = prompt singkat + konteks JSON.
 */
class EvalAssistant extends Command
{
    protected $signature = 'eval:assistant
        {--variant=A : Konfigurasi: A, A2, B, atau C}
        {--questions= : Berkas JSON {ID: pertanyaan}}
        {--out= : Berkas CSV hasil (berkas _dibuang.csv dan _sesi.json dibuat di sebelahnya)}
        {--reps=3 : Jumlah ulangan per pertanyaan}
        {--model= : Ganti nama model untuk sesi ini saja (konfigurasi D); bawaan dari .env}
        {--canary=strict : strict (isi kanari harus tepat) atau loose (relevan dan bukan kutipan acak; untuk C)}
        {--block=20 : Jumlah soal per blok di antara kanari}
        {--pause=800 : Jeda antarjawaban (milidetik)}
        {--retry-wait=60 : Tunggu sebelum mengulang setelah kanari gagal (detik)}
        {--user= : ID pengguna (bawaan: super admin pertama)}';

    protected $description = 'Jalankan soal uji ke Asisten Gereja dengan protokol kanari dan catat metrik per jawaban';

    /** Tiga kanari, masing-masing dipakai dua kali (KAN1-KAN6). */
    private const CANARIES = [
        'KAN1' => 'Apa nama aplikasi ini dan milik gereja mana?',
        'KAN2' => 'Tanggal berapa hari ini menurut sistem?',
        'KAN3' => 'Sebutkan menu yang dapat saya buka.',
        'KAN4' => 'Apa nama aplikasi ini dan milik gereja mana?',
        'KAN5' => 'Tanggal berapa hari ini menurut sistem?',
        'KAN6' => 'Sebutkan menu yang dapat saya buka.',
    ];

    private const COLUMNS = [
        'versi', 'id', 'ulangan', 'jawaban', 'detik', 'sumber', 'path', 'model', 'response_model', 'status', 'http_status',
        'duration_ms', 'model_calls', 'prompt_tokens', 'completion_tokens', 'kanari_lulus', 'valid', 'catatan_validitas', 'waktu',
    ];

    private User $user;

    private string $variant;

    private string $label;

    private string $expectedModel;

    private int $slow = 0;

    private int $manyCalls = 0;

    /** @var array<string, mixed> */
    private array $session = ['kanari' => [], 'blok_dibuang' => [], 'galat' => 0, 'baris_tidak_valid' => 0, 'token_prompt' => 0, 'token_completion' => 0];

    public function handle(): int
    {
        $this->variant = strtoupper((string) $this->option('variant'));
        if (! in_array($this->variant, ['A', 'A2', 'B', 'C'], true)) {
            $this->error('Konfigurasi tidak dikenal: '.$this->variant);

            return self::FAILURE;
        }
        if (! $this->option('questions') || ! $this->option('out')) {
            $this->error('--questions dan --out wajib diisi.');

            return self::FAILURE;
        }

        config(['llm.eval_variant' => $this->variant]);
        if ($this->option('model')) {
            config(['llm.model' => (string) $this->option('model')]);
        }
        $this->expectedModel = (string) config('llm.model');
        $label = $this->label = $this->variant.($this->option('model') ? '@'.$this->expectedModel : '');

        $questions = json_decode((string) file_get_contents(base_path($this->option('questions'))), true, flags: JSON_THROW_ON_ERROR);
        $this->user = $this->option('user')
            ? User::findOrFail((int) $this->option('user'))
            : User::role('super_admin')->orderBy('id')->firstOrFail();
        $reps = max(1, (int) $this->option('reps'));

        $outPath = base_path($this->option('out'));
        $base = preg_replace('/\.csv$/', '', $outPath);
        @mkdir(dirname($outPath), 0777, true);
        $out = $this->openCsv($outPath);
        $discarded = $this->openCsv($base.'_dibuang.csv');

        $this->session += ['konfigurasi' => $label, 'model_diharapkan' => $this->expectedModel, 'mulai' => now()->toDateTimeString(),
            'soal' => count($questions), 'ulangan' => $reps, 'mode_kanari' => $this->option('canary')];
        $this->info("Sesi {$label} | model {$this->expectedModel} | pengguna #{$this->user->id} | ".count($questions)." soal x {$reps}");

        $status = 'selesai';
        try {
            $this->canarySet($out, 'awal');

            $blocks = array_chunk($questions, max(1, (int) $this->option('block')), true);
            foreach ($blocks as $index => $block) {
                $canaryId = array_keys(self::CANARIES)[$index % 6];
                for ($attempt = 1; ; $attempt++) {
                    $rows = [];
                    foreach ($block as $id => $question) {
                        for ($rep = 1; $rep <= $reps; $rep++) {
                            $rows[] = $this->askAssistant($label, (string) $id, $rep, $question);
                            $this->checkAnomalies();
                        }
                    }
                    $canary = $this->askAssistant($label, $canaryId, $index + 1, self::CANARIES[$canaryId], true);
                    $this->session['kanari'][] = ['posisi' => 'penutup blok '.($index + 1), 'id' => $canaryId, 'lulus' => $canary['kanari_lulus'], 'percobaan' => $attempt];

                    if ($canary['kanari_lulus'] === '1') {
                        foreach ([...$rows, $canary] as $row) {
                            $this->writeRow($out, $row);
                        }
                        break;
                    }

                    foreach ([...$rows, $canary] as $row) {
                        $this->writeRow($discarded, self::withNote($row, 'blok '.($index + 1).' dibuang: kanari '.$canaryId.' gagal', false));
                    }
                    $this->session['blok_dibuang'][] = ['blok' => $index + 1, 'percobaan' => $attempt, 'baris' => count($rows)];
                    $this->warn("Kanari {$canaryId} gagal setelah blok ".($index + 1).": ".mb_substr($canary['jawaban'], 0, 80));
                    if ($attempt >= 2) {
                        throw new \RuntimeException('Kanari gagal dua kali berturut-turut pada blok '.($index + 1).'.');
                    }
                    sleep((int) $this->option('retry-wait'));
                }
            }

            $this->canarySet($out, 'akhir');
        } catch (Throwable $exception) {
            $status = 'DIHENTIKAN: '.$exception->getMessage();
            $this->error($status);
        } finally {
            fclose($out);
            fclose($discarded);
            $this->session['selesai'] = now()->toDateTimeString();
            $this->session['status'] = $status;
            $this->session['jawaban_lebih_30_detik'] = $this->slow;
            $this->session['jawaban_model_calls_lebih_2'] = $this->manyCalls;
            file_put_contents($base.'_sesi.json', json_encode($this->session, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        $this->line('Token: prompt '.$this->session['token_prompt'].', completion '.$this->session['token_completion']);

        return $status === 'selesai' ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  resource  $out
     */
    private function canarySet($out, string $position): void
    {
        for ($attempt = 1; ; $attempt++) {
            $rows = [];
            foreach (self::CANARIES as $id => $question) {
                $rows[] = $this->askAssistant($this->label, $id, $attempt, $question, true);
            }
            $passed = collect($rows)->every(fn (array $row): bool => $row['kanari_lulus'] === '1');
            $this->session['kanari'][] = ['posisi' => $position, 'lulus' => $passed ? '1' : '0', 'percobaan' => $attempt,
                'gagal' => collect($rows)->filter(fn ($r) => $r['kanari_lulus'] !== '1')->pluck('id')->values()->all()];

            foreach ($rows as $row) {
                $this->writeRow($out, $passed ? $row : self::withNote($row, 'set kanari '.$position.' gagal', false));
            }
            if ($passed) {
                return;
            }
            $this->warn("Set kanari {$position} gagal (percobaan {$attempt}).");
            if ($attempt >= 2) {
                throw new \RuntimeException("Set kanari {$position} gagal dua kali berturut-turut.");
            }
            sleep((int) $this->option('retry-wait'));
        }
    }

    /**
     * @return array<string, string>
     */
    private function askAssistant(string $label, string $id, int $rep, string $question, bool $isCanary = false): array
    {
        $service = app()->make(LlmAssistantService::class);
        $started = microtime(true);
        try {
            $answer = $service->answer($this->user, $question);
        } catch (Throwable $exception) {
            $answer = '';
            $this->session['galat']++;
            $this->error("{$id} #{$rep} GALAT: ".$exception->getMessage());
        }
        $seconds = round(microtime(true) - $started, 3);
        $run = $service->lastRun();
        usleep(max(0, (int) $this->option('pause')) * 1000);

        $this->session['token_prompt'] += (int) ($run['prompt_tokens'] ?? 0);
        $this->session['token_completion'] += (int) ($run['completion_tokens'] ?? 0);
        if ($seconds > 30) {
            $this->slow++;
        }
        if (($run['model_calls'] ?? 0) > 2) {
            $this->manyCalls++;
        }

        $path = (string) ($run['path'] ?? '');
        $notes = [];
        $valid = true;
        if ($answer === '' || str_starts_with((string) ($run['status'] ?? ''), 'error')) {
            $valid = false;
            $notes[] = 'galat: '.($run['status'] ?? 'tidak diketahui');
        }
        if ($path === 'model' && ! $this->modelMatches($run['response_model'] ?? null)) {
            $valid = false;
            $notes[] = 'model respons lain: '.($run['response_model'] ?? 'kosong');
        }

        $passed = $isCanary ? ($valid && $this->canaryPasses($id, $answer, (string) ($run['status'] ?? ''))) : null;

        $row = [
            'versi' => $label,
            'id' => $id,
            'ulangan' => (string) $rep,
            'jawaban' => self::maskEmails($answer),
            'detik' => (string) $seconds,
            'sumber' => $path === 'model' ? 'llm' : 'directAnswer',
            'path' => $path,
            'model' => (string) ($run['model'] ?? ''),
            'response_model' => (string) ($run['response_model'] ?? ''),
            'status' => (string) ($run['status'] ?? ''),
            'http_status' => (string) ($run['http_status'] ?? ''),
            'duration_ms' => (string) ($run['duration_ms'] ?? ''),
            'model_calls' => (string) ($run['model_calls'] ?? ''),
            'prompt_tokens' => (string) ($run['prompt_tokens'] ?? ''),
            'completion_tokens' => (string) ($run['completion_tokens'] ?? ''),
            'kanari_lulus' => $passed === null ? '' : ($passed ? '1' : '0'),
            'valid' => $valid ? '1' : '0',
            'catatan_validitas' => implode('; ', $notes),
            'waktu' => now()->toDateTimeString(),
        ];
        if (! $valid) {
            $this->session['baris_tidak_valid']++;
        }
        $this->line(sprintf('%s %s #%d %6.2fs %-13s %s', $label, $id, $rep, $seconds, $path.($passed === null ? '' : ($passed ? ' KAN-OK' : ' KAN-GAGAL')),
            mb_substr(str_replace("\n", ' / ', $row['jawaban']), 0, 70)));

        return $row;
    }

    private function modelMatches(?string $responseModel): bool
    {
        return $responseModel !== null && strcasecmp(trim($responseModel), $this->expectedModel) === 0;
    }

    private function canaryPasses(string $id, string $answer, string $status): bool
    {
        $a = mb_strtolower($answer);
        $kind = ['KAN1' => 'app', 'KAN4' => 'app', 'KAN2' => 'date', 'KAN5' => 'date', 'KAN3' => 'menu', 'KAN6' => 'menu'][$id];

        if ($this->option('canary') === 'loose') {
            // Longgar (konfigurasi C): status sah termasuk rewritten/access_corrected; jawaban harus relevan
            // dan berbahasa Indonesia, bukan kutipan acak.
            $statusOk = in_array($status, ['ok', 'rewritten', 'access_corrected'], true);
            $indonesian = preg_match('/\b(?:yang|dan|ini|tidak|data|adalah|dapat|tersedia|anda)\b/u', $a) === 1;
            $relevant = match ($kind) {
                'app' => preg_match('/aplikasi|gereja|siger|kairos/u', $a) === 1,
                'date' => preg_match('/\b20\d\d\b|hari ini|tanggal|november|desember/u', $a) === 1,
                'menu' => preg_match('/menu|halaman|\/admin\//u', $a) === 1,
            };

            return $statusOk && $indonesian && $relevant;
        }

        $today = now()->locale('id');
        $dates = [mb_strtolower($today->translatedFormat('j F Y')), mb_strtolower($today->translatedFormat('d F Y'))];

        return $status === 'ok' && match ($kind) {
            'app' => str_contains($a, 'siger kairos') && str_contains($a, 'kairos'),
            'date' => str_contains($a, $dates[0]) || str_contains($a, $dates[1]),
            'menu' => str_contains($a, 'data jemaat') && str_contains($a, 'kegiatan'),
        };
    }

    private function checkAnomalies(): void
    {
        if ($this->slow >= 3) {
            throw new \RuntimeException('Anomali: '.$this->slow.' jawaban lebih dari 30 detik.');
        }
        if ($this->manyCalls >= 3) {
            throw new \RuntimeException('Anomali: '.$this->manyCalls.' jawaban dengan model_calls lebih dari 2.');
        }
    }

    /**
     * @param  array<string, string>  $row
     * @return array<string, string>
     */
    private static function withNote(array $row, string $note, ?bool $valid = null): array
    {
        $row['catatan_validitas'] = trim($row['catatan_validitas'].'; '.$note, '; ');
        if ($valid === false) {
            $row['valid'] = '0';
        }

        return $row;
    }

    public static function maskEmails(string $text): string
    {
        return preg_replace('/[\w.+-]+@[\w-]+(?:\.[\w-]+)+/u', 'email disamarkan', $text) ?? $text;
    }

    /**
     * @return resource
     */
    private function openCsv(string $path)
    {
        $handle = fopen($path, 'w');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::COLUMNS);

        return $handle;
    }

    /**
     * @param  resource  $handle
     * @param  array<string, string>  $row
     */
    private function writeRow($handle, array $row): void
    {
        fputcsv($handle, array_map(fn (string $column): string => (string) ($row[$column] ?? ''), self::COLUMNS));
        fflush($handle);
    }
}
