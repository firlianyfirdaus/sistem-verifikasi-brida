<?php

namespace App\Http\Controllers;

use App\Models\LogAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Tampilkan halaman profil.
     * Data read-only: email, peran, OPD.
     * Data yang boleh diubah: nama, foto_profil, kata sandi.
     */
    public function show(): View
    {
        $user = Auth::user()->load('opd');
        return view('profile.index', compact('user'));
    }

    /**
     * Perbarui nama dan/atau foto profil.
     *
     * - Validasi MIME dan ukuran foto
     * - File lama dihapus dari storage setelah berhasil diganti
     * - Catat ke LOG_AUDIT
     */
    public function updateInfo(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $request->validate([
            'name'       => ['required', 'string', 'max:100'],
            'foto_profil' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048', // maks 2 MB untuk foto profil
            ],
        ], [
            'name.required'         => 'Nama tidak boleh kosong.',
            'foto_profil.image'     => 'File harus berupa gambar.',
            'foto_profil.mimes'     => 'Format foto yang diterima: JPG, JPEG, PNG.',
            'foto_profil.max'       => 'Ukuran foto maksimal 2 MB.',
        ]);

        $statusSebelum = "nama:{$user->name}";

        // Proses upload foto baru
        if ($request->hasFile('foto_profil')) {
            // Hapus foto lama jika ada
            if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
                Storage::disk('public')->delete($user->foto_profil);
            }
            $path = $request->file('foto_profil')->store('foto-profil', 'public');
            $user->foto_profil = $path;
        }

        $user->name = $request->name;
        $user->save();

        LogAudit::catat(
            entitas: 'User',
            idEntitas: $user->id,
            aksi: 'ubah_profil',
            idAktor: $user->id,
            statusSebelum: $statusSebelum,
            statusSesudah: "nama:{$user->name}",
            metadata: [
                'ip'         => $request->ip(),
                'user_agent' => $request->userAgent(),
                'foto_diubah' => $request->hasFile('foto_profil'),
            ]
        );

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Perbarui kata sandi.
     *
     * - Wajib memasukkan kata sandi lama (current_password)
     * - Kata sandi baru harus memenuhi standar kekuatan
     * - Catat ke LOG_AUDIT
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $request->validate([
            'current_password'     => ['required'],
            'password'             => [
                'required',
                'confirmed',
                PasswordRule::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.min'              => 'Kata sandi baru minimal 8 karakter.',
            'password.mixed_case'       => 'Kata sandi harus mengandung huruf besar dan kecil.',
            'password.numbers'          => 'Kata sandi harus mengandung angka.',
            'password.symbols'          => 'Kata sandi harus mengandung simbol.',
            'password.confirmed'        => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        // Verifikasi kata sandi lama
        if (! Hash::check($request->current_password, $user->password)) {
            return back()
                ->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.'])
                ->withInput();
        }

        $user->password = $request->password; // otomatis di-hash via cast 'hashed'
        $user->save();

        LogAudit::catat(
            entitas: 'User',
            idEntitas: $user->id,
            aksi: 'ubah_password',
            idAktor: $user->id,
            metadata: [
                'ip'         => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]
        );

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
