<?php

namespace App\Support;

/**
 * Menyamakan penulisan nama pemerintah daerah agar bisa dibandingkan:
 * "Pemerintah Kota Makassar", "Kota Makassar", dan "Pemkot Makassar" menjadi "makassar".
 */
class NamaPemda
{
    public static function normal(?string $nama): string
    {
        $n = mb_strtolower((string) $nama);
        $n = preg_replace('/\b(pemerintah|pemkab|pemkot|pemprov|daerah|kabupaten|kab\.?|kota|provinsi|prov\.?)\b/u', ' ', $n);

        return trim(preg_replace('/\s+/u', ' ', preg_replace('/[^\p{L}\p{N}\s-]/u', ' ', (string) $n)));
    }

    /** Pemda asal inovasi: dari laporan BSKDN yang diimpor, atau pengaturan aplikasi bila belum ada. */
    public static function asal(?string $pemdaInovasi): string
    {
        return $pemdaInovasi ?: (string) config('screening_aturan.pemda_asal');
    }

    public static function sama(?string $a, ?string $b): bool
    {
        $na = self::normal($a);

        return $na !== '' && $na === self::normal($b);
    }
}
