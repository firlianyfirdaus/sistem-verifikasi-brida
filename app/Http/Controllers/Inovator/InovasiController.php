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
        $inovasi->load(['klaimIndikators.parameter.indikator', 'klaimIndikators.dokumenEvidens']);

        // Kelompokkan klaim berdasarkan id_indikator agar mudah dicek di View
        $klaimPerIndikator = $inovasi->klaimIndikators->keyBy(function ($klaim) {
            return $klaim->parameter->id_indikator ?? null;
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

        return view('inovator.inovasi.show', compact('inovasi', 'indikators', 'klaimPerIndikator', 'logAudits'));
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
            'nomor_registrasi_bskdn' => ['nullable', 'string', 'max:255'],
        ]);

        $statusSebelum = "nama:{$inovasi->nama_inovasi}, tahap:{$inovasi->tahapan}";

        $inovasi->update($request->only('nama_inovasi', 'tahun_ukur', 'tahapan', 'nomor_registrasi_bskdn'));

        LogAudit::catat(
            entitas: 'Inovasi',
            idEntitas: $inovasi->id,
            aksi: 'ubah_inovasi',
            idAktor: Auth::id(),
            statusSebelum: $statusSebelum,
            statusSesudah: "nama:{$inovasi->nama_inovasi}, tahap:{$inovasi->tahapan}"
        );

        return redirect()->route('inovator.inovasi.index')
            ->with('success', 'Inovasi berhasil diperbarui.');
    }
}
