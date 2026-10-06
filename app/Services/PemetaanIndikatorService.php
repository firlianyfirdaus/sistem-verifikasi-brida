<?php

namespace App\Services;

use Illuminate\Support\Str;

class PemetaanIndikatorService
{
    protected array $pemetaan;

    public function __construct()
    {
        $json = file_get_contents(config_path('pemetaan_indikator.json'));
        $this->pemetaan = json_decode($json, true);
    }

    /**
     * Map a string indikator name from PDF to the standard system Indikator nomor_urut.
     * Returns an array containing 'nomor_urut' and optionally 'varian' (for kemanfaatan).
     */
    public function petakan(string $namaIndikatorPdf): array
    {
        $namaIndikatorPdfNormal = $this->normalizeString($namaIndikatorPdf);

        // Cek jika termasuk yang diabaikan
        foreach ($this->pemetaan['tidak_dapat_dipetakan'] ?? [] as $abaikan) {
            if (Str::contains($namaIndikatorPdfNormal, $this->normalizeString($abaikan))) {
                return ['nomor_urut' => null, 'varian' => null, 'status' => 'tidak_dapat_dipetakan'];
            }
        }

        $bestMatch = null;
        $highestSimilarity = 0;

        // Cek pemetaan standar
        foreach ($this->pemetaan['indikator'] as $nomorUrut => $aliases) {
            foreach ($aliases as $alias) {
                $aliasNormal = $this->normalizeString($alias);
                
                if ($aliasNormal === $namaIndikatorPdfNormal) {
                    return ['nomor_urut' => $nomorUrut, 'varian' => null, 'status' => 'otomatis'];
                }

                // Fuzzy match
                similar_text($aliasNormal, $namaIndikatorPdfNormal, $percent);
                if ($percent > $highestSimilarity) {
                    $highestSimilarity = $percent;
                    $bestMatch = ['nomor_urut' => $nomorUrut, 'varian' => null];
                }
            }
        }

        $ambangOtomatis = config('impor_laporan.ambang_otomatis', 88);
        $ambangKonfirmasi = config('impor_laporan.ambang_konfirmasi', 70);

        if ($highestSimilarity >= $ambangOtomatis) {
            $bestMatch['status'] = 'otomatis';
        } elseif ($highestSimilarity >= $ambangKonfirmasi) {
            $bestMatch['status'] = 'perlu_konfirmasi';
        } else {
            $bestMatch = ['nomor_urut' => null, 'varian' => null, 'status' => 'tidak_dapat_dipetakan'];
        }

        // Cek kemanfaatan khusus (Indikator 16)
        if ($this->isKemanfaatan($namaIndikatorPdfNormal)) {
            $varian = $this->tentukanVarianKemanfaatan($namaIndikatorPdfNormal);
            return [
                'nomor_urut' => $this->pemetaan['kemanfaatan']['indikator'],
                'varian' => $varian,
                'status' => 'otomatis'
            ];
        }

        return $bestMatch;
    }

    protected function isKemanfaatan(string $teks): bool
    {
        $kemanfaatanConfig = $this->pemetaan['kemanfaatan'] ?? null;
        if (!$kemanfaatanConfig) return false;

        foreach ($kemanfaatanConfig['abaikan_kata_kunci'] as $abaikan) {
            if (Str::contains($teks, $this->normalizeString($abaikan))) {
                return false;
            }
        }

        foreach ($kemanfaatanConfig['varian'] as $v) {
            foreach ($v['kata_kunci'] as $kk) {
                if (Str::contains($teks, $this->normalizeString($kk))) {
                    return true;
                }
            }
        }
        
        return false;
    }

    protected function tentukanVarianKemanfaatan(string $teks): ?string
    {
        $kemanfaatanConfig = $this->pemetaan['kemanfaatan'] ?? null;
        if (!$kemanfaatanConfig) return null;

        foreach ($kemanfaatanConfig['varian'] as $v) {
            foreach ($v['kata_kunci'] as $kk) {
                if (Str::contains($teks, $this->normalizeString($kk))) {
                    return $v['varian'];
                }
            }
        }
        return null;
    }

    protected function normalizeString(string $string): string
    {
        $string = strtolower(trim($string));
        // Hapus tanda baca
        $string = preg_replace('/[^\w\s]/', '', $string);
        // Hapus extra spaces
        return preg_replace('/\s+/', ' ', $string);
    }
}
