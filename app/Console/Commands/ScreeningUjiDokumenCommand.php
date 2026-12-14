<?php

namespace App\Console\Commands;

use App\Exceptions\GeminiSementaraException;
use App\Models\DokumenEviden;
use App\Services\ScreeningDokumenService;
use Illuminate\Console\Command;

/**
 * Jalankan screening pada dokumen eviden yang sudah ada (mis. hasil impor 229597):
 *   php artisan screening:uji-dokumen 12
 *   php artisan screening:uji-dokumen --klaim=5      (semua dokumen satu klaim)
 * Hasil disimpan ke hasil_ekstraksis. Teks dokumen tidak ditampilkan.
 */
class ScreeningUjiDokumenCommand extends Command
{
    protected $signature = 'screening:uji-dokumen {id_dokumen?} {--klaim= : ID klaim, proses semua dokumennya}';

    protected $description = 'Jalankan screening (ekstraksi lokal + Gemini) pada dokumen eviden dan tampilkan ringkasannya';

    public function handle(ScreeningDokumenService $screening): int
    {
        $dokumen = $this->option('klaim')
            ? DokumenEviden::where('id_klaim', $this->option('klaim'))->orderBy('id')->get()
            : DokumenEviden::whereKey($this->argument('id_dokumen'))->get();

        if ($dokumen->isEmpty()) {
            $this->error('Dokumen tidak ditemukan. Contoh: php artisan screening:uji-dokumen 12  atau  --klaim=5');

            return self::FAILURE;
        }

        $baris = [];
        foreach ($dokumen as $dok) {
            $this->line("Memproses dokumen #{$dok->id} ({$dok->slot}) ...");
            try {
                $h = $screening->proses($dok);
            } catch (GeminiSementaraException $e) {
                $this->warn("Ditunda: {$e->getMessage()} Coba lagi setelah {$e->tungguDetik} detik.");

                return self::FAILURE;
            }
            $f = $h->fakta ?? [];
            $baris[] = [
                $dok->id,
                $dok->slot ?? '-',
                $h->jalur.(isset($f['sistem']['kelompok_slot']) ? ' / '.$f['sistem']['kelompok_slot'] : ''),
                $h->status,
                $f['jenis_dokumen'] ?? '-',
                $f['tahun_dokumen'] ?? '-',
                isset($f['nama_inovasi_ditemukan']) ? var_export($f['nama_inovasi_ditemukan'], true) : '-',
                json_encode($f['fakta_indikator'] ?? [], JSON_UNESCAPED_UNICODE),
                $f['sistem']['baris_daftar_nama'] ?? '-',
                json_encode(array_filter($h->tersamar ?? []), JSON_UNESCAPED_UNICODE),
                ($h->token_masuk ?? '-').'/'.($h->token_keluar ?? '-'),
                $h->galat ? mb_substr($h->galat, 0, 60) : '',
            ];
        }

        $this->table(['Dok', 'Slot', 'Jalur/Kel', 'Status', 'Jenis', 'Tahun', 'Inovasi?', 'Fakta indikator', 'Baris nama', 'Tersamar', 'Token', 'Catatan'], $baris);

        return self::SUCCESS;
    }
}
