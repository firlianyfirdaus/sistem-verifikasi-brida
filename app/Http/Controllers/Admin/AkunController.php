<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class AkunController extends Controller
{
    /** Daftar peran yang dapat ditetapkan oleh admin. */
    private const PERAN = ['Admin', 'Inovator', 'Verifikator'];

    /**
     * Daftar seluruh akun pengguna dengan filter.
     */
    public function index(Request $request): View
    {
        $query = User::with(['opd', 'roles'])->orderBy('name');

        if ($request->filled('cari')) {
            $cari = $request->string('cari');
            $query->where(function ($q) use ($cari) {
                $q->where('name', 'like', "%{$cari}%")
                    ->orWhere('email', 'like', "%{$cari}%");
            });
        }

        if ($request->filled('peran')) {
            $peran = $request->string('peran');
            $query->whereHas('roles', fn ($q) => $q->where('name', $peran));
        }

        if ($request->filled('opd')) {
            $query->where('id_opd', $request->integer('opd'));
        }

        if ($request->filled('status')) {
            $query->where('status_aktif', $request->string('status') === 'aktif');
        }

        $pengguna = $query->paginate(15)->withQueryString();
        $opds = Opd::orderBy('nama_opd')->get();
        $daftarPeran = self::PERAN;

        return view('admin.akun.index', compact('pengguna', 'opds', 'daftarPeran'));
    }

    /**
     * Form tambah akun.
     */
    public function create(): View
    {
        $opds = Opd::orderBy('nama_opd')->get();
        $daftarPeran = self::PERAN;

        return view('admin.akun.create', compact('opds', 'daftarPeran'));
    }

    /**
     * Simpan akun baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'peran'    => ['required', Rule::in(self::PERAN)],
            'id_opd'   => ['nullable', 'exists:opds,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name'         => $data['name'],
            'email'        => $data['email'],
            'password'     => Hash::make($data['password']),
            'id_opd'       => $data['id_opd'] ?? null,
            'status_aktif' => true,
        ]);

        $user->assignRole($data['peran']);

        LogAudit::catat(
            entitas: 'User',
            idEntitas: $user->id,
            aksi: 'tambah_akun',
            idAktor: Auth::id(),
            metadata: ['email' => $user->email, 'peran' => $data['peran']]
        );

        return redirect()->route('admin.kelola-akun')
            ->with('success', "Akun {$user->name} berhasil dibuat.");
    }

    /**
     * Form edit akun.
     */
    public function edit(User $akun): View
    {
        $opds = Opd::orderBy('nama_opd')->get();
        $daftarPeran = self::PERAN;
        $peranSaatIni = $akun->getRoleNames()->first();

        return view('admin.akun.edit', compact('akun', 'opds', 'daftarPeran', 'peranSaatIni'));
    }

    /**
     * Perbarui akun.
     */
    public function update(Request $request, User $akun): RedirectResponse
    {
        $data = $request->validate([
            'name'   => ['required', 'string', 'max:255'],
            'email'  => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($akun->id)],
            'peran'  => ['required', Rule::in(self::PERAN)],
            'id_opd' => ['nullable', 'exists:opds,id'],
        ]);

        $peranSebelum = $akun->getRoleNames()->first();

        $akun->update([
            'name'   => $data['name'],
            'email'  => $data['email'],
            'id_opd' => $data['id_opd'] ?? null,
        ]);

        if ($peranSebelum !== $data['peran']) {
            $akun->syncRoles([$data['peran']]);
        }

        LogAudit::catat(
            entitas: 'User',
            idEntitas: $akun->id,
            aksi: 'ubah_akun',
            idAktor: Auth::id(),
            statusSebelum: "peran:{$peranSebelum}",
            statusSesudah: "peran:{$data['peran']}",
            metadata: ['email' => $akun->email]
        );

        return redirect()->route('admin.kelola-akun')
            ->with('success', "Akun {$akun->name} berhasil diperbarui.");
    }

    /**
     * Aktifkan / nonaktifkan akun.
     */
    public function toggleStatus(User $akun): RedirectResponse
    {
        if ($akun->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $akun->update(['status_aktif' => ! $akun->status_aktif]);

        LogAudit::catat(
            entitas: 'User',
            idEntitas: $akun->id,
            aksi: $akun->status_aktif ? 'aktifkan_akun' : 'nonaktifkan_akun',
            idAktor: Auth::id(),
            metadata: ['email' => $akun->email]
        );

        $label = $akun->status_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$akun->name} berhasil {$label}.");
    }

    /**
     * Reset kata sandi akun ke sandi acak sementara.
     */
    public function resetPassword(User $akun): RedirectResponse
    {
        $sandiBaru = Str::password(10, symbols: false);

        $akun->update(['password' => Hash::make($sandiBaru)]);

        LogAudit::catat(
            entitas: 'User',
            idEntitas: $akun->id,
            aksi: 'reset_sandi_akun',
            idAktor: Auth::id(),
            metadata: ['email' => $akun->email]
        );

        return back()->with('success', "Kata sandi {$akun->name} direset. Sandi sementara: {$sandiBaru}");
    }

    /**
     * Hapus akun.
     */
    public function destroy(User $akun): RedirectResponse
    {
        if ($akun->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($akun->inovasis()->exists()) {
            return back()->with('error', 'Akun tidak dapat dihapus karena masih memiliki data inovasi. Nonaktifkan saja.');
        }

        $email = $akun->email;
        $nama = $akun->name;

        LogAudit::catat(
            entitas: 'User',
            idEntitas: $akun->id,
            aksi: 'hapus_akun',
            idAktor: Auth::id(),
            metadata: ['email' => $email]
        );

        $akun->delete();

        return redirect()->route('admin.kelola-akun')
            ->with('success', "Akun {$nama} berhasil dihapus.");
    }
}
