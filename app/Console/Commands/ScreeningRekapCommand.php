<?php

namespace App\Console\Commands;

use App\Models\Inovasi;
use App\Services\RekapScreeningService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Rekap screening satu inovasi: waktu proses, token Gemini, jalur dokumen, dan selisih klaim vs sistem.
 * Hanya membaca data tersimpan (tidak memanggil Gemini, tidak menampilkan isi dokumen atau nama orang).
 */
class ScreeningRekapCommand extends Command
{
    protected $signature = 'screening:rekap {--inovasi= : id inovasi} {--csv : simpan juga ke storage/app/rekap/screening-inovasi-{id}.csv}';

    protected $description = 'Rekap waktu, token Gemini, dan selisih klaim vs sistem untuk satu inovasi';

    public function handle(RekapScreeningService $rekap): int
    {
        $inovasi = Inovasi::find($this->option('inovasi'));
        if (! $inovasi) {
            $this->error('Isi --inovasi=ID yang valid.');

            return self::INVALID;
        }

        $r = $rekap->rekap($inovasi);
        $t = $r['total'];
        $detik = fn ($ms) => number_format($ms / 1000, 1, ',', '.').' s';
        $angka = fn ($n) => number_format((float) $n, 0, ',', '.');

        $this->info("Rekap screening: {$r['inovasi']}");
        $this->table(
            ['No', 'Dok', 'Jalur', 'Token masuk', 'Token keluar', 'Ekstraksi', 'Klaim', 'Sistem', 'Status'],
            collect($r['baris'])->map(fn ($b) => [
                $b['nomor'],
                $b['dokumen'],
                $b['jalur'],
                $angka($b['token_masuk']),
                $angka($b['token_keluar']),
                $detik($b['ms_ekstraksi']),
                $b['bintang_klaim'] ?? '-',
                $b['bintang_sistem'] ?? '-',
                RekapScreeningService::labelPendek($b['status']),
            ])->all()
        );

        $this->newLine();
        $this->line('<comment>Ringkasan</comment>');
        $this->table(['Ukuran', 'Nilai'], [
            ['Klaim / dokumen', "{$t['klaim']} klaim, {$t['dokumen']} dokumen"],
            ['Jalur dokumen', $t['jalur']],
            ['Dokumen dikirim ke Gemini', $t['dokumen_ke_gemini'].' (tanpa penyamaran: '.$t['dokumen_tanpa_samaran'].')'],
            ['Dokumen gagal diproses', $t['dokumen_gagal']],
            ['Token (hasil terakhir)', $angka($t['token_masuk']).' masuk + '.$angka($t['token_keluar']).' keluar = '.$angka($t['token_masuk'] + $t['token_keluar'])],
            ['Token (semua percobaan)', $angka($t['token_masuk_semua'] + $t['token_keluar_semua'])." dari {$t['percobaan']} kali ekstraksi"],
            ['Waktu ekstraksi + Gemini', $detik($t['ms_ekstraksi']).' (rata-rata '.$detik($t['rata_ms_per_dokumen']).' per dokumen)'],
            ['Waktu penilaian bintang', $t['ms_penilaian'] < 1000 ? $angka($t['ms_penilaian']).' ms' : $detik($t['ms_penilaian'])],
            ['Rentang proses', ($t['mulai'] ?? '-').' s.d. '.($t['selesai'] ?? '-').' (termasuk antre dan jeda batas laju)'],
            ['Poin klaim vs sistem', $angka($t['poin_klaim']).' vs '.$angka($t['poin_sistem']).' (sistem hanya indikator yang dinilai otomatis)'],
            ['Status screening', collect($t['per_status'])->map(fn ($n, $s) => RekapScreeningService::labelPendek($s)." {$n}")->implode(', ')],
        ]);

        $beda = collect($r['baris'])->filter(fn ($b) => $b['status'] && $b['status'] !== 'cocok');
        if ($beda->isNotEmpty()) {
            $this->newLine();
            $this->line('<comment>Selisih dan tinjauan</comment>');
            foreach ($beda as $b) {
                $this->line(sprintf('  %2s %-38s %s -> %s  %s', $b['nomor'], mb_strimwidth((string) $b['indikator'], 0, 38, '…'),
                    $b['bintang_klaim'] ?? '-', $b['bintang_sistem'] ?? '-', RekapScreeningService::labelPendek($b['status'])));
                $this->line('     '.mb_strimwidth((string) $b['alasan'], 0, 160, '…'));
            }
        }

        if ($this->option('csv')) {
            $path = "rekap/screening-inovasi-{$inovasi->id}.csv";
            $isi = "nomor;indikator;bobot;status_klaim;dokumen;jalur;ke_gemini;token_masuk;token_keluar;ms_ekstraksi;ms_penilaian;bintang_klaim;bintang_sistem;poin_klaim;poin_sistem;status;alasan\n";
            foreach ($r['baris'] as $b) {
                $isi .= implode(';', array_map(fn ($v) => '"'.str_replace(['"', "\n"], ['""', ' '], (string) $v).'"', [
                    $b['nomor'], $b['indikator'], $b['bobot'], $b['status_klaim'], $b['dokumen'], $b['jalur'], $b['ke_gemini'],
                    $b['token_masuk'], $b['token_keluar'], $b['ms_ekstraksi'], $b['ms_penilaian'], $b['bintang_klaim'],
                    $b['bintang_sistem'], $b['poin_klaim'], $b['poin_sistem'], $b['label'], $b['alasan'],
                ]))."\n";
            }
            Storage::disk('local')->put($path, "\xEF\xBB\xBF".$isi);
            $this->info('CSV disimpan: '.Storage::disk('local')->path($path));
        }

        return self::SUCCESS;
    }
}
