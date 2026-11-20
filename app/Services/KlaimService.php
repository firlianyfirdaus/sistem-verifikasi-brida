<?php

namespace App\Services;

use App\Models\KlaimIndikator;
use App\Models\DokumenEviden;
use App\Models\LogAudit;

class KlaimService
{
    /**
     * Dapatkan/buat KlaimIndikator untuk baris impor yang dikonfirmasi.
     * Mengembalikan null bila indikator belum dipetakan.
     * Tidak pernah memilih Skor 1 diam-diam jika bintang_terdeteksi kosong/null.
     */
    public function dapatkanAtauBuatDariBaris(\App\Models\ImporBaris $baris): ?KlaimIndikator
    {
        $baris->loadMissing('impor');
        $indikatorId = $baris->id_indikator_terpetakan;
        if (! $indikatorId) {
            return null;
        }

        $parameterId = null;
        if ($baris->bintang_terdeteksi) {
            $q = \App\Models\Parameter::where('id_indikator', $indikatorId)
                ->where('level_bintang', $baris->bintang_terdeteksi);
            if ($baris->varian_terdeteksi) {
                $q->where('varian', $baris->varian_terdeteksi);
            }
            $parameterId = $q->value('id');
        }

        // Cari klaim indikator pada inovasi ini (berdasarkan id_indikator langsung atau relasi parameter)
        $klaim = KlaimIndikator::where('id_inovasi', $baris->impor->id_inovasi)
            ->where(function ($query) use ($indikatorId) {
                $query->where('id_indikator', $indikatorId)
                    ->orWhereHas('parameter', function ($qp) use ($indikatorId) {
                        $qp->where('id_indikator', $indikatorId);
                    });
            })->first();

        if ($klaim) {
            if ($parameterId && !$klaim->id_parameter) {
                $klaim->id_parameter = $parameterId;
            }
            if ($baris->varian_terdeteksi && !$klaim->varian_dipilih) {
                $klaim->varian_dipilih = $baris->varian_terdeteksi;
            }
            if (!$klaim->id_indikator) {
                $klaim->id_indikator = $indikatorId;
            }
            $klaim->save();
        } else {
            $klaim = KlaimIndikator::create([
                'id_inovasi'     => $baris->impor->id_inovasi,
                'id_indikator'   => $indikatorId,
                'id_parameter'   => $parameterId,
                'varian_dipilih' => $baris->varian_terdeteksi,
                'status_klaim'   => 'Menunggu Eviden',
            ]);
        }

        if ($baris->id_klaim !== $klaim->id) {
            $baris->update(['id_klaim' => $klaim->id]);
        }

        return $klaim;
    }

    /**
     * Check if the klaim meets the minimum requirements and submit it for verification.
     * Returns true if submitted, false otherwise.
     */
    public function cobaKirim(KlaimIndikator $klaim, ?int $userId = null): bool
    {
        $klaim->loadMissing('parameter');
        
        $totalBerkas = DokumenEviden::where('id_klaim', $klaim->id)
            ->whereIn('status_proses', ['Selesai', 'Menunggu Diproses', 'Diproses', 'Perlu Ditinjau Manual']) // Hanya hitung yang valid/belum gagal
            ->count();

        if ($klaim->status_klaim === 'Menunggu Eviden' || $klaim->status_klaim === 'Perlu Revisi') {
            if (!$klaim->isBintangDipilih() || !$klaim->parameter) {
                return false;
            }
            $minimum = $klaim->parameter->jumlah_eviden_minimum ?? 1;
            // minimum = 0 berarti tidak ada syarat minimum; langsung kirim selama ada ≥ 1 berkas
            $lolos = ($minimum === 0) ? ($totalBerkas >= 1) : ($totalBerkas >= $minimum);
            if ($lolos) {
                $statusLama = $klaim->status_klaim;
                $klaim->status_klaim = 'Dalam Verifikasi';
                $klaim->save();
                
                LogAudit::catat(
                    'KlaimIndikator', 
                    $klaim->id, 
                    'kirim_klaim', 
                    $userId,
                    $statusLama,
                    'Dalam Verifikasi',
                    ['keterangan' => 'Klaim memenuhi jumlah minimum eviden dan diteruskan ke verifikator.']
                );
                
                \App\Jobs\ProcessOcrJob::dispatch($klaim);
                
                return true;
            }
        }

        return false;
    }
}
