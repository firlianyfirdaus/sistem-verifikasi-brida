<?php

namespace App\Services;

use App\Models\KlaimIndikator;
use App\Models\DokumenEviden;
use App\Models\LogAudit;

class KlaimService
{
    /**
     * Dapatkan/buat KlaimIndikator untuk baris impor yang dikonfirmasi.
     * Mengembalikan null bila indikator belum dipetakan atau tidak ada parameter.
     */
    public function dapatkanAtauBuatDariBaris(\App\Models\ImporBaris $baris): ?KlaimIndikator
    {
        $baris->loadMissing('impor');
        $indikatorId = $baris->id_indikator_terpetakan;
        if (! $indikatorId) {
            return null;
        }

        $q = \App\Models\Parameter::where('id_indikator', $indikatorId);
        if ($baris->bintang_terdeteksi) {
            $q->where('level_bintang', $baris->bintang_terdeteksi);
        }
        if ($baris->varian_terdeteksi) {
            $q->where('varian', $baris->varian_terdeteksi);
        }
        $parameterId = $q->value('id')
            ?? \App\Models\Parameter::where('id_indikator', $indikatorId)->value('id');

        if (! $parameterId) {
            return null;
        }

        $klaim = KlaimIndikator::firstOrCreate(
            ['id_inovasi' => $baris->impor->id_inovasi, 'id_parameter' => $parameterId],
            ['status_klaim' => 'Menunggu Eviden']
        );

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
            $minimum = $klaim->parameter->jumlah_eviden_minimum;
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
