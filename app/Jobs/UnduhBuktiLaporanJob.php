<?php

namespace App\Jobs;

use App\Models\DokumenEviden;
use App\Models\ImporBukti;
use App\Models\LogAudit;
use App\Services\KlaimService;
use App\Services\UnduhAmanService;
use App\Support\JenisBerkas;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mengunduh SATU bukti dari laporan. Kegagalan satu bukti tidak menghentikan bukti lain:
 * semua galat ditangkap dan dicatat sebagai status bukti.
 *
 * Status akhir bukti: berhasil | tautan_saja | gagal | perlu_login | ditolak | duplikat.
 */
class UnduhBuktiLaporanJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    
    // Waktu tunggu job > (timeout unduh_aman_service 180s) + toleransi startup
    public int $timeout = 240;

    public function backoff(): array
    {
        return [5, 15]; // Jeda 5 detik sebelum retry pertama, 15 detik untuk retry kedua
    }

    protected $buktiId;

    public function __construct($buktiId)
    {
        $this->buktiId = $buktiId;
    }

    public function handle(UnduhAmanService $unduh, KlaimService $klaimService): void
    {
        $bukti = ImporBukti::with('baris.impor.inovasi')->find($this->buktiId);

        if (! $bukti || $bukti->status_unduh !== 'menunggu') {
            return; // tidak ada atau sudah diproses
        }

        $bukti->update(['status_unduh' => 'mengunduh']);

        try {
            $this->proses($bukti, $unduh, $klaimService);
        } catch (\App\Exceptions\GagalSementaraException $e) {
            // Biarkan exception lolos agar worker mengulangi job
            throw $e;
        } catch (Throwable $e) {
            Log::error('UnduhBuktiLaporanJob: ' . $e->getMessage(), ['bukti' => $bukti->id]);
            $this->akhiri($bukti, 'gagal', 'Kesalahan tak terduga: ' . Str::limit($e->getMessage(), 200), 'unduh_gagal');
        }
    }

    protected function proses(ImporBukti $bukti, UnduhAmanService $unduh, KlaimService $klaimService): void
    {
        $baris = $bukti->baris;
        $url = trim((string) $bukti->url_bukti);

        if ($url === '') {
            $this->akhiri($bukti, 'gagal', 'URL kosong', 'unduh_gagal');
            return;
        }

        // Klaim sudah dibuat saat konfirmasi; fallback bila belum.
        $klaim = $baris->id_klaim
            ? \App\Models\KlaimIndikator::find($baris->id_klaim)
            : $klaimService->dapatkanAtauBuatDariBaris($baris);

        if (! $klaim) {
            $this->akhiri($bukti, 'gagal', 'Indikator belum dipetakan atau parameter tidak ditemukan', 'unduh_gagal');
            return;
        }

        // YouTube / Google Drive: simpan sebagai tautan saja, JANGAN diunduh.
        if ($this->hostTautanSaja($url)) {
            $this->simpanTautanSaja($bukti, $klaim, $klaimService, $url);
            return;
        }

        $hasil = $unduh->ambil($url);

        switch ($hasil['jenis']) {
            case 'ditolak':
                $this->akhiri($bukti, 'ditolak', $hasil['pesan'], 'unduh_ditolak');
                return;
            case 'perlu_login':
                $this->akhiri($bukti, 'perlu_login', $hasil['pesan'], 'unduh_perlu_login');
                return;
            case 'gagal_sementara':
                // Lempar exception khusus agar job masuk antrean retry (maksimal $tries)
                throw new \App\Exceptions\GagalSementaraException($hasil['pesan']);
            case 'gagal':
                $this->akhiri($bukti, 'gagal', $hasil['pesan'], 'unduh_gagal');
                return;
        }

        $isi = $hasil['isi'];
        $ukuran = strlen($isi);

        // Validasi ISI berkas (magic bytes). Bila palsu: JANGAN simpan.
        $jenis = JenisBerkas::deteksi($isi);
        if ($jenis === null || ! in_array($jenis['ext'], (array) config('impor_laporan.format_diizinkan', []), true)) {
            $this->akhiri($bukti, 'ditolak', 'Isi berkas bukan PDF/JPG/PNG yang sah (magic bytes tidak cocok)', 'unduh_ditolak');
            return;
        }

        $hash = hash('sha256', $isi);

        // Duplikat pada klaim yang sama: jangan simpan, jangan masuk antrean.
        $ada = DokumenEviden::where('id_klaim', $klaim->id)->where('hash_sha256', $hash)->first();
        if ($ada) {
            $bukti->update(['id_dokumen' => $ada->id]);
            $this->akhiri($bukti, 'duplikat', 'Berkas identik sudah ada pada klaim ini', 'unduh_duplikat', ['sha256' => $hash]);
            return;
        }

        // Simpan pada disk & konvensi yang sama dengan unggah manual (dibaca BerkasController).
        $nama = Str::limit(Str::slug($bukti->label_bukti ?: 'bukti'), 80, '');
        $path = 'eviden/impor/' . $baris->impor->id_inovasi . '/' . Str::uuid() . '.' . $jenis['ext'];
        Storage::disk('public')->put($path, $isi);

        $slotCode = $this->tentukanSlot($klaim->parameter, (string)$bukti->label_bukti, $baris);

        $dokumen = DokumenEviden::create([
            'id_klaim'               => $klaim->id,
            'nama_berkas'            => ($nama ?: 'bukti') . '.' . $jenis['ext'],
            'path_penyimpanan'       => $path,
            'mime_type'              => $jenis['mime'],
            'ukuran_byte'            => $ukuran,
            'hash_sha256'            => $hash,
            'jumlah_halaman'         => 1,
            'tahun_eviden'           => $baris->impor->inovasi->tahun_ukur,
            'boleh_keluar_lingkungan' => false,
            'status_proses'          => 'Menunggu Diproses',
            'waktu_unggah'           => now(),
            'sumber_eviden'          => 'impor_laporan',
            'url_sumber'             => $url,
            'id_impor'               => $baris->id_impor,
            'id_impor_baris'         => $baris->id,
            'is_diimpor'             => true,
            'slot'                   => $slotCode,
            'tahun_diklaim'          => $bukti->tahun_diklaim,
        ]);

        $bukti->update(['id_dokumen' => $dokumen->id]);
        $this->akhiri($bukti, 'berhasil', null, 'unduh_berhasil', ['berkas' => $path, 'sha256' => $hash, 'ukuran' => $ukuran]);

        // Catatan: Klaim TIDAK dikirim otomatis. Status tetap draft/Menunggu Eviden sampai inovator mengirimnya secara manual.
    }

    protected function simpanTautanSaja(ImporBukti $bukti, $klaim, KlaimService $klaimService, string $url): void
    {
        $baris = $bukti->baris;
        $hash = hash('sha256', $url);

        $ada = DokumenEviden::where('id_klaim', $klaim->id)->where('hash_sha256', $hash)->first();
        if ($ada) {
            $bukti->update(['id_dokumen' => $ada->id]);
            $this->akhiri($bukti, 'duplikat', 'Tautan identik sudah ada pada klaim ini', 'unduh_duplikat', ['sha256' => $hash]);
            return;
        }

        $slotCode = $this->tentukanSlot($klaim->parameter, (string)$bukti->label_bukti, $baris);

        $dokumen = DokumenEviden::create([
            'id_klaim'               => $klaim->id,
            'nama_berkas'            => ($bukti->label_bukti ?: 'Tautan') . ' (Tautan)',
            'path_penyimpanan'       => $url,
            'mime_type'              => 'link',
            'ukuran_byte'            => strlen($url),
            'hash_sha256'            => $hash,
            'jumlah_halaman'         => 1,
            'tahun_eviden'           => $baris->impor->inovasi->tahun_ukur,
            'boleh_keluar_lingkungan' => false,
            'status_proses'          => 'Selesai',
            'waktu_unggah'           => now(),
            'sumber_eviden'          => 'impor_laporan',
            'url_sumber'             => $url,
            'id_impor'               => $baris->id_impor,
            'id_impor_baris'         => $baris->id,
            'is_diimpor'             => true,
            'slot'                   => $slotCode,
            'tahun_diklaim'          => $bukti->tahun_diklaim,
        ]);

        $bukti->update(['id_dokumen' => $dokumen->id]);
        $this->akhiri($bukti, 'tautan_saja', 'Disimpan sebagai tautan (tidak diunduh)', 'unduh_tautan_saja');

        // Catatan: Klaim TIDAK dikirim otomatis. Status tetap draft/Menunggu Eviden sampai inovator mengirimnya secara manual.
    }

    /**
     * Tentukan slot eviden berdasarkan parameter indikator, label bukti, dan urutan bukti.
     */
    protected function tentukanSlot(?\App\Models\Parameter $parameter, string $labelBukti, $baris = null): ?string
    {
        if (! $parameter || empty($parameter->slot_eviden)) {
            return null;
        }

        $slots = is_string($parameter->slot_eviden)
            ? json_decode($parameter->slot_eviden, true)
            : $parameter->slot_eviden;

        if (empty($slots) || ! is_array($slots)) {
            return null;
        }

        // Jika hanya ada 1 slot yang dikonfigurasi, langsung gunakan slot tersebut
        if (count($slots) === 1) {
            return $slots[0]['kode'] ?? null;
        }

        $lowerLabel = strtolower(trim($labelBukti));

        // 1. Pencocokan berdasarkan kata kunci label
        foreach ($slots as $s) {
            $kode = strtolower($s['kode'] ?? '');
            $slotLabel = strtolower($s['label'] ?? '');

            // Cocokkan substrings
            if ($kode !== '' && str_contains($lowerLabel, $kode)) {
                return $s['kode'];
            }
            if ($slotLabel !== '' && (str_contains($lowerLabel, $slotLabel) || str_contains($slotLabel, $lowerLabel))) {
                return $s['kode'];
            }

            // Kata kunci spesifik
            if (str_contains($kode, 'hadir') && (str_contains($lowerLabel, 'hadir') || str_contains($lowerLabel, 'presensi'))) {
                return $s['kode'];
            }
            if (str_contains($kode, 'undang') && str_contains($lowerLabel, 'undang')) {
                return $s['kode'];
            }
            if (str_contains($kode, 'sk') && (str_contains($lowerLabel, 'sk') || str_contains($lowerLabel, 'surat keputusan') || str_contains($lowerLabel, 'penetapan'))) {
                return $s['kode'];
            }
            if (str_contains($kode, 'rekap') && (str_contains($lowerLabel, 'rekap') || str_contains($lowerLabel, 'rasio'))) {
                return $s['kode'];
            }
            if (str_contains($kode, 'foto') && (str_contains($lowerLabel, 'foto') || str_contains($lowerLabel, 'dokumentasi') || str_contains($lowerLabel, 'gambar'))) {
                return $s['kode'];
            }
            if (str_contains($kode, 'medsos') && (str_contains($lowerLabel, 'medsos') || str_contains($lowerLabel, 'sosial') || str_contains($lowerLabel, 'instagram') || str_contains($lowerLabel, 'facebook'))) {
                return $s['kode'];
            }
            if (str_contains($kode, 'koran') && (str_contains($lowerLabel, 'berita') || str_contains($lowerLabel, 'koran') || str_contains($lowerLabel, 'media'))) {
                return $s['kode'];
            }
            if (str_contains($kode, 'daring') && (str_contains($lowerLabel, 'web') || str_contains($lowerLabel, 'aplikasi') || str_contains($lowerLabel, 'online'))) {
                return $s['kode'];
            }
        }

        // 2. Pencocokan berdasarkan urutan berkas pada baris (fallback bila kata kunci tidak spesifik)
        if ($baris) {
            $indexBukti = $baris->buktis()->where('label_bukti', $labelBukti)->count();
            $slotIdx = $indexBukti % count($slots);
            return $slots[$slotIdx]['kode'] ?? null;
        }

        // Default kembalikan slot pertama bila tidak ada yang cocok
        return $slots[0]['kode'] ?? null;
    }

    /** Host harus persis ada di daftar tautan-saja; skema http(s) tanpa userinfo. */
    protected function hostTautanSaja(string $url): bool
    {
        $p = parse_url($url);
        if (! $p || ! isset($p['host'], $p['scheme']) || isset($p['user']) || isset($p['pass'])) {
            return false;
        }
        if (! in_array(strtolower($p['scheme']), ['http', 'https'], true)) {
            return false;
        }

        return in_array(strtolower($p['host']), array_map('strtolower', (array) config('impor_laporan.host_tautan_saja', [])), true);
    }

    /** Set status akhir bukti dan catat ke LOG_AUDIT. */
    protected function akhiri(ImporBukti $bukti, string $status, ?string $pesan, string $aksi, array $meta = []): void
    {
        $bukti->update(['status_unduh' => $status, 'pesan' => $pesan]);

        $aktor = $bukti->baris?->impor?->id_pengguna;

        LogAudit::catat(
            'ImporBukti',
            $bukti->id,
            $aksi,
            $aktor,
            'mengunduh',
            $status,
            array_filter(['url' => $bukti->url_bukti, 'keterangan' => $pesan] + $meta, fn ($v) => $v !== null)
        );
    }
}
