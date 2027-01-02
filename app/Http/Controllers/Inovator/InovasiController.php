<?php

namespace App\Http\Controllers\Inovator;

use App\Http\Controllers\Controller;
use App\Models\Inovasi;
use App\Models\LogAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class InovasiController extends Controller
{
    use AuthorizesRequests;

    /**
     * Tampilkan daftar inovasi milik OPD pengguna.
     */
    public function index(): View
    {
        $this->authorize('viewAny', Inovasi::class);

        $inovasis = Inovasi::where('opd_pengusul', Auth::user()->id_opd)
            ->with('klaimIndikators.dokumenEvidens')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('inovator.inovasi.index', compact('inovasis'));
    }

    /**
     * Tampilkan form tambah inovasi.
     * // ASUMSI: lihat SRS prakondisi UC-01
     */
    public function create(): View
    {
        $this->authorize('create', Inovasi::class);

        $tahunOptions = \App\Models\Indikator::select('tahun_berlaku')->distinct()->pluck('tahun_berlaku');
        return view('inovator.inovasi.create', compact('tahunOptions'));
    }

    /**
     * Simpan inovasi baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Inovasi::class);

        $request->validate([
            'nama_inovasi' => ['required', 'string', 'max:255'],
            'tahun_ukur'   => ['required', 'integer', 'min:2000', 'max:2099'],
            'tahapan'      => ['required', 'in:Inisiasi,Uji Coba,Implementasi'],
            'jenis_inovasi' => ['nullable', 'in:'.implode(',', Inovasi::JENIS)],
            'nomor_registrasi_bskdn' => ['nullable', 'string', 'max:255'],
        ]);

        $inovasi = Inovasi::create([
            'nomor_registrasi' => 'INV-' . date('YmdHis') . '-' . Auth::user()->id_opd,
            'nomor_registrasi_bskdn' => $request->nomor_registrasi_bskdn,
            'nama_inovasi'     => $request->nama_inovasi,
            'opd_pengusul'     => Auth::user()->id_opd,
            'id_opd'           => Auth::user()->id_opd,
            'tahun_ukur'       => $request->tahun_ukur,
            'tahapan'          => $request->tahapan,
            'jenis_inovasi'    => $request->jenis_inovasi ?: null,
            'id_pengguna'      => Auth::id(),
        ]);

        LogAudit::catat(
            entitas: 'Inovasi',
            idEntitas: $inovasi->id,
            aksi: 'tambah_inovasi',
            idAktor: Auth::id(),
            metadata: ['nama_inovasi' => $inovasi->nama_inovasi]
        );

        return redirect()->route('inovator.inovasi.index')
            ->with('success', 'Inovasi berhasil ditambahkan.');
    }

    /**
     * Tampilkan detail inovasi dan form klaim indikator (Tahap 4).
     */
    public function show(Inovasi $inovasi): View
    {
        $this->authorize('view', $inovasi);

        // Ambil semua indikator beserta parameternya
        $indikators = \App\Models\Indikator::with(['parameters' => function ($q) {
            $q->orderBy('level_bintang', 'asc');
        }])->orderBy('nomor_urut', 'asc')->get();

        // Ambil klaim yang sudah dibuat beserta dokumennya
        $inovasi->load(['klaimIndikators.indikator', 'klaimIndikators.parameter.indikator', 'klaimIndikators.dokumenEvidens']);

        // Kelompokkan klaim berdasarkan id_indikator agar mudah dicek di View
        $klaimPerIndikator = $inovasi->klaimIndikators->keyBy(function ($klaim) {
            return $klaim->id_indikator;
        });

        $logAudits = \App\Models\LogAudit::where('entitas', 'KlaimIndikator')
            ->whereIn('id_entitas', $inovasi->klaimIndikators->pluck('id'))
            ->whereIn('aksi', [
                'unggah_berkas', 
                'kirim_klaim', 
                'keputusan_verifikator', 
                'revisi_diminta', 
                'unggah_revisi'
            ])
            ->orderBy('waktu', 'asc')
            ->get()
            ->groupBy('id_entitas');

        $riwayatImpor = \App\Models\ImporLaporan::where('id_inovasi', $inovasi->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('inovator.inovasi.show', compact('inovasi', 'indikators', 'klaimPerIndikator', 'logAudits', 'riwayatImpor'));
    }

    /**
     * Tampilkan form edit inovasi.
     */
    public function edit(Inovasi $inovasi): View
    {
        $this->authorize('update', $inovasi);

        $tahunOptions = \App\Models\Indikator::select('tahun_berlaku')->distinct()->pluck('tahun_berlaku');
        return view('inovator.inovasi.edit', compact('inovasi', 'tahunOptions'));
    }

    /**
     * Perbarui data inovasi.
     */
    public function update(Request $request, Inovasi $inovasi): RedirectResponse
    {
        $this->authorize('update', $inovasi);

        $request->validate([
            'nama_inovasi' => ['required', 'string', 'max:255'],
            'tahun_ukur'   => ['required', 'integer', 'min:2000', 'max:2099'],
            'tahapan'      => ['required', 'in:Inisiasi,Uji Coba,Implementasi'],
            'jenis_inovasi' => ['nullable', 'in:'.implode(',', Inovasi::JENIS)],
            'nomor_registrasi_bskdn' => ['nullable', 'string', 'max:255'],
        ]);

        $statusSebelum = "nama:{$inovasi->nama_inovasi}, tahap:{$inovasi->tahapan}, jenis:{$inovasi->jenis_inovasi}";

        $inovasi->update($request->only('nama_inovasi', 'tahun_ukur', 'tahapan', 'nomor_registrasi_bskdn')
            + ['jenis_inovasi' => $request->jenis_inovasi ?: null]);

        LogAudit::catat(
            entitas: 'Inovasi',
            idEntitas: $inovasi->id,
            aksi: 'ubah_inovasi',
            idAktor: Auth::id(),
            statusSebelum: $statusSebelum,
            statusSesudah: "nama:{$inovasi->nama_inovasi}, tahap:{$inovasi->tahapan}, jenis:{$inovasi->jenis_inovasi}"
        );

        return redirect()->route('inovator.inovasi.index')
            ->with('success', 'Inovasi berhasil diperbarui.');
    }

    /**
     * Hapus inovasi dan semua data terkaitnya (kecuali klaim sudah diverifikasi).
     */
    public function destroy(Request $request, Inovasi $inovasi): RedirectResponse
    {
        $this->authorize('delete', $inovasi);

        // Validasi nomor registrasi yang diketik
        if ($request->input('nomor_registrasi') !== $inovasi->nomor_registrasi) {
            return back()->with('error', 'Nomor registrasi yang Anda masukkan salah.');
        }

        // Cek klaim apakah sudah diproses
        $klaims = \App\Models\KlaimIndikator::where('id_inovasi', $inovasi->id)->get();
        foreach ($klaims as $klaim) {
            if ($klaim->status_klaim !== 'Menunggu Eviden' && $klaim->status_klaim !== 'draft') {
                return back()->with('error', 'Inovasi tidak dapat dihapus karena sebagian klaim sudah diproses verifikator.');
            }
        }

        $jumlahKlaimTerhapus = $klaims->count();
        $jumlahBerkasTerhapus = 0;

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $dokumens = \App\Models\DokumenEviden::whereHas('klaim', function ($q) use ($inovasi) {
                $q->where('id_inovasi', $inovasi->id);
            })->get();
            $dokumenIds = $dokumens->pluck('id');
            $paths = $dokumens->where('mime_type', '!=', 'link')->pluck('path_penyimpanan')->filter()->unique();

            $impors = \App\Models\ImporLaporan::where('id_inovasi', $inovasi->id)->get();
            $imporIds = $impors->pluck('id');

            // Tandai batal impor yang sedang jalan 
            \App\Models\ImporLaporan::whereIn('id', $imporIds)
                ->whereIn('status', ['memproses', 'mengunduh'])
                ->update(['status' => 'dibatalkan']);
                
            $imporBaris = \App\Models\ImporBaris::whereIn('id_impor', $imporIds)->get();
            $imporBarisIds = $imporBaris->pluck('id');

            // Hapus Impor Bukti (dan Lognya)
            $imporBuktis = \App\Models\ImporBukti::whereIn('id_impor_baris', $imporBarisIds)->get();
            $imporBuktiIds = $imporBuktis->pluck('id');
            \App\Models\LogAudit::where('entitas', 'ImporBukti')->whereIn('id_entitas', $imporBuktiIds)->delete();
            \App\Models\ImporBukti::whereIn('id', $imporBuktiIds)->delete();

            // Hapus Dokumen Eviden
            \App\Models\DokumenEviden::whereIn('id', $dokumenIds)->delete();

            // Hapus Impor Baris & Laporan
            \App\Models\ImporBaris::whereIn('id', $imporBarisIds)->delete();
            \App\Models\ImporLaporan::whereIn('id', $imporIds)->delete();

            // Hapus Klaim dan lognya
            \App\Models\LogAudit::where('entitas', 'KlaimIndikator')->whereIn('id_entitas', $klaims->pluck('id'))->delete();
            \App\Models\KlaimIndikator::whereIn('id', $klaims->pluck('id'))->delete();

            // Hapus Notifikasi terkait klaim dari inovasi ini
            \App\Models\Notifikasi::whereIn('id_klaim', $klaims->pluck('id'))->delete();

            // Hapus log inovasi lama
            \App\Models\LogAudit::where('entitas', 'Inovasi')->where('id_entitas', $inovasi->id)->delete();

            $nomor_registrasi = $inovasi->nomor_registrasi;
            
            // Hapus Inovasi
            $inovasi->delete();

            // Log Hapus
            LogAudit::catat(
                entitas: 'Inovasi',
                idEntitas: 0,
                aksi: 'hapus_inovasi',
                idAktor: Auth::id(),
                metadata: [
                    'nomor_registrasi' => $nomor_registrasi,
                    'jumlah_klaim' => $jumlahKlaimTerhapus,
                    'jumlah_berkas' => $dokumenIds->count()
                ]
            );

            \Illuminate\Support\Facades\DB::commit();

            // Hapus berkas fisik
            foreach ($paths as $path) {
                $digunakanLain = \App\Models\DokumenEviden::where('path_penyimpanan', $path)->exists();
                if (!$digunakanLain && \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
                    $jumlahBerkasTerhapus++;
                }
            }
            
            return redirect()->route('inovator.inovasi.index')
                ->with('success', "Inovasi {$nomor_registrasi} berhasil dihapus beserta {$jumlahKlaimTerhapus} klaim dan {$jumlahBerkasTerhapus} berkas fisik.");

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return back()->with('error', 'Gagal menghapus inovasi: ' . $e->getMessage());
        }
    }

    /**
     * Ajukan penghapusan inovasi ke verifikator.
     */
    public function ajukanHapus(\Illuminate\Http\Request $request, Inovasi $inovasi)
    {
        $this->authorize('delete', $inovasi);

        $request->validate([
            'alasan_pengajuan_hapus' => 'required|string|max:1000'
        ]);

        // Cek klaim, apakah ada yang diproses
        $klaims = \App\Models\KlaimIndikator::where('id_inovasi', $inovasi->id)->get();
        $bisaDihapusLangsung = $klaims->every(fn($k) => in_array($k->status_klaim, ['draft', 'Menunggu Eviden']));

        if ($bisaDihapusLangsung) {
            return back()->with('error', 'Inovasi ini dapat dihapus langsung tanpa persetujuan.');
        }

        $inovasi->update([
            'status_pengajuan_hapus' => 'menunggu',
            'alasan_pengajuan_hapus' => $request->alasan_pengajuan_hapus,
            'pesan_penolakan_hapus' => null
        ]);

        // Kirim notifikasi ke verifikator
        $verifikators = \App\Models\User::role('Verifikator')->get();
        foreach ($verifikators as $verif) {
            \App\Models\Notifikasi::create([
                'id_pengguna' => $verif->id,
                'isi' => "Inovator mengajukan penghapusan inovasi {$inovasi->nama_inovasi}. Alasan: {$request->alasan_pengajuan_hapus}"
            ]);
        }

        return back()->with('success', 'Pengajuan penghapusan berhasil dikirim ke verifikator.');
    }
}
