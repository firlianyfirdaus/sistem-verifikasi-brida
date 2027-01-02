<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Indikator;
use App\Models\LogAudit;
use App\Models\Parameter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IndikatorController extends Controller
{
    /**
     * Daftar indikator (dapat difilter per tahun berlaku).
     */
    public function index(Request $request): View
    {
        $tahunOptions = Indikator::select('tahun_berlaku')->distinct()->orderByDesc('tahun_berlaku')->pluck('tahun_berlaku');
        $tahun = $request->integer('tahun') ?: $tahunOptions->first();

        $indikators = Indikator::withCount('parameters')
            ->when($tahun, fn ($q) => $q->where('tahun_berlaku', $tahun))
            ->orderBy('nomor_urut')
            ->get();

        return view('admin.indikator.index', compact('indikators', 'tahunOptions', 'tahun'));
    }

    /**
     * Form tambah indikator.
     */
    public function create(): View
    {
        return view('admin.indikator.create');
    }

    /**
     * Simpan indikator baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $indikator = Indikator::create($data);

        LogAudit::catat(
            entitas: 'Indikator',
            idEntitas: $indikator->id,
            aksi: 'tambah_indikator',
            idAktor: Auth::id(),
            metadata: ['nama' => $indikator->nama, 'tahun' => $indikator->tahun_berlaku]
        );

        return redirect()->route('admin.indikator.show', $indikator)
            ->with('success', "Indikator \"{$indikator->nama}\" berhasil ditambahkan. Tambahkan parameter di bawah.");
    }

    /**
     * Detail indikator beserta parameternya.
     */
    public function show(Indikator $indikator): View
    {
        $indikator->load(['parameters' => fn ($q) => $q->orderBy('level_bintang')]);

        return view('admin.indikator.show', compact('indikator'));
    }

    /**
     * Form edit indikator.
     */
    public function edit(Indikator $indikator): View
    {
        return view('admin.indikator.edit', compact('indikator'));
    }

    /**
     * Perbarui indikator.
     */
    public function update(Request $request, Indikator $indikator): RedirectResponse
    {
        $data = $this->validasi($request, $indikator);

        $indikator->update($data);

        LogAudit::catat(
            entitas: 'Indikator',
            idEntitas: $indikator->id,
            aksi: 'ubah_indikator',
            idAktor: Auth::id(),
            metadata: ['nama' => $indikator->nama]
        );

        // Kembali ke halaman asal: daftar indikator bila dibuka dari daftar, selain itu detail indikator.
        if ($request->input('dari') === 'daftar') {
            return redirect()->route('admin.indikator.index', ['tahun' => $indikator->tahun_berlaku])
                ->with('success', 'Indikator berhasil diperbarui.');
        }

        return redirect()->route('admin.indikator.show', $indikator)
            ->with('success', 'Indikator berhasil diperbarui.');
    }

    /**
     * Hapus indikator (beserta parameter via cascade).
     */
    public function destroy(Indikator $indikator): RedirectResponse
    {
        $adaKlaim = $indikator->klaimIndikators()->exists() || $indikator->parameters()->whereHas('klaimIndikators')->exists();
        if ($adaKlaim) {
            return back()->with('error', 'Indikator tidak dapat dihapus karena sudah digunakan pada klaim.');
        }

        $nama = $indikator->nama;

        LogAudit::catat(
            entitas: 'Indikator',
            idEntitas: $indikator->id,
            aksi: 'hapus_indikator',
            idAktor: Auth::id(),
            metadata: ['nama' => $nama]
        );

        $indikator->delete();

        return redirect()->route('admin.indikator.index')
            ->with('success', "Indikator \"{$nama}\" berhasil dihapus.");
    }

    /**
     * Simpan parameter baru pada indikator.
     */
    public function storeParameter(Request $request, Indikator $indikator): RedirectResponse
    {
        $data = $request->validate([
            'level_bintang'         => [
                'required', 'integer', 'min:1', 'max:3',
                Rule::unique('parameters')->where(fn ($q) => $q
                    ->where('id_indikator', $indikator->id)
                    ->where('tahun_berlaku', $indikator->tahun_berlaku)),
            ],
            'kriteria_teks'         => ['required', 'string'],
            'jenis_eviden'          => ['required', 'string', 'max:255'],
            'jumlah_eviden_minimum' => ['required', 'integer', 'min:1', 'max:20'],
        ], [
            'level_bintang.unique' => 'Level bintang ini sudah ada untuk indikator pada tahun tersebut.',
        ]);

        $parameter = $indikator->parameters()->create([
            'level_bintang'         => $data['level_bintang'],
            'kriteria_teks'         => $data['kriteria_teks'],
            'jenis_eviden'          => $data['jenis_eviden'],
            'jumlah_eviden_minimum' => $data['jumlah_eviden_minimum'],
            'tahun_berlaku'         => $indikator->tahun_berlaku,
        ]);

        LogAudit::catat(
            entitas: 'Parameter',
            idEntitas: $parameter->id,
            aksi: 'tambah_parameter',
            idAktor: Auth::id(),
            metadata: ['indikator' => $indikator->nama, 'level' => $parameter->level_bintang]
        );

        return back()->with('success', "Parameter {$parameter->level_bintang} bintang berhasil ditambahkan.");
    }

    /**
     * Perbarui parameter.
     */
    public function updateParameter(Request $request, Indikator $indikator, Parameter $parameter): RedirectResponse
    {
        abort_unless($parameter->id_indikator === $indikator->id, 404);

        $data = $request->validate([
            'kriteria_teks'         => ['required', 'string'],
            'jenis_eviden'          => ['required', 'string', 'max:255'],
            'jumlah_eviden_minimum' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $parameter->update($data);

        LogAudit::catat(
            entitas: 'Parameter',
            idEntitas: $parameter->id,
            aksi: 'ubah_parameter',
            idAktor: Auth::id(),
            metadata: ['indikator' => $indikator->nama, 'level' => $parameter->level_bintang]
        );

        return back()->with('success', "Parameter {$parameter->level_bintang} bintang berhasil diperbarui.");
    }

    /**
     * Hapus parameter.
     */
    public function destroyParameter(Indikator $indikator, Parameter $parameter): RedirectResponse
    {
        abort_unless($parameter->id_indikator === $indikator->id, 404);

        if ($parameter->klaimIndikators()->exists()) {
            return back()->with('error', 'Parameter tidak dapat dihapus karena sudah digunakan pada klaim.');
        }

        $level = $parameter->level_bintang;

        LogAudit::catat(
            entitas: 'Parameter',
            idEntitas: $parameter->id,
            aksi: 'hapus_parameter',
            idAktor: Auth::id(),
            metadata: ['indikator' => $indikator->nama, 'level' => $level]
        );

        $parameter->delete();

        return back()->with('success', "Parameter {$level} bintang berhasil dihapus.");
    }

    /**
     * Aturan validasi indikator (dipakai store & update).
     *
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?Indikator $indikator = null): array
    {
        $tahunUnik = Rule::unique('indikators')->where(
            fn ($q) => $q->where('tahun_berlaku', $request->integer('tahun_berlaku'))
        );
        if ($indikator) {
            $tahunUnik->ignore($indikator->id);
        }

        return $request->validate([
            'nomor_urut'           => ['required', 'integer', 'min:1', 'max:50', $tahunUnik],
            'nama'                 => ['required', 'string', 'max:255'],
            'kode_indikator'       => ['nullable', 'string', 'max:50'],
            'definisi_operasional' => ['nullable', 'string'],
            'bobot'                => ['required', 'integer', 'min:0', 'max:100'],
            'wajib'                => ['nullable', 'boolean'],
            'arketipe_verifikasi'  => ['nullable', 'string', 'max:50'],
            'tahun_berlaku'        => ['required', 'integer', 'min:2000', 'max:2099'],
        ]) + ['wajib' => $request->boolean('wajib')];
    }
}
