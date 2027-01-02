<?php

namespace App\Http\Controllers\Verifikator;

use App\Http\Controllers\Controller;
use App\Models\DokumenEviden;
use App\Support\JenisBerkas;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BerkasController extends Controller
{
    /**
     * Otorisasi akses berkas:
     * - Verifikator: hanya berkas dari klaim yang berstatus sudah dikirim.
     * - Admin: seluruh berkas (SRS Tabel 21, baca saja).
     * - Inovator: hanya berkas miliknya sendiri.
     * - Role lain & inovator lain: 403.
     */
    protected function otorisasiAkses(DokumenEviden $dokumen): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(403, 'Akses ditolak.');
        }

        $klaim = $dokumen->klaim;
        $inovasi = $klaim?->inovasi;

        // Verifikator: hanya boleh membuka berkas dari klaim yang berstatus sudah dikirim
        if ($user->hasRole('Verifikator')) {
            $statusSudahKirim = ['Dalam Verifikasi', 'Sesuai', 'Tidak Sesuai', 'Perlu Revisi'];
            if (!$klaim || !in_array($klaim->status_klaim, $statusSudahKirim, true)) {
                abort(403, 'Berkas dari klaim yang belum dikirim tidak dapat diakses verifikator.');
            }
            return;
        }

        // Inovator: hanya berkas miliknya sendiri
        if ($user->hasRole('Inovator')) {
            if (!$inovasi || $inovasi->id_pengguna !== $user->id) {
                abort(403, 'Anda tidak memiliki hak akses untuk membuka berkas ini.');
            }
            return;
        }

        // Admin: seluruh dokumen (SRS Tabel 21), hanya membaca.
        if ($user->hasRole('Admin')) {
            return;
        }

        // Role lain: 403
        abort(403, 'Peran Anda tidak memiliki izin untuk mengakses berkas ini.');
    }

    /**
     * Temukan disk tempat berkas tersimpan (public atau local privat).
     */
    protected function temukanDisk(DokumenEviden $dokumen): string
    {
        if (Storage::disk('public')->exists($dokumen->path_penyimpanan)) {
            return 'public';
        }
        if (Storage::disk('local')->exists($dokumen->path_penyimpanan)) {
            return 'local';
        }

        abort(404, 'Berkas tidak ditemukan.');
    }

    /**
     * Streaming berkas eviden secara aman — tidak mengekspos path storage langsung.
     * Content-Type dari JenisBerkas (magic bytes), header X-Content-Type-Options: nosniff,
     * dan Content-Disposition inline hanya untuk pdf/jpg/png, selain itu attachment.
     */
    public function pratinjau(DokumenEviden $dokumen): StreamedResponse
    {
        $this->otorisasiAkses($dokumen);

        $disk = $this->temukanDisk($dokumen);
        $isi = Storage::disk($disk)->get($dokumen->path_penyimpanan);

        $jenis = JenisBerkas::deteksi(substr($isi, 0, 1024));
        $mime = $jenis['mime'] ?? ($dokumen->mime_type ?: 'application/octet-stream');
        $isInline = $jenis && in_array($jenis['ext'], ['pdf', 'jpg', 'png'], true);
        $disposition = $isInline ? 'inline' : 'attachment';

        return Storage::disk($disk)->response(
            $dokumen->path_penyimpanan,
            $dokumen->nama_berkas,
            [
                'Content-Type'           => $mime,
                'X-Content-Type-Options' => 'nosniff',
            ],
            $disposition
        );
    }

    /**
     * Unduh berkas (force download / attachment).
     */
    public function unduh(DokumenEviden $dokumen): StreamedResponse
    {
        $this->otorisasiAkses($dokumen);

        $disk = $this->temukanDisk($dokumen);
        $isi = Storage::disk($disk)->get($dokumen->path_penyimpanan);

        $jenis = JenisBerkas::deteksi(substr($isi, 0, 1024));
        $mime = $jenis['mime'] ?? ($dokumen->mime_type ?: 'application/octet-stream');

        return Storage::disk($disk)->response(
            $dokumen->path_penyimpanan,
            $dokumen->nama_berkas,
            [
                'Content-Type'           => $mime,
                'X-Content-Type-Options' => 'nosniff',
            ],
            'attachment'
        );
    }
}
