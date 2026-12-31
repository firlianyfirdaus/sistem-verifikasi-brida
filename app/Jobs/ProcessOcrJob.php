<?php

namespace App\Jobs;

use App\Exceptions\GeminiSementaraException;
use App\Models\KlaimIndikator;
use App\Services\GeminiService;
use App\Services\PenilaianBintangService;
use App\Services\ScreeningDokumenService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Screening otomatis satu klaim: ekstrak dokumen yang belum berhasil (atau masih memakai
 * versi prompt lama), lalu hitung bintang sistem. Dikirim saat klaim diteruskan ke
 * verifikator dan dari tombol "Jalankan ulang screening" di panel verifikator.
 * Hasilnya hanya usulan; status klaim tidak diubah.
 */
class ProcessOcrJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    public int $timeout = 900;

    public function __construct(public KlaimIndikator $klaim)
    {
        $this->onQueue(config('screening.antrean', 'screening'));
    }

    public function handle(ScreeningDokumenService $screening, PenilaianBintangService $penilai): void
    {
        if (! config('screening.aktif')) {
            return;
        }

        $klaim = KlaimIndikator::with('dokumenEvidens.ekstraksiTerbaru', 'indikator')->find($this->klaim->id);
        if (! $klaim) {
            return;
        }

        $versi = GeminiService::versiPrompt((int) $klaim->indikator?->nomor_urut);
        foreach ($klaim->dokumenEvidens as $dokumen) {
            $terakhir = $dokumen->ekstraksiTerbaru;
            if ($terakhir?->berhasil() && $terakhir->versi_prompt === $versi) {
                continue;
            }
            try {
                $screening->proses($dokumen);
            } catch (GeminiSementaraException $e) {
                // Batas laju / server Gemini penuh: coba lagi nanti tanpa menghitung bintang setengah jadi.
                $this->release(max(10, min(300, $e->tungguDetik)));

                return;
            }
        }

        $penilai->nilai($klaim->fresh());
    }
}
