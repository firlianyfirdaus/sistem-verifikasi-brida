<?php

namespace App\Http\Controllers\Verifikator;

use App\Http\Controllers\Controller;
use App\Models\DokumenEviden;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BerkasController extends Controller
{
    /**
     * Streaming berkas eviden secara aman — tidak mengekspos path storage langsung.
     * Hanya Verifikator yang bisa mengakses. (SRS §2.2.2 "dokumen asli berdampingan")
     */
    public function pratinjau(DokumenEviden $dokumen): StreamedResponse
    {
        // Pastikan berkas ada di storage
        if (!Storage::disk('public')->exists($dokumen->path_penyimpanan)) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        $mime = match(strtolower($dokumen->mime_type)) {
            'pdf'                => 'application/pdf',
            'jpg', 'jpeg'        => 'image/jpeg',
            'png'                => 'image/png',
            'mp4'                => 'video/mp4',
            'video/mp4'          => 'video/mp4',
            'application/pdf'    => 'application/pdf',
            'image/jpeg'         => 'image/jpeg',
            'image/png'          => 'image/png',
            default              => 'application/octet-stream',
        };

        $isInline = in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'video/mp4']);
        $disposition = $isInline ? 'inline' : 'attachment';

        return Storage::disk('public')->response(
            $dokumen->path_penyimpanan,
            $dokumen->nama_berkas,
            [
                'Content-Type'        => $mime,
                'Content-Disposition' => $disposition . '; filename="' . $dokumen->nama_berkas . '"',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    /**
     * Unduh berkas (force download)
     */
    public function unduh(DokumenEviden $dokumen): StreamedResponse
    {
        if (!Storage::disk('public')->exists($dokumen->path_penyimpanan)) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        return Storage::disk('public')->download(
            $dokumen->path_penyimpanan,
            $dokumen->nama_berkas
        );
    }
}
