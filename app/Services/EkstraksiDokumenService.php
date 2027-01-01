<?php

namespace App\Services;

use App\Models\DokumenEviden;
use App\Models\HasilEkstraksi;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * Tahap 2 screening: ekstraksi LOKAL isi satu berkas eviden, sebelum ada data yang keluar.
 *
 * - PDF berlapis teks -> scripts/ekstrak_dokumen/ekstrak.py: teks per halaman (disamarkan),
 *                        hitung baris tabel, sembunyikan tabel daftar nama, pilih halaman relevan.
 * - Gambar / PDF hasil pindai -> dipilah menurut kelompok slot (K-12), lihat olahPindaian():
 *     A daftar nama    : OCR lokal judul saja + hitung baris dari garis tabel; berkas TIDAK dikirim.
 *     B foto kegiatan  : wajah di-blur lokal, lalu dikirim.
 *     C konten publik  : dikirim utuh.
 *     D dokumen resmi  : OCR lokal + penyamaran, dikirim sebagai teks; bila OCR gagal ->
 *                        Perlu Ditinjau Manual (atau dikirim utuh bila diizinkan di .env).
 * - Video / tautan -> tidak diproses (Perlu Ditinjau Manual).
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
    /**
     * @param  array  $kataUtama  nama inovasi; halaman yang memuatnya didahulukan saat memilih halaman yang dikirim
     */
    public function ekstrak(DokumenEviden $dokumen, array $kataKunci = [], array $kataUtama = []): array
    {
        $mime = strtolower((string) $dokumen->mime_type);
        $dokumen->loadMissing('klaim.indikator');

        // mime 'link' = tautan YouTube/Drive yang disimpan tanpa diunduh (UnduhBuktiLaporanJob).
        if ($dokumen->adalahVideo() || $mime === 'link' || empty($dokumen->path_penyimpanan)) {
            return $this->hasil(HasilEkstraksi::JALUR_TIDAK, null, 'Video atau tautan: dinilai manual oleh verifikator.');
        }

        $path = $this->pathLokal($dokumen);
        if ($path === null) {
            return $this->hasil(HasilEkstraksi::JALUR_TIDAK, null, 'Berkas tidak ditemukan di penyimpanan.');
        }

        $kelompok = self::kelompokSlot($dokumen->slot, $dokumen->klaim?->indikator?->nomor_urut);
        $gambar = in_array($mime, self::MIME_GAMBAR, true);

        if (! $gambar && $mime !== 'application/pdf') {
            return $this->hasil(HasilEkstraksi::JALUR_TIDAK, null, "Format {$mime} tidak didukung screening.");
        }

        if (! $gambar) {
            $data = $this->jalankanSkrip($path, $kataKunci, $kataUtama);
            if (! ($data['ok'] ?? false)) {
                return $this->hasil(HasilEkstraksi::JALUR_TIDAK, null, 'Ekstraksi gagal: '.($data['galat'] ?? 'tanpa pesan'));
            }
            // PDF berlapis teks: tabel daftar nama sudah disembunyikan oleh ekstrak.py.
            if (empty($data['terpindai'])) {
                return $this->hasil(HasilEkstraksi::JALUR_TEKS, $data, null, $path, $kelompok);
            }
        }

        // Gambar atau PDF hasil pindai: dipilah menurut kelompok (K-12).
        return $this->olahPindaian($path, $gambar, $kelompok, $kataKunci, $kataUtama);
    }

    /**
     * Kelompok privasi slot eviden (K-12):
     *  A = daftar nama (tidak pernah dikirim), B = foto kegiatan (wajah di-blur),
     *  C = konten publik (dikirim utuh), D = dokumen resmi (OCR lokal, kirim teks).
     */
    public static function kelompokSlot(?string $slot, ?int $nomorIndikator = null): string
    {
        $slot = strtolower((string) $slot);
        foreach (['A', 'B', 'C'] as $k) {
            foreach (config("screening.kelompok_slot.{$k}", []) as $pola) {
                if ($slot !== '' && Str::is($pola, $slot)) {
                    return $k;
                }
            }
        }

        // Slot kosong (banyak dokumen hasil impor): tentukan dari nomor indikator.
        if ($slot === '' && $nomorIndikator !== null) {
            foreach (['A', 'B', 'C'] as $k) {
                if (in_array($nomorIndikator, config("screening.kelompok_indikator.{$k}", []), true)) {
                    return $k;
                }
            }
        }

        return 'D';
    }

    protected function olahPindaian(string $path, bool $gambar, string $kelompok, array $kataKunci = [], array $kataUtama = []): array
    {
        // Pengaman: gambar/scan kelompok C atau D yang ternyata didominasi tabel
        // diperlakukan sebagai daftar nama (A).
        if (in_array($kelompok, ['C', 'D'], true)) {
            $cek = $this->jalankanOlahGambar(['deteksi-tabel', $path]);
            if (($cek['ok'] ?? false) && ! empty($cek['didominasi_tabel'])) {
                $kelompok = 'A';
            }
        }

        if ($kelompok === 'A') {
            $data = $this->jalankanOlahGambar(['ocr', $path, '--mode', 'daftar']);
            if (! ($data['ok'] ?? false)) {
                return $this->hasil(HasilEkstraksi::JALUR_TIDAK, null, 'Daftar nama hasil scan tidak dapat diolah lokal: '.($data['galat'] ?? '-'), null, 'A');
            }

            return $this->hasil(HasilEkstraksi::JALUR_OCR, $data, null, $path, 'A');
        }

        if ($kelompok === 'B') {
            if (! $gambar) {
                // PDF foto: tidak di-blur per halaman; perlakukan sebagai dokumen (OCR lokal).
                return $this->olahPindaian($path, false, 'D', $kataKunci);
            }
            $keluar = $this->pathSementara($path, 'blur');
            $blur = $this->jalankanOlahGambar(['blur', $path, $keluar]);
            if (! ($blur['ok'] ?? false)) {
                return $this->hasil(HasilEkstraksi::JALUR_TIDAK, null, 'Foto tidak dapat disamarkan: '.($blur['galat'] ?? '-'), null, 'B');
            }

            return $this->hasil(HasilEkstraksi::JALUR_BERKAS, ['wajah_disamarkan' => (int) ($blur['wajah_disamarkan'] ?? 0)] + $this->sidikBerkas($path), null, $keluar, 'B');
        }

        if ($kelompok === 'C') {
            return $this->hasil(HasilEkstraksi::JALUR_BERKAS, $this->sidikBerkas($path) ?: null, null, $path, 'C');
        }

        // D: dokumen resmi hasil scan -> OCR lokal, disamarkan, dikirim sebagai teks.
        // Halaman yang dikirim ke AI dipilih menurut kata kunci, seperti PDF berteks.
        $data = $this->jalankanOlahGambar([
            'ocr', $path, '--mode', 'dokumen',
            '--kata-kunci', json_encode(array_values(array_filter($kataKunci)), JSON_UNESCAPED_UNICODE),
            '--maks-halaman-kirim', (string) config('screening.maks_halaman_kirim', 15),
            '--kata-utama', json_encode(array_values(array_filter($kataUtama)), JSON_UNESCAPED_UNICODE),
        ]);
        $layak = ($data['ok'] ?? false) && (float) ($data['skor_kualitas'] ?? 0) >= (float) config('screening.ocr_skor_minimal', 0.5);
        if ($layak) {
            return $this->hasil(HasilEkstraksi::JALUR_OCR, $data, null, $path, 'D');
        }
        if (config('screening.kirim_utuh_bila_ocr_gagal', false)) {
            return $this->hasil(HasilEkstraksi::JALUR_BERKAS, $data['ok'] ?? false ? $data : null, null, $path, 'D');
        }

        return $this->hasil(HasilEkstraksi::JALUR_TIDAK, null, 'OCR lokal tidak dapat membaca dokumen: '.($data['galat'] ?? 'kualitas teks terlalu rendah'), null, 'D');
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

        if (! empty($data['stabilo'])) {
            // Warna tidak terbawa ke teks; sistem membaca bagian yang di-highlight dan menuliskannya di sini.
            $keluaran .= "=== TEKS YANG DISTABILO (dibaca sistem) ===\n";
            foreach (array_slice($data['stabilo'], 0, 40) as $s) {
                $keluaran .= "- hal. {$s['halaman']}: ".trim((string) $s['teks'])."\n";
            }
            $keluaran .= "\n";
        } elseif (array_key_exists('stabilo', $data)) {
            $keluaran .= ! empty($data['stabilo_berwarna'])
                ? "=== TEKS YANG DISTABILO (dibaca sistem) ===\n(tidak ada bagian yang di-highlight)\n\n"
                : "=== TEKS YANG DISTABILO (dibaca sistem) ===\n(dokumen hitam-putih; highlight tidak dapat diperiksa)\n\n";
        }

        if (! empty($data['tabel'])) {
            $keluaran .= "=== RINGKASAN TABEL (dihitung sistem) ===\n";
            foreach ($data['tabel'] as $t) {
                $ttd = isset($t['baris_bertanda_tangan']) ? "; {$t['baris_bertanda_tangan']} baris bertanda tangan/paraf" : '';
                $keluaran .= sprintf(
                    "- hal. %d-%d: %d baris terisi%s; kolom: %s%s\n",
                    $t['halaman_awal'],
                    $t['halaman_akhir'],
                    $t['baris_terisi'],
                    $ttd,
                    implode(', ', $t['kolom'] ?? []) ?: '-',
                    ! empty($t['daftar_nama']) ? ' (daftar nama, isi disembunyikan)' : ''
                );
            }
        }

        return $keluaran;
    }

    /**
     * Jumlah baris daftar nama yang bertanda tangan/paraf (dihitung lokal dari scan).
     * Null bila ada tabel daftar nama yang kolom tanda tangannya tidak dikenali, agar
     * angka sebagian tidak dibaca sebagai angka lengkap.
     */
    public static function barisBertandaTangan(?array $tabel): ?int
    {
        $total = null;
        foreach ($tabel ?? [] as $t) {
            if (empty($t['daftar_nama'])) {
                continue;
            }
            if (! isset($t['baris_bertanda_tangan'])) {
                return null;
            }
            $total = ($total ?? 0) + (int) $t['baris_bertanda_tangan'];
        }

        return $total;
    }

    /**
     * Jumlah baris daftar nama yang namanya tertulis lebih dari sekali dalam satu dokumen
     * (PDF berteks). Nama tidak disimpan; skrip hanya membandingkan sidiknya.
     */
    public static function barisGandaDaftarNama(?array $tabel): ?int
    {
        $total = null;
        foreach ($tabel ?? [] as $t) {
            if (! empty($t['daftar_nama']) && isset($t['baris_ganda'])) {
                $total = ($total ?? 0) + (int) $t['baris_ganda'];
            }
        }

        return $total;
    }

    /**
     * Jumlah baris terisi dari SEMUA tabel daftar nama dalam satu dokumen (dipakai indikator 2, 16).
     * Satu dokumen bisa memuat beberapa tabel (mis. daftar per kelas), jadi dijumlahkan.
     */
    public static function barisDaftarNama(?array $tabel): ?int
    {
        $total = null;
        foreach ($tabel ?? [] as $t) {
            if (! empty($t['daftar_nama'])) {
                $total = ($total ?? 0) + (int) $t['baris_terisi'];
            }
        }

        return $total;
    }

    /**
     * Angka total yang tertulis di baris JUMLAH/TOTAL tabel rekap hasil scan (dibaca lokal).
     * Tabel rekap berisi baris per kelompok, jadi barisnya tidak dihitung sebagai orang.
     */
    public static function totalTertulisRekap(?array $tabel): ?int
    {
        $total = null;
        foreach ($tabel ?? [] as $t) {
            if (! empty($t['rekap']) && ! empty($t['total_tertulis'])) {
                $total = max($total ?? 0, (int) $t['total_tertulis']);
            }
        }

        return $total;
    }

    protected function jalankanSkrip(string $path, array $kataKunci, array $kataUtama = []): array
    {
        $proses = new Process(
            [
                config('screening.python_bin', 'python'),
                config('screening.skrip_ekstrak'),
                $path,
                '--kata-kunci', json_encode(array_values(array_filter($kataKunci)), JSON_UNESCAPED_UNICODE),
                '--maks-halaman-kirim', (string) config('screening.maks_halaman_kirim', 15),
                '--maks-halaman-baca', (string) config('screening.maks_halaman_baca', 300),
                '--kata-utama', json_encode(array_values(array_filter($kataUtama)), JSON_UNESCAPED_UNICODE),
            ],
            null,
            $this->envPython()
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

    /**
     * @return array{jalur: string, data: array|null, galat: string|null, path_berkas: string|null, kelompok: string|null}
     */
    protected function hasil(string $jalur, ?array $data, ?string $galat, ?string $path = null, ?string $kelompok = null): array
    {
        return ['jalur' => $jalur, 'data' => $data, 'galat' => $galat, 'path_berkas' => $path, 'kelompok' => $kelompok];
    }

    /**
     * Sidik gambar untuk berkas yang dikirim utuh (foto, tangkapan layar), agar foto/gambar yang
     * dipakai ulang di bukti lain tetap dikenali. Isi berkas tidak dibaca. Gagal = tanpa sidik.
     */
    protected function sidikBerkas(string $path): array
    {
        $hasil = $this->jalankanOlahGambar(['sidik', $path]);

        return ($hasil['ok'] ?? false) && ! empty($hasil['sidik']) ? ['sidik' => $hasil['sidik']] : [];
    }

    protected function jalankanOlahGambar(array $argumen): array
    {
        $proses = new Process(
            array_merge([config('screening.python_bin', 'python'), config('screening.skrip_olah_gambar')], $argumen),
            null,
            $this->envPython()
        );
        $proses->setTimeout((int) config('screening.ocr_timeout', 300));

        try {
            $proses->run();
        } catch (\Throwable $e) {
            return ['ok' => false, 'galat' => $e->getMessage()];
        }

        $json = json_decode($proses->getOutput(), true);

        return is_array($json) ? $json : ['ok' => false, 'galat' => trim($proses->getErrorOutput()) ?: 'Keluaran skrip bukan JSON.'];
    }

    protected function envPython(): array
    {
        return array_filter([
            'PYTHON_USER_SITE' => config('screening.python_user_site'),
            'TESSERACT_BIN' => config('screening.tesseract_bin'),
            'PYTHONIOENCODING' => 'utf-8',
        ]);
    }

    /** Berkas sementara hasil olahan (mis. foto yang wajahnya di-blur), di luar folder eviden. */
    protected function pathSementara(string $asal, string $akhiran): string
    {
        $dir = storage_path('app/private/screening_tmp');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $ext = strtolower(pathinfo($asal, PATHINFO_EXTENSION)) ?: 'jpg';

        return $dir.DIRECTORY_SEPARATOR.Str::uuid().'_'.$akhiran.'.'.$ext;
    }
}
