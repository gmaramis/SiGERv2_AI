<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\ChurchInsightsService;
use App\Services\OllamaAssistantService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Throwable;

class ChurchAssistant extends Component
{
    private const MAX_MESSAGES = 20;

    public string $question = '';

    /** Jawaban terakhir (dipertahankan untuk kompatibilitas). */
    public string $answer = '';

    public string $assistantError = '';

    /** @var list<array{role: string, content: string, time: string}> */
    public array $messages = [];

    public function ask(OllamaAssistantService $assistant): void
    {
        $validated = $this->validate([
            'question' => ['required', 'string', 'max:1000'],
        ], [
            'question.required' => 'Tuliskan pertanyaan terlebih dahulu.',
            'question.max' => 'Pertanyaan maksimal 1.000 karakter.',
        ]);

        $question = trim($validated['question']);
        $history = collect($this->messages)
            ->map(fn (array $message): array => ['role' => $message['role'], 'content' => $message['content']])
            ->all();

        $this->assistantError = '';
        $this->answer = '';
        $this->pushMessage('user', $question);
        $this->question = '';

        try {
            $this->answer = $assistant->answer($this->authenticatedUser(), $question, $history);
            $this->pushMessage('assistant', $this->answer);
        } catch (ConnectionException $exception) {
            report($exception);
            $this->assistantError = 'Tidak dapat tersambung ke layanan AI (Ollama) di '.config('assistant.ollama_url').'. Pertanyaan umum tentang jumlah jemaat, kehadiran, pendatang baru, kegiatan, dan ulang tahun tetap dapat dijawab. Untuk pertanyaan lain, pastikan Ollama sedang berjalan.';
        } catch (\RuntimeException $exception) {
            report($exception);
            $this->assistantError = $exception->getMessage();
        } catch (Throwable $exception) {
            report($exception);
            $this->assistantError = 'Asisten mengalami masalah yang tidak terduga. Coba lagi atau hubungi administrator.';
        }
    }

    public function askSuggestion(string $question, OllamaAssistantService $assistant): void
    {
        $this->question = mb_substr($question, 0, 1000);
        $this->ask($assistant);
    }

    public function clearConversation(): void
    {
        $this->reset(['messages', 'answer', 'assistantError', 'question']);
        $this->resetValidation();
    }

    public function render(ChurchInsightsService $insights): View
    {
        return view('livewire.church-assistant', [
            'insights' => $insights->forUser($this->authenticatedUser()),
        ])->layout('components.admin-layout', ['title' => 'Asisten Gereja']);
    }

    private function pushMessage(string $role, string $content): void
    {
        $this->messages[] = ['role' => $role, 'content' => $content, 'time' => now()->format('H:i')];
        $this->messages = array_slice($this->messages, -self::MAX_MESSAGES);
    }

    private function authenticatedUser(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
