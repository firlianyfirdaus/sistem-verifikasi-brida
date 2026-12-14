<?php

namespace App\Console\Commands;

use App\Services\GeminiService;
use Illuminate\Console\Command;

/**
 * Uji koneksi Gemini dengan dokumen SINTETIS (tanpa data asli):
 *   php artisan screening:cek-gemini
 */
class ScreeningCekGeminiCommand extends Command
{
    protected $signature = 'screening:cek-gemini';

    protected $description = 'Uji API key, model, dan format JSON Gemini memakai teks SK sintetis';

    public function handle(GeminiService $gemini): int
    {
        if (! $gemini->aktif()) {
            $this->error('GEMINI_API_KEY belum diisi atau SCREENING_AKTIF=false. Isi .env lalu jalankan php artisan config:clear.');

            return self::FAILURE;
        }

        $teks = "=== HALAMAN 1 ===\nPEMERINTAH KOTA CONTOH\nKEPUTUSAN WALI KOTA CONTOH\nNOMOR 123 TAHUN 2025\n"
            ."TENTANG PENETAPAN INOVASI DAERAH SINTETIS ANTI-BULLYING\n"
            ."Menetapkan Inovasi Sintetis Anti-Bullying pada Dinas Pendidikan sebagai inovasi daerah.\n"
            ."Ditetapkan di Kota Contoh pada tanggal 1 Agustus 2025\nWALI KOTA CONTOH\nNIP [NIP]\n";

        $prompt = $gemini->susunPrompt([
            'nama_inovasi' => 'Inovasi Sintetis Anti-Bullying',
            'opd' => 'Dinas Pendidikan',
            'tahun_ukur' => 2026,
            'nomor_indikator' => 1,
            'nama_indikator' => 'Regulasi Inovasi Daerah',
            'slot' => 'regulasi',
        ], $teks);

        $this->info('Model: '.config('screening.gemini.model').' — mengirim dokumen sintetis...');
        $hasil = $gemini->ekstrakFakta($prompt);

        if (! $hasil['ok']) {
            $this->error("Gagal ({$hasil['kode']}): {$hasil['galat']}");

            return self::FAILURE;
        }

        $f = $hasil['fakta'];
        $this->table(['Fakta', 'Nilai'], [
            ['jenis_dokumen', $f['jenis_dokumen'] ?? '-'],
            ['tahun_dokumen', $f['tahun_dokumen'] ?? '-'],
            ['penetap_tingkat', $f['penetap_tingkat'] ?? '-'],
            ['nama_inovasi_ditemukan', var_export($f['nama_inovasi_ditemukan'] ?? null, true)],
            ['fakta_indikator', json_encode($f['fakta_indikator'] ?? [], JSON_UNESCAPED_UNICODE)],
            ['jumlah kutipan', count($f['kutipan'] ?? [])],
            ['keyakinan', $f['keyakinan'] ?? '-'],
            ['token masuk/keluar', ($hasil['token_masuk'] ?? '?').' / '.($hasil['token_keluar'] ?? '?')],
        ]);
        $this->info('Gemini siap dipakai. Harapan: jenis_dokumen=sk_kepala_daerah, tahun 2025, nama_inovasi_ditemukan=true.');

        return self::SUCCESS;
    }
}
