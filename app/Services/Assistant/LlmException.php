<?php

namespace App\Services\Assistant;

use RuntimeException;

/**
 * Galat saat memanggil model bahasa cloud.
 *
 * Pesan (getMessage) aman ditampilkan ke pengguna: tidak memuat respons
 * mentah penyedia, isi pertanyaan, maupun API key. $reason dipakai untuk log.
 */
class LlmException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $reason,
        public readonly ?int $httpStatus = null,
    ) {
        parent::__construct($message);
    }
}
