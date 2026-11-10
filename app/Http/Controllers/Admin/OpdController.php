<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use App\Models\Opd;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OpdController extends Controller
{
    /**
     * Daftar OPD.
     */
    public function index(Request $request): View
    {
        $query = Opd::withCount(['pengguna', 'inovasis'])->orderBy('nama_opd');

        if ($request->filled('cari')) {
            $cari = $request->string('cari');
            $query->where(function ($q) use ($cari) {
                $q->where('nama_opd', 'like', "%{$cari}%")
                    ->orWhere('singkatan', 'like', "%{$cari}%");
            });
        }

        $opds = $query->paginate(15)->withQueryString();

        return view('admin.opd.index', compact('opds'));
    }

    /**
     * Form tambah OPD.
     */
    public function create(): View
    {
        return view('admin.opd.create');
    }

    /**
     * Simpan OPD baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_opd'  => ['required', 'string', 'max:255', 'unique:opds,nama_opd'],
            'singkatan' => ['nullable', 'string', 'max:50'],
            'alamat'    => ['nullable', 'string', 'max:500'],
        ]);

        $opd = Opd::create($data);

        LogAudit::catat(
            entitas: 'Opd',
            idEntitas: $opd->id,
            aksi: 'tambah_opd',
            idAktor: Auth::id(),
            metadata: ['nama_opd' => $opd->nama_opd]
        );

        return redirect()->route('admin.opd.index')
            ->with('success', "OPD {$opd->nama_opd} berhasil ditambahkan.");
    }

    /**
     * Form edit OPD.
     */
    public function edit(Opd $opd): View
    {
        return view('admin.opd.edit', compact('opd'));
    }

    /**
     * Perbarui OPD.
     */
    public function update(Request $request, Opd $opd): RedirectResponse
    {
        $data = $request->validate([
            'nama_opd'  => ['required', 'string', 'max:255', Rule::unique('opds', 'nama_opd')->ignore($opd->id)],
            'singkatan' => ['nullable', 'string', 'max:50'],
            'alamat'    => ['nullable', 'string', 'max:500'],
        ]);

        $opd->update($data);

        LogAudit::catat(
            entitas: 'Opd',
            idEntitas: $opd->id,
            aksi: 'ubah_opd',
            idAktor: Auth::id(),
            metadata: ['nama_opd' => $opd->nama_opd]
        );

        return redirect()->route('admin.opd.index')
            ->with('success', "OPD {$opd->nama_opd} berhasil diperbarui.");
    }

    /**
     * Hapus OPD.
     */
    public function destroy(Opd $opd): RedirectResponse
    {
        if ($opd->pengguna()->exists() || $opd->inovasis()->exists()) {
            return back()->with('error', 'OPD tidak dapat dihapus karena masih memiliki pengguna atau inovasi terkait.');
        }

        $nama = $opd->nama_opd;

        LogAudit::catat(
            entitas: 'Opd',
            idEntitas: $opd->id,
            aksi: 'hapus_opd',
            idAktor: Auth::id(),
            metadata: ['nama_opd' => $nama]
        );

        $opd->delete();

        return redirect()->route('admin.opd.index')
            ->with('success', "OPD {$nama} berhasil dihapus.");
    }
}
