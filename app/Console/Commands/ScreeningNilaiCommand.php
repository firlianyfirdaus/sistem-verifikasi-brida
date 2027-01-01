<?php

namespace App\Console\Commands;

use App\Exceptions\GeminiSementaraException;
use App\Models\KlaimIndikator;
use App\Services\GeminiService;
use App\Services\PenilaianBintangService;
use App\Services\ScreeningDokumenService;
use Illuminate\Console\Command;

/**
 * Menjalankan penilaian bintang (Tahap 4) untuk satu klaim atau semua klaim satu inovasi.
 * Dengan --ekstrak, dokumen yang belum punya hasil ekstraksi berhasil diproses dulu (memakai kuota Gemini).
 * Dengan --ulang, dokumen yang hasil terakhirnya memakai versi prompt lama juga diproses ulang.
 * Bila batas laju Gemini tercapai, perintah menunggu lalu melanjutkan (maks. 5 kali per dokumen).
 */
class ScreeningNilaiCommand extends Command
{
    protected $signature = 'screening:nilai {klaim? : id klaim} {--inovasi= : id inovasi (semua klaimnya)} {--ekstrak : ekstrak dulu dokumen yang belum berhasil} {--ulang : seperti --ekstrak, ditambah dokumen yang hasilnya memakai versi prompt lama} {--sistem-saja : hitung ulang data sistem lokal (sidik, stabilo, baris, tanda tangan) tanpa memanggil Gemini}';

    protected $description = 'Hitung bintang sistem per klaim berdasarkan aturan Indikator IID 2026';

    public function handle(PenilaianBintangService $penilai, ScreeningDokumenService $screening): int
    {
        $query = KlaimIndikator::with('indikator', 'parameter', 'dokumenEvidens.ekstraksiTerbaru');
        if ($this->argument('klaim')) {
            $query->whereKey($this->argument('klaim'));
        } elseif ($this->option('inovasi')) {
            $query->where('id_inovasi', $this->option('inovasi'));
        } else {
            $this->error('Isi id klaim atau --inovasi=ID.');

            return self::INVALID;
        }

        $klaims = $query->get()->sortBy(fn ($k) => $k->indikator->nomor_urut);
        if ($klaims->isEmpty()) {
            $this->error('Klaim tidak ditemukan.');

            return self::FAILURE;
        }

        if ($this->option('sistem-saja') && ($this->option('ekstrak') || $this->option('ulang'))) {
            $this->error('--sistem-saja tidak dapat digabung dengan --ekstrak atau --ulang.');

            return self::INVALID;
        }

        $baris = [];
        $totalKlaim = 0;
        $totalSistem = 0;
        foreach ($klaims as $klaim) {
            if ($this->option('ekstrak') || $this->option('ulang')) {
                foreach ($klaim->dokumenEvidens as $dokumen) {
                    if (! $this->perluDiproses($dokumen, (int) $klaim->indikator?->nomor_urut)) {
                        continue;
                    }
                    $this->line("  memproses dokumen {$dokumen->id} (indikator {$klaim->indikator->nomor_urut})");
                    for ($coba = 1; ; $coba++) {
                        try {
                            $screening->proses($dokumen);
                            break;
                        } catch (GeminiSementaraException $e) {
                            $this->line('  Gemini: '.$e->getMessage());
                            if (str_contains($e->getMessage(), 'harian') || str_contains(strtolower($e->getMessage()), 'per day')) {
                                $this->warn('Kuota harian Gemini habis; jalankan lagi setelah kuota direset.');

                                return self::FAILURE;
                            }
                            if ($coba >= 5) {
                                $this->warn('Batas Gemini masih tercapai; jalankan lagi nanti.');

                                return self::FAILURE;
                            }
                            $tunggu = max(5, min(120, $e->tungguDetik));
                            $this->line("  batas Gemini tercapai, menunggu {$tunggu} detik...");
                            sleep($tunggu);
                        }
                    }
                }
                $klaim->load('dokumenEvidens.ekstraksiTerbaru');
            }

            if ($this->option('sistem-saja')) {
                foreach ($klaim->dokumenEvidens as $dokumen) {
                    if ($screening->perbaruiFaktaSistem($dokumen)) {
                        $this->line("  data sistem diperbarui: dokumen {$dokumen->id} (indikator {$klaim->indikator->nomor_urut})");
                    }
                }
                $klaim->load('dokumenEvidens.ekstraksiTerbaru');
            }

            $hasil = $penilai->nilai($klaim);
            $totalKlaim += (float) $hasil->poin_klaim;
            $totalSistem += (float) $hasil->poin_sistem;
            $baris[] = [
                $klaim->indikator->nomor_urut,
                mb_strimwidth($klaim->indikator->nama, 0, 34, '…'),
                $hasil->bintang_klaim ?? '-',
                $hasil->bintang_sistem ?? '-',
                $hasil->labelStatus(),
                mb_strimwidth($hasil->alasan, 0, 70, '…'),
            ];
        }

        $this->table(['No', 'Indikator', 'Klaim', 'Sistem', 'Status', 'Alasan'], $baris);
        $this->line("Total poin klaim: {$totalKlaim} | Total poin sistem (yang dapat dinilai): {$totalSistem}");
        $this->line('Hasil disimpan di hasil_screenings; keputusan akhir tetap pada verifikator.');

        return self::SUCCESS;
    }

    protected function perluDiproses($dokumen, int $nomor): bool
    {
        $e = $dokumen->ekstraksiTerbaru;
        if (! $e?->berhasil()) {
            return true;
        }

        return $this->option('ulang') && $e->versi_prompt !== GeminiService::versiPrompt($nomor ?: null);
    }
}
