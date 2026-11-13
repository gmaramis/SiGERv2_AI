<?php

return [
    'ollama_url' => env('AI_OLLAMA_URL', 'http://127.0.0.1:11434'),
    'ollama_model' => env('AI_OLLAMA_MODEL', 'qwen2.5:3b'),
    'timeout' => (int) env('AI_OLLAMA_TIMEOUT', 45),

    // Ukuran jendela konteks model. Nilai bawaan Ollama (2048) bisa memotong
    // lembar fakta sehingga model mulai menebak; 8192 cukup untuk ringkasan ini.
    'context_window' => (int) env('AI_OLLAMA_CONTEXT', 8192),

    // Batas panjang jawaban model (token).
    'max_tokens' => (int) env('AI_OLLAMA_MAX_TOKENS', 600),
];
