<?php

namespace App\Services;

use App\Models\DokumenEviden;
use App\Models\HasilEkstraksi;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

/**
 * Tahap 2 screening: ekstraksi LOKAL isi satu berkas eviden, sebelum ada data yang keluar.
 *
 * - PDF berlapis teks  -> scripts/ekstrak_dokumen/ekstrak.py: teks per halaman (disamarkan),
 *                         hitung baris tabel, sembunyikan tabel daftar nama, pilih halaman relevan.
 * - PDF hasil pindai   -> jalur berkas utuh (dikirim apa adanya ke Gemini, dicatat).
 * - Gambar (jpg/png)   -> jalur berkas utuh.
 * - Video / tautan     -> tidak diproses (Perlu Ditinjau Manual).
 *
 * Kelas ini TIDAK memanggil jaringan.
 */
class EkstraksiDokumenService
{
    public const MIME_GAMBAR = ['image/jpeg', 'image/png'];

    /**
     * @param  array<int, string>  $kataKunci  untuk memilih halaman relevan (nama inovasi, OPD, kata indikator)
     * @return array{jalur: string, data: array|null, galat: string|null, path_berkas: string|null}
     */
    public function ekstrak(DokumenEviden $dokumen, array $kataKunci = []): array
    {
        $mime = strtolower((string) $dokumen->mime_type);

        // mime 'link' = tautan YouTube/Drive yang disimpan tanpa diunduh (UnduhBuktiLaporanJob).
        if ($dokumen->adalahVideo() || $mime === 'link' || empty($dokumen->path_penyimpanan)) {
            return $this->hasil(HasilEkstraksi::JALUR_TIDAK, null, 'Video atau tautan: dinilai manual oleh verifikator.');
        }

        $path = $this->pathLokal($dokumen);
        if ($path === null) {
            return $this->hasil(HasilEkstraksi::JALUR_TIDAK, null, 'Berkas tidak ditemukan di penyimpanan.');
        }

        if (in_array($mime, self::MIME_GAMBAR, true)) {
            return $this->hasil(HasilEkstraksi::JALUR_BERKAS, null, null, $path);
        }

        if ($mime !== 'application/pdf') {
            return $this->hasil(HasilEkstraksi::JALUR_TIDAK, null, "Format {$mime} tidak didukung screening.");
        }

        $data = $this->jalankanSkrip($path, $kataKunci);
        if (! ($data['ok'] ?? false)) {
            return $this->hasil(HasilEkstraksi::JALUR_TIDAK, null, 'Ekstraksi gagal: '.($data['galat'] ?? 'tanpa pesan'));
        }

        // PDF hasil pindai: teks tak layak -> kirim berkas utuh.
        if (! empty($data['terpindai'])) {
            return $this->hasil(HasilEkstraksi::JALUR_BERKAS, $data, null, $path);
        }

        return $this->hasil(HasilEkstraksi::JALUR_TEKS, $data, null, $path);
    }

    /**
     * Susun teks yang akan dikirim ke AI: hanya halaman terpilih, sudah disamarkan,
     * diberi penanda halaman, dan dipotong pada batas karakter.
     */
    public function teksUntukAi(array $data): string
    {
        $terpilih = array_flip($data['halaman_terpilih'] ?? []);
        $batas = (int) config('screening.maks_karakter_kirim', 60000);
        $keluaran = '';

        foreach ($data['halaman'] ?? [] as $h) {
            if (! empty($terpilih) && ! isset($terpilih[$h['halaman']])) {
                continue;
            }
            $potong = "=== HALAMAN {$h['halaman']} ===\n".trim((string) $h['teks'])."\n\n";
            if (mb_strlen($keluaran) + mb_strlen($potong) > $batas) {
                $keluaran .= "=== [teks dipotong: batas {$batas} karakter] ===\n";
                break;
            }
            $keluaran .= $potong;
        }

        if (! empty($data['tabel'])) {
            $keluaran .= "=== RINGKASAN TABEL (dihitung sistem) ===\n";
            foreach ($data['tabel'] as $t) {
                $keluaran .= sprintf(
                    "- hal. %d-%d: %d baris terisi; kolom: %s%s\n",
                    $t['halaman_awal'],
                    $t['halaman_akhir'],
                    $t['baris_terisi'],
                    implode(', ', $t['kolom'] ?? []) ?: '-',
                    ! empty($t['daftar_nama']) ? ' (daftar nama, isi disembunyikan)' : ''
                );
            }
        }

        return $keluaran;
    }

    /** Jumlah baris terisi terbesar dari tabel daftar nama (dipakai indikator 2, 16). */
    public static function barisDaftarNama(?array $tabel): ?int
    {
        $maks = null;
        foreach ($tabel ?? [] as $t) {
            if (! empty($t['daftar_nama'])) {
                $maks = max($maks ?? 0, (int) $t['baris_terisi']);
            }
        }

        return $maks;
    }

    protected function jalankanSkrip(string $path, array $kataKunci): array
    {
        $proses = new Process(
            [
                config('screening.python_bin', 'python'),
                config('screening.skrip_ekstrak'),
                $path,
                '--kata-kunci', json_encode(array_values(array_filter($kataKunci)), JSON_UNESCAPED_UNICODE),
                '--maks-halaman-kirim', (string) config('screening.maks_halaman_kirim', 15),
                '--maks-halaman-baca', (string) config('screening.maks_halaman_baca', 300),
            ],
            null,
            array_filter(['PYTHON_USER_SITE' => config('screening.python_user_site'), 'PYTHONIOENCODING' => 'utf-8'])
        );
        $proses->setTimeout((int) config('screening.ekstrak_timeout', 180));

        try {
            $proses->run();
        } catch (\Throwable $e) {
            return ['ok' => false, 'galat' => $e->getMessage()];
        }

        $json = json_decode($proses->getOutput(), true);
        if (! is_array($json)) {
            return ['ok' => false, 'galat' => trim($proses->getErrorOutput()) ?: 'Keluaran skrip bukan JSON.'];
        }

        return $json;
    }

    protected function pathLokal(DokumenEviden $dokumen): ?string
    {
        foreach (['local', 'public'] as $disk) {
            try {
                if (Storage::disk($disk)->exists($dokumen->path_penyimpanan)) {
                    return Storage::disk($disk)->path($dokumen->path_penyimpanan);
                }
            } catch (\Throwable) {
                // disk tidak tersedia; coba berikutnya
            }
        }

        return null;
    }

    protected function hasil(string $jalur, ?array $data, ?string $galat, ?string $path = null): array
    {
        return ['jalur' => $jalur, 'data' => $data, 'galat' => $galat, 'path_berkas' => $path];
    }
}
