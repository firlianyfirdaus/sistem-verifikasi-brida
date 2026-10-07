<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\ResponseInterface;
use Throwable;

/**
 * Mengunduh satu URL dengan aman.
 *
 *  - Pengalihan otomatis dimatikan. Pengalihan diikuti MANUAL (maks. config maks_pengalihan),
 *    dan setiap tujuan harus lolos UrlGuardService (https + host persis di allow-list).
 *  - Koneksi dikunci ke IP hasil validasi (CURLOPT_RESOLVE) agar tidak bisa dibelokkan
 *    oleh DNS rebinding antara pemeriksaan dan koneksi.
 *  - 401/403 atau respons HTML (halaman login) => perlu_login. Tidak ada upaya melewati autentikasi.
 *
 * @phpstan-type Hasil array{jenis: string, pesan: ?string, isi: ?string, content_type: ?string}
 */
class UnduhAmanService
{
    public const GAGAL_UKURAN = 'UKURAN_MELEBIHI_BATAS';

    public function __construct(protected UrlGuardService $guard)
    {
    }

    /**
     * @return array{jenis: string, pesan: ?string, isi: ?string, content_type: ?string}
     *   jenis: ok | ditolak | perlu_login | gagal
     */
    public function ambil(string $url): array
    {
        $maksPengalihan = (int) config('impor_laporan.maks_pengalihan', 3);
        $maksByte = (int) config('impor_laporan.berkas_maks_mb', 25) * 1024 * 1024;
        $saatIni = $url;

        for ($lompatan = 0; $lompatan <= $maksPengalihan; $lompatan++) {
            $cek = $this->guard->validasi($saatIni);
            if (! $cek['ok']) {
                $sufiks = $lompatan > 0 ? ' (pada tujuan pengalihan)' : '';
                return $this->hasil('ditolak', $cek['alasan'] . $sufiks);
            }

            try {
                $respons = Http::timeout((int) config('impor_laporan.timeout_total', 180))
                    ->connectTimeout((int) config('impor_laporan.timeout_koneksi', 15))
                    ->withHeaders(['Accept' => 'application/pdf,image/*;q=0.9'])
                    ->withOptions($this->opsiKoneksi($cek, $maksByte))
                    ->get($saatIni);
            } catch (Throwable $e) {
                $msg = $e->getMessage();
                if (str_contains($msg, self::GAGAL_UKURAN)) {
                    return $this->hasil('ditolak', 'Ukuran berkas melebihi batas ' . config('impor_laporan.berkas_maks_mb', 25) . ' MB');
                }
                $isTimeout = str_contains(strtolower($msg), 'timeout') || str_contains(strtolower($msg), 'cURL error 28') || str_contains(strtolower($msg), 'cURL error 7');
                $jenis = $isTimeout ? 'gagal_sementara' : 'gagal';
                return $this->hasil($jenis, 'Koneksi gagal/timeout: ' . mb_strimwidth($msg, 0, 200, '…'));
            }

            if (in_array($respons->status(), [301, 302, 303, 307, 308], true)) {
                $lokasi = $respons->header('Location');
                if ($lokasi === '' || $lokasi === null) {
                    return $this->hasil('gagal', 'Pengalihan tanpa tujuan');
                }
                $saatIni = $this->gabungLokasi($saatIni, $lokasi);
                continue; // tujuan baru akan divalidasi ulang di iterasi berikutnya
            }

            return $this->klasifikasi($respons, $maksByte);
        }

        return $this->hasil('ditolak', 'Terlalu banyak pengalihan');
    }

    protected function opsiKoneksi(array $cek, int $maksByte): array
    {
        $opsi = [
            'allow_redirects' => false,
            'on_headers' => function (ResponseInterface $r) use ($maksByte) {
                $panjang = (int) $r->getHeaderLine('Content-Length');
                if ($panjang > $maksByte) {
                    throw new \RuntimeException(self::GAGAL_UKURAN);
                }
            },
            'progress' => function ($downloadTotal, $downloadedBytes, $uploadTotal, $uploadedBytes) use ($maksByte) {
                if ($downloadedBytes > $maksByte) {
                    throw new \RuntimeException(self::GAGAL_UKURAN);
                }
            },
        ];

        $curlOptions = [
            CURLOPT_LOW_SPEED_LIMIT => 10240, // 10 KB/s
            CURLOPT_LOW_SPEED_TIME => 30,     // 30 seconds
        ];

        if (defined('CURLOPT_RESOLVE')) {
            $curlOptions[CURLOPT_RESOLVE] = [$cek['host'] . ':443:' . $cek['ip']];
        }

        $opsi['curl'] = $curlOptions;

        return $opsi;
    }

    protected function klasifikasi(Response $respons, int $maksByte): array
    {
        $status = $respons->status();

        if ($status === 401 || $status === 403) {
            return $this->hasil('perlu_login', "Tautan memerlukan login (HTTP {$status})");
        }
        if (! $respons->successful()) {
            $jenisError = in_array($status, [429, 502, 503, 504]) ? 'gagal_sementara' : 'gagal';
            return $this->hasil($jenisError, "HTTP Error: {$status}");
        }

        $tipe = strtolower((string) $respons->header('Content-Type'));
        $isi = $respons->body();

        if (str_contains($tipe, 'text/html') || str_contains($tipe, 'xhtml') || $this->tampakHalamanLogin($isi)) {
            return $this->hasil('perlu_login', 'Respons berupa halaman web/login, bukan berkas bukti');
        }

        if (strlen($isi) > $maksByte) {
            return $this->hasil('ditolak', 'Ukuran berkas melebihi batas ' . config('impor_laporan.berkas_maks_mb', 25) . ' MB');
        }

        return ['jenis' => 'ok', 'pesan' => null, 'isi' => $isi, 'content_type' => $tipe ?: null];
    }

    protected function tampakHalamanLogin(string $isi): bool
    {
        $awal = strtolower(ltrim(substr($isi, 0, 4096)));
        if (! str_starts_with($awal, '<')) {
            return false; // berkas biner/PDF tidak dianggap halaman login
        }
        foreach ((array) config('impor_laporan.kata_halaman_login', []) as $kata) {
            if (str_contains($awal, $kata)) {
                return true;
            }
        }

        return false;
    }

    /** Gabungkan header Location (bisa relatif) dengan URL saat ini. */
    public function gabungLokasi(string $dasar, string $lokasi): string
    {
        if (preg_match('#^[a-z][a-z0-9+.\-]*://#i', $lokasi)) {
            return $lokasi;
        }

        $b = parse_url($dasar);
        $awal = ($b['scheme'] ?? 'https') . '://' . ($b['host'] ?? '');

        if (str_starts_with($lokasi, '//')) {
            return ($b['scheme'] ?? 'https') . ':' . $lokasi;
        }
        if (str_starts_with($lokasi, '/')) {
            return $awal . $lokasi;
        }

        $dir = rtrim(dirname($b['path'] ?? '/'), '/');

        return $awal . $dir . '/' . $lokasi;
    }

    protected function hasil(string $jenis, ?string $pesan): array
    {
        return ['jenis' => $jenis, 'pesan' => $pesan, 'isi' => null, 'content_type' => null];
    }
}
