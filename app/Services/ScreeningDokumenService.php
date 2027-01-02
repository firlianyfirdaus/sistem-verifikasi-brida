<?php

namespace App\Services;

use App\Exceptions\GeminiSementaraException;
use App\Models\DokumenEviden;
use App\Models\HasilEkstraksi;
use App\Models\ImporLaporan;
use App\Models\LogAudit;

/**
 * Screening SATU dokumen eviden: ekstraksi lokal (Tahap 2/3A) -> Gemini (Tahap 3B)
 * -> simpan ke hasil_ekstraksis. Penilaian bintang per klaim dilakukan terpisah (Tahap 4).
 *
 * Melempar GeminiSementaraException bila kuota/jaringan sementara bermasalah, supaya
 * job antrean bisa menunda dan mencoba lagi tanpa menandai dokumen gagal.
 */
class ScreeningDokumenService
{
    public function __construct(
        protected EkstraksiDokumenService $ekstraksi,
        protected GeminiService $gemini,
    ) {}

    public function proses(DokumenEviden $dokumen): HasilEkstraksi
    {
        $mulai = microtime(true);
        $dokumen->loadMissing('klaim.inovasi.opd', 'klaim.indikator');
        $klaim = $dokumen->klaim;
        $indikator = $klaim?->indikator;
        $inovasi = $klaim?->inovasi;

        $catat = fn (array $isi) => $this->simpan($dokumen, $isi, $mulai);

        if (! config('screening.aktif')) {
            return $catat(['jalur' => HasilEkstraksi::JALUR_TIDAK, 'status' => HasilEkstraksi::STATUS_DILEWATI, 'galat' => 'Screening dinonaktifkan (SCREENING_AKTIF=false).']);
        }
        if (! $indikator || ! $inovasi) {
            return $catat(['jalur' => HasilEkstraksi::JALUR_TIDAK, 'status' => HasilEkstraksi::STATUS_GAGAL_EKSTRAKSI, 'galat' => 'Dokumen tidak terhubung ke klaim/indikator.']);
        }
        if ((int) $indikator->nomor_urut === 20) {
            return $catat(['jalur' => HasilEkstraksi::JALUR_TIDAK, 'status' => HasilEkstraksi::STATUS_DILEWATI, 'galat' => 'Indikator 20 (video) dinilai manual oleh verifikator.']);
        }

        $namaLain = $this->namaDiLaporan($dokumen, $inovasi);
        $kataKunci = array_merge(
            [$inovasi->nama_inovasi, $namaLain, $this->namaPokok($inovasi->nama_inovasi), $inovasi->opd?->nama_opd, $inovasi->opd?->singkatan],
            config('screening_indikator.'.$indikator->nomor_urut.'.kata_kunci', [])
        );
        $kataUtama = [$inovasi->nama_inovasi, $namaLain, $this->namaPokok($inovasi->nama_inovasi)];
        $hasil = $this->ekstraksi->ekstrak($dokumen, $kataKunci, $kataUtama);
        $data = $hasil['data'];

        $dasar = [
            'jalur' => $hasil['jalur'],
            'jumlah_halaman' => $data['jumlah_halaman'] ?? null,
            'halaman_berteks' => $data['halaman_berteks'] ?? null,
            'terpindai' => (bool) ($data['terpindai'] ?? false),
            'skor_kualitas' => $data['skor_kualitas'] ?? null,
            'halaman_teks' => $this->halamanTerpilih($data),
            'tabel' => $data['tabel'] ?? null,
            'tersamar' => $data['tersamar'] ?? null,
            'halaman_terpilih' => $data['halaman_terpilih'] ?? null,
        ];

        if ($hasil['jalur'] === HasilEkstraksi::JALUR_TIDAK) {
            return $catat($dasar + ['status' => HasilEkstraksi::STATUS_DILEWATI, 'galat' => $hasil['galat']]);
        }
        // Default kolom = true; hanya penandaan eksplisit false yang melarang pengiriman.
        if ($dokumen->boleh_keluar_lingkungan === false) {
            $this->hapusSementara($hasil['path_berkas']);

            return $catat($dasar + ['status' => HasilEkstraksi::STATUS_DILEWATI, 'galat' => 'Dokumen ditandai tidak boleh dikirim ke layanan eksternal.']);
        }

        $konteks = [
            'nama_inovasi' => $inovasi->nama_inovasi,
            'nama_lain' => $namaLain,
            'opd' => $inovasi->opd?->nama_opd ?? '',
            'tahun_ukur' => (int) ($inovasi->tahun_ukur ?: now()->year),
            'nomor_indikator' => (int) $indikator->nomor_urut,
            'nama_indikator' => $indikator->nama,
            'slot' => $dokumen->slot,
        ];

        $kirimBerkas = $hasil['jalur'] === HasilEkstraksi::JALUR_BERKAS;
        if ($kirimBerkas && ! config('screening.gemini.izinkan_berkas_utuh')) {
            $this->hapusSementara($hasil['path_berkas']);

            return $catat($dasar + ['status' => HasilEkstraksi::STATUS_DILEWATI, 'galat' => 'Pengiriman berkas utuh dinonaktifkan (GEMINI_IZINKAN_BERKAS_UTUH=false).']);
        }

        $teks = $kirimBerkas ? null : $this->ekstraksi->teksUntukAi($data ?? []);
        $prompt = $this->gemini->susunPrompt($konteks, $teks);
        $jawab = $this->gemini->ekstrakFakta(
            $prompt,
            $kirimBerkas ? $hasil['path_berkas'] : null,
            $kirimBerkas ? $this->mimeBerkas($hasil['path_berkas'], $dokumen->mime_type) : null
        );
        $this->hapusSementara($hasil['path_berkas']);

        if (in_array($jawab['kode'], ['batas_laju', 'sementara'], true)) {
            throw new GeminiSementaraException($jawab['galat'] ?? 'Gemini sementara tidak tersedia.', (int) ($jawab['tunggu_detik'] ?? 60));
        }

        // Berkas utuh tanpa penyamaran = kelompok C (konten publik) atau D yang diizinkan kirim utuh.
        // Foto kelompok B sudah di-blur, jadi tidak dihitung "tanpa samaran".
        $tanpaSamaran = $kirimBerkas && ($hasil['kelompok'] ?? null) !== 'B';

        $isi = $dasar + [
            'versi_model' => $jawab['model'],
            'versi_prompt' => GeminiService::versiPrompt((int) $indikator->nomor_urut),
            'dikirim_tanpa_samaran' => $tanpaSamaran,
            'token_masuk' => $jawab['token_masuk'],
            'token_keluar' => $jawab['token_keluar'],
        ];

        if (! $jawab['ok']) {
            // Tanpa API key bukan kegagalan dokumen: cukup ditinjau manual.
            $status = $jawab['kode'] === 'tanpa_key' ? HasilEkstraksi::STATUS_DILEWATI : HasilEkstraksi::STATUS_GAGAL_AI;

            return $catat($isi + ['status' => $status, 'galat' => $jawab['galat']]);
        }

        $fakta = $jawab['fakta'];
        $fakta['kutipan'] = $this->tandaiKutipan($fakta['kutipan'] ?? [], $kirimBerkas ? null : $teks);
        $fakta['sistem'] = self::faktaSistem($hasil, $data);

        $rekam = $catat($isi + ['status' => HasilEkstraksi::STATUS_SELESAI, 'fakta' => $fakta]);

        if ($tanpaSamaran) {
            LogAudit::catat('DokumenEviden', $dokumen->id, 'kirim_ai_tanpa_samaran', null, null, null, [
                'kelompok_slot' => $hasil['kelompok'] ?? null,
                'slot' => $dokumen->slot,
                'model' => $jawab['model'],
            ]);
        }

        return $rekam;
    }

