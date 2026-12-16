<?php

namespace App\Services;

use App\Jobs\ProcessOcrJob;
use App\Models\ImporBaris;
use App\Models\KlaimIndikator;
use App\Models\LogAudit;
use App\Models\Parameter;

class KlaimService
{
    /**
     * Dapatkan/buat KlaimIndikator untuk baris impor yang dikonfirmasi.
     * Mengembalikan null bila indikator belum dipetakan.
     * Tidak pernah memilih Skor 1 diam-diam jika bintang_terdeteksi kosong/null.
     */
    /**
     * Parameter untuk indikator + level bintang. Kolom parameters.varian berisi DAFTAR semua varian
     * (JSON), jadi varian terpilih disimpan di klaim (varian_dipilih), bukan dicocokkan ke kolom itu.
     */
    public static function parameterUntuk(int $indikatorId, int $bintang, ?string $varian = null): ?int
    {
        $dasar = Parameter::where('id_indikator', $indikatorId)->where('level_bintang', $bintang);
        if ($varian) {
            $persis = (clone $dasar)->where('varian', $varian)->value('id');
            if ($persis) {
                return $persis;
            }
        }

        return $dasar->value('id');
    }

    public function dapatkanAtauBuatDariBaris(ImporBaris $baris): ?KlaimIndikator
    {
        $baris->loadMissing('impor');
        $indikatorId = $baris->id_indikator_terpetakan;
        if (! $indikatorId) {
            return null;
        }

        $parameterId = null;
        if ($baris->bintang_terdeteksi) {
            $parameterId = self::parameterUntuk($indikatorId, (int) $baris->bintang_terdeteksi, $baris->varian_terdeteksi);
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
            if ($parameterId && ! $klaim->id_parameter) {
                $klaim->id_parameter = $parameterId;
            }
            if ($baris->varian_terdeteksi && ! $klaim->varian_dipilih) {
                $klaim->varian_dipilih = $baris->varian_terdeteksi;
            }
            if (! $klaim->id_indikator) {
                $klaim->id_indikator = $indikatorId;
            }
            $klaim->save();
        } else {
            $klaim = KlaimIndikator::create([
                'id_inovasi' => $baris->impor->id_inovasi,
                'id_indikator' => $indikatorId,
                'id_parameter' => $parameterId,
                'varian_dipilih' => $baris->varian_terdeteksi,
                'status_klaim' => 'Menunggu Eviden',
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

        // Aturan sama dengan tombol "Kirim" inovator (bintang dipilih, status, jumlah eviden/slot).
        if (! $klaim->isSiapKirim()) {
            return false;
        }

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

        ProcessOcrJob::dispatch($klaim);

        return true;
    }
}
