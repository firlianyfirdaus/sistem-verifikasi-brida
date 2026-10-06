<?php

namespace App\Services;

use App\Models\Indikator;
use Illuminate\Support\Str;

class DeteksiBintangService
{
    /**
     * @return array ['bintang' => ?int, 'status' => ?string, 'pesan' => ?string]
     */
    public function deteksi(string $informasi, string $nomorUrut, int $tahunUkur): array
    {
        $indikator = Indikator::where('nomor_urut', $nomorUrut)
            ->with(['parameters' => function ($q) use ($tahunUkur) {
                $q->where('tahun_berlaku', $tahunUkur);
            }])->first();

        if (!$indikator || $indikator->parameters->isEmpty()) {
            return ['bintang' => null, 'status' => 'perlu_konfirmasi', 'pesan' => "Parameter untuk indikator ini pada tahun $tahunUkur tidak ditemukan."];
        }

        $informasiNormal = $this->normalizeString($informasi);
        $angkaTerdeteksi = $this->extractAngka($informasi);

        $scores = [];
        $isAngkaBased = false;

        foreach ($indikator->parameters as $param) {
            if (!empty($param->aturan_keras)) {
                $isAngkaBased = true;
                if ($angkaTerdeteksi !== null) {
                    $aturan = $this->parseAturanKeras($param->aturan_keras);
                    $min = $aturan['min'] ?? -PHP_INT_MAX;
                    $max = $aturan['max'] ?? PHP_INT_MAX;
                    if ($angkaTerdeteksi >= $min && $angkaTerdeteksi <= $max) {
                        // Cek apakah teksnya cocok
                        $kriteriaNormal = $this->normalizeString($param->kriteria_teks);
                        $infoNormal = $this->normalizeString($informasi);
                        $pesan = null;
                        if (!Str::contains($kriteriaNormal, $infoNormal) && !Str::contains($infoNormal, $kriteriaNormal)) {
                            similar_text($kriteriaNormal, $infoNormal, $percent);
                            if ($percent < config('impor_laporan.ambang_konfirmasi', 70)) {
                                $pesan = "kriteria laporan berbeda dari $tahunUkur";
                            }
                        }
                        return ['bintang' => $param->level_bintang, 'status' => 'otomatis', 'pesan' => $pesan];
                    }
                }
            }
        }

        if ($isAngkaBased) {
             return ['bintang' => null, 'status' => 'perlu_konfirmasi', 'pesan' => "Teks laporan tidak cocok dengan kriteria angka 2026"];
        }

        foreach ($indikator->parameters as $param) {
            $kriteriaNormal = $this->normalizeString($param->kriteria_teks);
            
            $score = 0;
            if (Str::contains($kriteriaNormal, $informasiNormal) || Str::contains($informasiNormal, $kriteriaNormal)) {
                $score = 100;
            } else {
                similar_text($kriteriaNormal, $informasiNormal, $percent);
                $score = $percent;
            }
            
            $scores[$param->level_bintang] = $score;
        }

        arsort($scores);
        $topLevel = array_key_first($scores);
        $topScore = $scores[$topLevel] / 100.0;
        next($scores);
        $secondScore = (current($scores) !== false) ? (current($scores) / 100.0) : 0;

        $minSkor = config('impor_laporan.bintang_skor_min', 0.45);
        $selisihMin = config('impor_laporan.bintang_selisih_min', 0.12);

        if ($topScore < $minSkor) {
            return ['bintang' => null, 'status' => 'perlu_konfirmasi', 'pesan' => "kriteria laporan berbeda dari $tahunUkur"];
        }

        if (($topScore - $secondScore) < $selisihMin) {
            return ['bintang' => null, 'status' => 'perlu_konfirmasi', 'pesan' => "Terdapat beberapa kandidat yang mirip. Silakan periksa kembali."];
        }

        return ['bintang' => $topLevel, 'status' => 'otomatis', 'pesan' => null];
    }

    protected function normalizeString(string $string): string
    {
        $string = strtolower(trim($string));
        $string = preg_replace('/[^\w\s]/', '', $string);
        return preg_replace('/\s+/', ' ', $string);
    }

    protected function extractAngka(string $string): ?float
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)/', $string, $matches)) {
            $num = str_replace(',', '.', $matches[1]);
            return (float) $num;
        }
        return null;
    }

    protected function parseAturanKeras($aturan): array
    {
        if (is_array($aturan)) {
            return $aturan; // jika sudah array/json
        }
        
        $aturan = (string) $aturan;
        $result = [];
        $parts = explode(',', $aturan);
        foreach ($parts as $part) {
            $part = trim($part);
            if (preg_match('/^>=\s*(\d+(?:\.\d+)?)/', $part, $m)) {
                $result['min'] = (float) $m[1];
            } elseif (preg_match('/^<=\s*(\d+(?:\.\d+)?)/', $part, $m)) {
                $result['max'] = (float) $m[1];
            } elseif (preg_match('/^>\s*(\d+(?:\.\d+)?)/', $part, $m)) {
                $result['min'] = (float) $m[1] + 0.0001; // epsilon
            } elseif (preg_match('/^<\s*(\d+(?:\.\d+)?)/', $part, $m)) {
                $result['max'] = (float) $m[1] - 0.0001;
            }
        }
        return $result;
    }
}
