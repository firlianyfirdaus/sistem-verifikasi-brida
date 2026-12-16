<?php

namespace App\Http\Controllers\Verifikator;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessOcrJob;
use App\Models\HasilScreening;
use App\Models\Inovasi;
use App\Models\KeputusanVerifikasi;
use App\Models\KlaimIndikator;
use App\Models\LogAudit;
use App\Models\Notifikasi;
use App\Models\Opd;
use App\Services\RingkasanVerifikasiService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class KlaimVerifikasiController extends Controller
{
    /**
     * Antrian klaim per INOVASI (SKPL-08 / UC-07): satu baris per inovasi agar verifikator
     * tidak melihat puluhan baris indikator sekaligus. Indikator tampil setelah inovasi dibuka.
     */
    public function index(Request $request, RingkasanVerifikasiService $ringkasan)
    {
        $daftar = $ringkasan->daftarInovasi(
            $request->input('status'),
            $request->filled('opd') ? (int) $request->opd : null,
            $request->input('tahun'),
        );

        $perHalaman = 15;
        $halaman = LengthAwarePaginator::resolveCurrentPage();
        $inovasis = new LengthAwarePaginator(
            $daftar->forPage($halaman, $perHalaman)->values(),
            $daftar->count(),
            $perHalaman,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()],
        );
        $opds = Opd::orderBy('nama_opd')->get();

        return view('verifikator.klaim.index', compact('inovasis', 'opds'));
    }

    /**
     * Semua klaim indikator satu inovasi: bintang klaim vs usulan sistem, status, alasan.
     */
    public function inovasi(Request $request, Inovasi $inovasi, RingkasanVerifikasiService $ringkasan)
    {
        $inovasi->load('opd');
        $semua = $ringkasan->klaimInovasi($inovasi);
        $ring = $ringkasan->ringkas($semua);

        $klaims = $semua;
        if ($request->filled('status') && $request->status !== 'semua') {
            $klaims = $semua->where('status_klaim', $request->status)->values();
        }

        return view('verifikator.klaim.inovasi', [
            'inovasi' => $inovasi,
            'klaims' => $klaims,
            'ringkasan' => $ring,
            'layanan' => $ringkasan,
        ]);
    }

    /**
     * Jalankan ulang screening otomatis untuk klaim inovasi yang masih menunggu (antrean latar belakang).
     */
    public function jalankanScreening(Inovasi $inovasi)
    {
        if (! config('screening.aktif')) {
            return back()->with('error', 'Screening otomatis sedang dinonaktifkan (SCREENING_AKTIF=false).');
        }

        $klaims = $inovasi->klaimIndikators()->where('status_klaim', 'Dalam Verifikasi')->get();
        foreach ($klaims as $klaim) {
            ProcessOcrJob::dispatch($klaim);
        }
        LogAudit::catat('Inovasi', $inovasi->id, 'jalankan_ulang_screening', Auth::id(), null, null,
            ['jumlah_klaim' => $klaims->count()]);

        return back()->with('success', $klaims->count().' klaim dimasukkan ke antrean screening. Muat ulang halaman ini beberapa saat lagi.');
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
            'screeningTerbaru',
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
            'catatan' => 'nullable|string|max:2000',
            'alasan_beda_sistem' => 'nullable|string|max:2000',
        ]);

        // Jika keputusan bukan Sesuai, catatan wajib
        if ($request->keputusan !== 'Sesuai' && empty($request->catatan)) {
            return back()->withErrors(['catatan' => 'Catatan wajib diisi jika keputusan bukan Sesuai.'])->withInput();
        }

        // Keputusan berbeda dari usulan screening otomatis: alasan wajib (catatan internal,
        // tidak dikirim ke inovator) agar keputusan dapat ditelusuri.
        $screening = $klaim->screeningTerbaru;
        if (self::berbedaDariSistem($request->keputusan, $screening?->status_screening)
            && blank($request->alasan_beda_sistem)) {
            return back()->withErrors(['alasan_beda_sistem' => 'Keputusan berbeda dari hasil screening otomatis; tuliskan alasannya (hanya untuk catatan internal).'])->withInput();
        }

        // Simpan keputusan (append-only — tidak update entri lama)
        KeputusanVerifikasi::create([
            'id_klaim' => $klaim->id,
            'id_verifikator' => Auth::id(),
            'keputusan' => $request->keputusan,
            'catatan' => $request->catatan,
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
            array_filter([
                'catatan_verifikator' => $request->catatan,
                'keterangan' => 'Keputusan: '.$request->keputusan,
                'status_screening' => $screening?->status_screening,
                'bintang_sistem' => $screening?->bintang_sistem,
                'alasan_beda_sistem' => $request->alasan_beda_sistem,
            ], fn ($v) => $v !== null && $v !== '')
        );

        // Kirim notifikasi ke inovator
        $ind = $klaim->indikator ?? $klaim->parameter?->indikator;
        $namaInd = $ind?->nama ?? 'Indikator';
        $nomorUrutInd = $ind?->nomor_urut ?? '';

        $pesanNotif = match ($request->keputusan) {
            'Sesuai' => 'Eviden Anda untuk indikator "'.$namaInd.'" telah diverifikasi dan dinyatakan Sesuai.',
            'Tidak Sesuai' => 'Eviden Anda untuk indikator "'.$namaInd.'" dinyatakan Tidak Sesuai. Silakan periksa catatan verifikator.',
            'Perlu Revisi' => 'Eviden Anda untuk indikator "'.$namaInd.'" memerlukan revisi. Silakan unggah ulang sesuai catatan verifikator.',
            default => 'Status klaim Anda telah diperbarui.',
        };

        Notifikasi::create([
            'id_pengguna' => $klaim->inovasi->id_pengguna,
            'id_klaim' => $klaim->id,
            'isi' => "Hasil Verifikasi Indikator {$nomorUrutInd}: {$pesanNotif}",
            'sudah_dibaca' => false,
            'waktu' => now(),
        ]);

        $pesan = match ($request->keputusan) {
            'Sesuai' => 'Klaim dinyatakan Sesuai.',
            'Tidak Sesuai' => 'Klaim dinyatakan Tidak Sesuai.',
            'Perlu Revisi' => 'Revisi telah diminta ke inovator.',
            default => 'Keputusan berhasil disimpan.',
        };

        return redirect()->route('verifikator.inovasi.show', $klaim->id_inovasi)->with('success', $pesan);
    }

    /**
     * Keputusan dianggap berbeda dari sistem bila klaim disetujui padahal sistem menilai
     * tidak cocok/tidak sesuai, atau ditolak/direvisi padahal sistem menilai cocok.
     * Hasil "perlu ditinjau manual" atau belum ada screening tidak dianggap berbeda.
     */
    public static function berbedaDariSistem(string $keputusan, ?string $statusScreening): bool
    {
        $negatif = [HasilScreening::TIDAK_COCOK, HasilScreening::TIDAK_SESUAI, HasilScreening::TIDAK_SESUAI_KETENTUAN];

        return ($keputusan === 'Sesuai' && in_array($statusScreening, $negatif, true))
            || ($keputusan !== 'Sesuai' && $statusScreening === HasilScreening::COCOK);
    }
}
