<?php

/*
 * Konfigurasi model bahasa cloud untuk Asisten Gereja.
 *
 * Layanan memakai format OpenAI chat completions. API key HANYA dibaca dari
 * .env (LLM_API_KEY): jangan ditulis di kode, log, atau repositori.
 */
return [
    // Endpoint lengkap chat completions.
    'base_url' => env('LLM_BASE_URL', 'https://bankai.web.id/api/chat/completions'),

    'api_key' => env('LLM_API_KEY'),

    // Nama model TETAP (bukan "auto") agar hasil pengujian dapat diulang.
    'model' => env('LLM_MODEL', 'glm-5.2'),

    // Batas tunggu satu permintaan (detik).
    'timeout' => (int) env('LLM_TIMEOUT', 45),

    // Batas panjang jawaban model (token).
    'max_tokens' => (int) env('LLM_MAX_TOKENS', 600),

    // Seed untuk jawaban yang lebih konsisten. Kosongkan bila penyedia menolaknya.
    'seed' => env('LLM_SEED', 7) === null || env('LLM_SEED', 7) === '' ? null : (int) env('LLM_SEED', 7),

    // Jeda sebelum satu kali percobaan ulang untuk galat sementara (milidetik).
    'retry_delay_ms' => (int) env('LLM_RETRY_DELAY_MS', 1000),

    // Kanal log metrik (tanpa isi pertanyaan atau data jemaat).
    'log_channel' => env('LLM_LOG_CHANNEL', 'assistant'),

    // KHUSUS EVALUASI. Produksi selalu "A" (sistem lengkap). Diubah hanya oleh `php artisan eval:assistant`
    // saat runtime: A2 = tanpa jalur langsung, B = tanpa validator/AnswerGuard, C = prompt singkat + JSON.
    'eval_variant' => 'A',
];
