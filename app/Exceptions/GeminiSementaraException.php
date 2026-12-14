<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Gemini sementara tidak bisa dipakai (kuota per menit/hari, HTTP 429/5xx, jaringan).
 * Job antrean menunda (release) sesuai $tungguDetik, bukan menandai dokumen gagal.
 */
class GeminiSementaraException extends RuntimeException
{
    public function __construct(string $pesan, public readonly int $tungguDetik = 60)
    {
        parent::__construct($pesan);
    }
}
