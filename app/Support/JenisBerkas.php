<?php

namespace App\Support;

/**
 * Deteksi jenis berkas dari ISI (magic bytes), bukan dari ekstensi atau header HTTP.
 */
class JenisBerkas
{
    /** @return array{ext: string, mime: string}|null  null bila bukan PDF/JPG/PNG sah */
    public static function deteksi(string $isi): ?array
    {
        if (str_starts_with($isi, '%PDF-')) {
            return ['ext' => 'pdf', 'mime' => 'application/pdf'];
        }
        if (str_starts_with($isi, "\xFF\xD8\xFF")) {
            return ['ext' => 'jpg', 'mime' => 'image/jpeg'];
        }
        if (str_starts_with($isi, "\x89PNG\r\n\x1A\n")) {
            return ['ext' => 'png', 'mime' => 'image/png'];
        }
        if (strlen($isi) >= 12 && substr($isi, 4, 4) === 'ftyp') {
            $brand = substr($isi, 8, 4);
            if (in_array($brand, ['isom', 'iso2', 'mp41', 'mp42', 'qt  '], true)) {
                return $brand === 'qt  ' ? ['ext' => 'mov', 'mime' => 'video/quicktime'] : ['ext' => 'mp4', 'mime' => 'video/mp4'];
            }
        }
        if (strlen($isi) >= 8 && substr($isi, 4, 4) === 'moov') {
            return ['ext' => 'mov', 'mime' => 'video/quicktime'];
        }

        return null;
    }
}
