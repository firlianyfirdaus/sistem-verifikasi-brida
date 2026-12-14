<?php

namespace App\Console\Commands;

use App\Models\DokumenEviden;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

/**
 * Diagnosis penghitung baris tabel pada dokumen scan, TANPA mengirim apa pun ke luar:
 *   php artisan screening:debug-tabel 41 --keluar=..\bahan_uji\debug_41
 * Gambar hasil memuat isi halaman (termasuk nama), jadi simpan di LUAR folder proyek.
 */
class ScreeningDebugTabelCommand extends Command
{
    protected $signature = 'screening:debug-tabel {id_dokumen} {--keluar= : Folder keluaran (di luar folder proyek)}';

    protected $description = 'Buat gambar diagnosis garis/baris tabel per halaman untuk satu dokumen eviden (lokal)';

    public function handle(): int
    {
        $dok = DokumenEviden::find($this->argument('id_dokumen'));
        $keluar = (string) $this->option('keluar');

        if (! $dok || $keluar === '') {
            $this->error('Contoh: php artisan screening:debug-tabel 41 --keluar=..\\bahan_uji\\debug_41');

            return self::FAILURE;
        }

        $nyata = realpath(dirname($keluar)) ?: dirname($keluar);
        if (str_starts_with(strtolower($nyata.DIRECTORY_SEPARATOR), strtolower(base_path().DIRECTORY_SEPARATOR))) {
            $this->error('Folder keluaran harus di LUAR folder proyek (gambar memuat isi dokumen).');

            return self::FAILURE;
        }

        $path = null;
        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists((string) $dok->path_penyimpanan)) {
                $path = Storage::disk($disk)->path($dok->path_penyimpanan);
                break;
            }
        }
        if (! $path) {
            $this->error('Berkas dokumen tidak ditemukan di penyimpanan.');

            return self::FAILURE;
        }

        $proses = new Process(
            [config('screening.python_bin', 'python'), config('screening.skrip_olah_gambar'), 'debug-tabel', $path, $keluar],
            null,
            array_filter(['PYTHON_USER_SITE' => config('screening.python_user_site'), 'PYTHONIOENCODING' => 'utf-8'])
        );
        $proses->setTimeout(300)->run();
        $hasil = json_decode($proses->getOutput(), true);

        if (! ($hasil['ok'] ?? false)) {
            $this->error('Gagal: '.($hasil['galat'] ?? trim($proses->getErrorOutput())));

            return self::FAILURE;
        }

        $this->table(['Halaman', 'Garis horizontal', 'Baris terisi', 'Baris kosong', 'Tinggi baris (px)'], array_map(fn ($h) => [
            $h['halaman'], $h['garis_horizontal'], $h['baris_terisi'], $h['baris_kosong'], $h['tinggi_baris_rata2'] ?? '-',
        ], $hasil['halaman']));
        $this->info("Total baris terisi: {$hasil['total_terisi']}. Gambar: {$hasil['folder']}");
        $this->line('Merah = garis terdeteksi, hijau = baris terhitung, abu-abu = baris kosong, biru = judul kolom.');

        return self::SUCCESS;
    }
}
