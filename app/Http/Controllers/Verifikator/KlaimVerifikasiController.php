<?php

namespace App\Http\Controllers\Verifikator;

use App\Http\Controllers\Controller;
use App\Models\KlaimIndikator;
use App\Models\KeputusanVerifikasi;
use App\Models\LogAudit;
use App\Models\Notifikasi;
use App\Models\Indikator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class KlaimVerifikasiController extends Controller
{
    /**
     * Daftar antrian klaim yang masuk ke verifikasi (SKPL-08 / UC-07)
     */
    public function index(Request $request)
    {
        $query = KlaimIndikator::with([
                'inovasi.opd',
                'indikator',
                'parameter.indikator',
                'keputusanTerbaru',
            ])
            ->whereIn('status_klaim', ['Dalam Verifikasi', 'Sesuai', 'Tidak Sesuai', 'Perlu Revisi']);

        // Filter Status
        if ($request->filled('status') && $request->status !== 'semua') {
            $query->where('status_klaim', $request->status);
        } else {
            // Default: tampilkan yang perlu diverifikasi dulu
            if (!$request->filled('status')) {
                $query->orderByRaw("CASE WHEN status_klaim = 'Dalam Verifikasi' THEN 0 ELSE 1 END");
            }
        }

        // Filter Indikator
        if ($request->filled('indikator')) {
            $query->where(function ($q) use ($request) {
                $q->where('id_indikator', $request->indikator)
                  ->orWhereHas('parameter', fn($q2) => $q2->where('id_indikator', $request->indikator));
            });
        }

        // Filter OPD
        if ($request->filled('opd')) {
            $query->whereHas('inovasi', fn($q) => $q->where('id_opd', $request->opd));
        }

        // Filter Tahun Ukur
        if ($request->filled('tahun')) {
            $query->whereHas('inovasi', fn($q) => $q->where('tahun_ukur', $request->tahun));
        }

        $klaims = $query->orderBy('updated_at', 'asc')->paginate(20)->withQueryString();
        $indikators = Indikator::orderBy('nomor_urut')->get();
        $opds = \App\Models\Opd::orderBy('nama_opd')->get();

        return view('verifikator.klaim.index', compact('klaims', 'indikators', 'opds'));
    }

    /**
     * Detail klaim + form keputusan (SKPL-09 / UC-07)
     */
    public function show(KlaimIndikator $klaim)
    {
        $klaim->load([
            'inovasi.opd',
            'inovasi.pengguna',
            'indikator',
            'parameter.indikator',
            'dokumenEvidens.imporBukti',
            'keputusanTerbaru',
        ]);

        // Riwayat semua keputusan sebelumnya (append-only)
        $riwayatKeputusan = KeputusanVerifikasi::where('id_klaim', $klaim->id)
            ->orderBy('waktu_keputusan', 'desc')
            ->get();

        return view('verifikator.klaim.show', compact('klaim', 'riwayatKeputusan'));
    }

    /**
     * Simpan keputusan verifikator (POST)
     */
    public function putuskan(Request $request, KlaimIndikator $klaim)
    {
        $request->validate([
            'keputusan' => 'required|in:Sesuai,Tidak Sesuai,Perlu Revisi',
            'catatan'   => 'nullable|string|max:2000',
        ]);

        // Jika keputusan bukan Sesuai, catatan wajib
        if ($request->keputusan !== 'Sesuai' && empty($request->catatan)) {
            return back()->withErrors(['catatan' => 'Catatan wajib diisi jika keputusan bukan Sesuai.'])->withInput();
        }

        // Simpan keputusan (append-only — tidak update entri lama)
        KeputusanVerifikasi::create([
            'id_klaim'        => $klaim->id,
            'id_verifikator'  => Auth::id(),
            'keputusan'       => $request->keputusan,
            'catatan'         => $request->catatan,
            'waktu_keputusan' => now(),
        ]);

        // Update status klaim
        $klaim->status_klaim = $request->keputusan;
        $klaim->save();

        // Catat log audit
        LogAudit::catat(
            'KlaimIndikator',
            $klaim->id,
            'keputusan_verifikator',
            Auth::id(),
            'Dalam Verifikasi',
            $request->keputusan,
            [
                'catatan_verifikator' => $request->catatan,
                'keterangan' => 'Keputusan: ' . $request->keputusan,
            ]
        );

        // Kirim notifikasi ke inovator
        $ind = $klaim->indikator ?? $klaim->parameter?->indikator;
        $namaInd = $ind?->nama ?? 'Indikator';
        $nomorUrutInd = $ind?->nomor_urut ?? '';

        $pesanNotif = match($request->keputusan) {
            'Sesuai'       => 'Eviden Anda untuk indikator "' . $namaInd . '" telah diverifikasi dan dinyatakan Sesuai.',
            'Tidak Sesuai' => 'Eviden Anda untuk indikator "' . $namaInd . '" dinyatakan Tidak Sesuai. Silakan periksa catatan verifikator.',
            'Perlu Revisi' => 'Eviden Anda untuk indikator "' . $namaInd . '" memerlukan revisi. Silakan unggah ulang sesuai catatan verifikator.',
            default        => 'Status klaim Anda telah diperbarui.',
        };

        Notifikasi::create([
            'id_pengguna'  => $klaim->inovasi->id_pengguna,
            'id_klaim'     => $klaim->id,
            'isi'          => "Hasil Verifikasi Indikator {$nomorUrutInd}: {$pesanNotif}",
            'sudah_dibaca' => false,
            'waktu'        => now(),
        ]);

        $pesan = match($request->keputusan) {
            'Sesuai'       => 'Klaim dinyatakan Sesuai.',
            'Tidak Sesuai' => 'Klaim dinyatakan Tidak Sesuai.',
            'Perlu Revisi' => 'Revisi telah diminta ke inovator.',
            default        => 'Keputusan berhasil disimpan.',
        };

        return redirect()->route('verifikator.klaim.index')->with('success', $pesan);
    }
}