    /**
     * Nama inovasi menurut laporan BSKDN (impor_laporans.nama_inovasi_laporan), bila berbeda
     * dari nama di sistem. Inovator bisa menulis nama yang sedikit berbeda dari laporan.
     */
    protected function namaDiLaporan(DokumenEviden $dokumen, $inovasi): ?string
    {
        $nama = $dokumen->id_impor
            ? ImporLaporan::whereKey($dokumen->id_impor)->value('nama_inovasi_laporan')
            : null;
        $nama ??= ImporLaporan::where('id_inovasi', $inovasi->id)->whereNotNull('nama_inovasi_laporan')->latest('id')->value('nama_inovasi_laporan');

        $nama = trim((string) $nama);

        return $nama !== '' && mb_strtolower($nama) !== mb_strtolower((string) $inovasi->nama_inovasi) ? $nama : null;
    }

    /** Bagian utama nama, mis. "Genting (Agen Anti-Bullying)" -> "Genting", untuk pencarian halaman. */
    protected function namaPokok(?string $nama): ?string
    {
        $pokok = trim((string) preg_replace('/\s*\(.*$/u', '', (string) $nama));

        return $pokok !== '' && $pokok !== $nama ? $pokok : null;
    }

    /**
     * Tandai kutipan yang benar-benar ada di teks yang dikirim (anti-halusinasi).
     * Untuk berkas utuh, kutipan tidak bisa dicocokkan -> null (tidak diketahui).
     */
    protected function tandaiKutipan(array $kutipan, ?string $teks): array
    {
        $normal = fn (?string $s) => preg_replace('/\s+/u', ' ', mb_strtolower(trim((string) $s)));
        $sumber = $teks === null ? null : $normal($teks);

        return array_map(function ($k) use ($sumber, $normal) {
            $k['terverifikasi'] = $sumber === null ? null : str_contains($sumber, $normal($k['teks'] ?? ''));

            return $k;
        }, $kutipan);
    }

