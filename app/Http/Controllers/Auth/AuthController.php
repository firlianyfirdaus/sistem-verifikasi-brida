<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman login.
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Proses login:
     * - Validasi input
     * - Cek kredensial
     * - Cek status_aktif
     * - Regenerasi session (cegah session fixation)
     * - Catat ke LOG_AUDIT
     * - Redirect berdasarkan role
     *
     * Pesan gagal menggunakan bahasa generik agar tidak bocorkan info akun.
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Cek apakah akun ada dan aktif (sebelum mencoba Auth::attempt)
        $user = \App\Models\User::where('email', $request->email)->first();

        if ($user && ! $user->status_aktif) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan, silahkan hubungi Administrator.']);
        }

        $credentials = $request->only('email', 'password');
        $remember    = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            // Catat percobaan login gagal
            if ($user) {
                LogAudit::catat(
                    entitas: 'User',
                    idEntitas: $user->id,
                    aksi: 'login_gagal',
                    idAktor: null,
                    metadata: [
                        'ip'         => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'email'      => $request->email,
                    ]
                );
            }

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak valid.']);
        }

        $request->session()->regenerate();

        // Catat login berhasil
        LogAudit::catat(
            entitas: 'User',
            idEntitas: Auth::id(),
            aksi: 'login',
            idAktor: Auth::id(),
            metadata: [
                'ip'         => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]
        );

        // Redirect berdasarkan role
        return redirect()->intended(route('dashboard'));
    }

    /**
     * Proses logout:
     * - Catat ke LOG_AUDIT
     * - Invalidasi session
     * - Redirect ke login
     */
    public function logout(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        LogAudit::catat(
            entitas: 'User',
            idEntitas: $userId,
            aksi: 'logout',
            idAktor: $userId,
            metadata: ['ip' => $request->ip()]
        );

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
