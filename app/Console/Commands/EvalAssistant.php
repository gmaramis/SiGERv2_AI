<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ChurchInsightsService;
use App\Services\OllamaAssistantService;
use ReflectionMethod;
use Illuminate\Console\Command;
use Throwable;

/**
 * Pengujian Asisten Gereja untuk artikel: menjalankan setiap pertanyaan
 * beberapa kali per versi dan mencatat jawaban serta waktu respons.
 *
 * Contoh: php artisan eval:assistant --variants=A,B,C --reps=3
 */
class EvalAssistant extends Command
{
    protected $signature = 'eval:assistant
        {--variants=A : Daftar versi. Selain A, versi A2/B/C/PRA butuh flag sementara assistant.eval_variant di OllamaAssistantService (sudah dihapus setelah pengujian 10 Nov 2026)}
        {--reps=3 : Jumlah ulangan per pertanyaan}
        {--questions=eval/questions.json : Berkas JSON {ID: pertanyaan}}
        {--only= : Batasi ke ID tertentu, dipisah koma}
        {--user= : ID pengguna (bawaan: super admin pertama)}
        {--out=eval/eval_log.csv : Berkas log CSV}
        {--fresh : Timpa log, bukan menambah}';

    protected $description = 'Jalankan pertanyaan uji ke Asisten Gereja dan catat jawaban serta waktu respons';

    public function handle(): int
    {
        $questions = json_decode((string) file_get_contents(base_path($this->option('questions'))), true, flags: JSON_THROW_ON_ERROR);
        if ($only = $this->option('only')) {
            $questions = array_intersect_key($questions, array_flip(array_map('trim', explode(',', $only))));
        }

        $user = $this->option('user')
            ? User::findOrFail((int) $this->option('user'))
            : User::role('super_admin')->orderBy('id')->firstOrFail();
        $reps = max(1, (int) $this->option('reps'));
        $variants = array_filter(array_map('trim', explode(',', strtoupper((string) $this->option('variants')))));

        $logPath = base_path($this->option('out'));
        $errorPath = preg_replace('/\.csv$/', '', $logPath).'_errors.csv';
        $isNew = $this->option('fresh') || ! file_exists($logPath);
        $log = fopen($logPath, $this->option('fresh') ? 'w' : 'a');
        $errors = fopen($errorPath, $this->option('fresh') ? 'w' : 'a');
        if ($isNew) {
            fwrite($log, "\xEF\xBB\xBF");
            fputcsv($log, ['versi', 'id', 'ulangan', 'jawaban', 'detik', 'sumber']);
            fputcsv($errors, ['versi', 'id', 'ulangan', 'galat', 'detik']);
        }

        $this->info('Pengguna: #'.$user->id.' '.$user->name.' | model: '.config('assistant.ollama_model').' | ulangan: '.$reps);

        foreach ($variants as $variant) {
            config(['assistant.eval_variant' => $variant]);
            $this->line("== Versi {$variant}");

            foreach ($questions as $id => $question) {
                for ($rep = 1; $rep <= $reps; $rep++) {
                    // Layanan dibuat ulang agar tidak ada keadaan yang terbawa antarulangan.
                    $service = app()->make(OllamaAssistantService::class);
                    $started = microtime(true);

                    try {
                        $answer = $service->answer($user, $question);
                        $seconds = round(microtime(true) - $started, 3);
                        fputcsv($log, [$variant, $id, $rep, $answer, $seconds, $this->source($user, $question, $variant)]);
                        $this->line(sprintf('%s %s #%d %6.2fs  %s', $variant, $id, $rep, $seconds, mb_substr(str_replace("\n", ' / ', $answer), 0, 80)));
                    } catch (Throwable $exception) {
                        $seconds = round(microtime(true) - $started, 3);
                        fputcsv($log, [$variant, $id, $rep, '', '', $this->source($user, $question, $variant)]);
                        fputcsv($errors, [$variant, $id, $rep, get_class($exception).': '.$exception->getMessage(), $seconds]);
                        $this->error(sprintf('%s %s #%d GAGAL: %s', $variant, $id, $rep, $exception->getMessage()));
                    }

                    fflush($log);
                    fflush($errors);
                }
            }
        }

        fclose($log);
        fclose($errors);
        config(['assistant.eval_variant' => 'A']);

        return self::SUCCESS;
    }

    /**
     * Jalur yang menjawab: "directAnswer" (jawaban langsung dari basis data, termasuk
     * pencarian nama) atau "llm" (model bahasa). Dihitung setelah pengukuran waktu.
     */
    private function source(User $user, string $question, string $variant): string
    {
        $context = app(ChurchInsightsService::class)->forUser($user, $question);
        if (isset($context['person_lookup'])) {
            return 'directAnswer';
        }
        if ($variant === 'A2') {
            return 'llm';
        }

        $service = app()->make(OllamaAssistantService::class);
        $direct = (new ReflectionMethod($service, 'directAnswer'))->invoke($service, $user, $question, $question, $context);

        return $direct === null ? 'llm' : 'directAnswer';
    }
}