    /** Simpan hanya halaman yang dipakai (teks tersamar), bukan ratusan halaman RKPD. */
    protected function halamanTerpilih(?array $data): ?array
    {
        if (! $data || empty($data['halaman'])) {
            return null;
        }
        $pilih = array_flip($data['halaman_terpilih'] ?? []);

        return array_values(array_filter($data['halaman'], fn ($h) => empty($pilih) || isset($pilih[$h['halaman']])));
    }

    protected function mimeBerkas(?string $path, ?string $mimeAsal): string
    {
        $ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));

        return match ($ext) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'pdf' => 'application/pdf',
            default => $mimeAsal ?: 'application/octet-stream',
        };
    }

    /**
     * Data yang dihitung lokal tanpa AI: hitungan baris daftar nama, tanda tangan, nama berulang,
     * stabilo, dan sidik halaman/gambar. Nama orang tidak pernah disimpan.
     */
    public static function faktaSistem(array $hasil, ?array $data): array
    {
        return array_filter([
            'kelompok_slot' => $hasil['kelompok'] ?? null,
            'baris_daftar_nama' => EkstraksiDokumenService::barisDaftarNama($data['tabel'] ?? null),
            'total_tertulis_tabel' => EkstraksiDokumenService::totalTertulisRekap($data['tabel'] ?? null),
            'sumber_hitung_baris' => ($data['sumber_teks'] ?? null) === 'ocr_lokal' ? 'garis_tabel_scan' : 'tabel_pdf',
            'wajah_disamarkan' => $data['wajah_disamarkan'] ?? null,
            'baris_bertanda_tangan' => EkstraksiDokumenService::barisBertandaTangan($data['tabel'] ?? null),
            'baris_ganda' => EkstraksiDokumenService::barisGandaDaftarNama($data['tabel'] ?? null),
            // Highlight dan sidik halaman dibaca lokal; daftar nama tidak diperiksa stabilonya.
            'stabilo_jumlah' => is_array($data) && array_key_exists('stabilo', $data) ? count($data['stabilo'] ?? []) : null,
            'stabilo_halaman' => ! empty($data['stabilo']) ? array_values(array_unique(array_column($data['stabilo'], 'halaman'))) : null,
            'stabilo_berwarna' => is_array($data) && array_key_exists('stabilo', $data) ? (bool) ($data['stabilo_berwarna'] ?? false) : null,
            'sidik' => ! empty($data['sidik']) ? array_values($data['sidik']) : null,
            // Label pengesahan yang disertai gambar tanda tangan/cap (tidak ada di lapisan teks).
            'pengesahan_bergambar' => ! empty($data['pengesahan_gambar']) ? array_values($data['pengesahan_gambar']) : null,
        ], fn ($v) => $v !== null);
    }

    /**
     * Hitung ulang HANYA data sistem lokal (sidik, stabilo, baris, tanda tangan) untuk dokumen yang
     * sudah berhasil diekstrak, tanpa memanggil Gemini. Fakta dari AI dipertahankan; hasilnya disimpan
     * sebagai baris hasil_ekstraksis baru agar riwayat tetap utuh. Dipakai setelah pemrosesan lokal
     * diperbarui (mis. Tahap 7N).
     */
    public function perbaruiFaktaSistem(DokumenEviden $dokumen): bool
    {
        $dokumen->loadMissing('klaim.indikator', 'ekstraksiTerbaru');
        $lama = $dokumen->ekstraksiTerbaru;
        if (! $lama?->berhasil() || ! is_array($lama->fakta) || (int) $dokumen->klaim?->indikator?->nomor_urut === 20) {
            return false;
        }
        $hasil = $this->ekstraksi->ekstrak($dokumen);
        $this->hapusSementara($hasil['path_berkas'] ?? null);
        if ($hasil['jalur'] === HasilEkstraksi::JALUR_TIDAK) {
            return false;
        }
        $fakta = $lama->fakta;
        $fakta['sistem'] = self::faktaSistem($hasil, $hasil['data']);
        $baru = $lama->replicate();
        $baru->fill(['fakta' => $fakta, 'tabel' => $hasil['data']['tabel'] ?? $lama->tabel]);
        $baru->save();

        return true;
    }

    protected function hapusSementara(?string $path): void
    {
        if ($path && str_contains($path, 'screening_tmp') && is_file($path)) {
            @unlink($path);
        }
    }

    protected function simpan(DokumenEviden $dokumen, array $isi, float $mulai): HasilEkstraksi
    {
        $rekam = HasilEkstraksi::create($isi + [
            'id_dokumen' => $dokumen->id,
            'waktu_proses_ms' => (int) round((microtime(true) - $mulai) * 1000),
        ]);

        $dokumen->update(['status_proses' => match ($rekam->status) {
            HasilEkstraksi::STATUS_SELESAI => 'Selesai',
            HasilEkstraksi::STATUS_GAGAL_AI, HasilEkstraksi::STATUS_GAGAL_EKSTRAKSI => 'Gagal',
            default => 'Perlu Ditinjau Manual',
        }]);

        return $rekam;
    }
}
