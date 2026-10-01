<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordController extends Controller
{
    /**
     * Tampilkan halaman "Lupa Kata Sandi".
     */
    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Kirim tautan pemulihan kata sandi.
     *
     * - Rate limiting diterapkan di route (throttle:5,1)
     * - Selalu tampilkan pesan generik agar tidak membocorkan informasi email terdaftar
     * - Token sekali pakai, kedaluwarsa 30 menit (dikonfigurasi di config/auth.php)
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Kirim tautan (Laravel menangani cek email terdaftar secara internal)
        Password::sendResetLink($request->only('email'));

        // Pesan GENERIK — tidak boleh membocorkan apakah email terdaftar atau tidak
        return back()->with(
            'status',
            'Bila email terdaftar, tautan pemulihan telah dikirim. Silakan cek kotak masuk Anda.'
        );
    }

    /**
     * Tampilkan halaman "Reset Kata Sandi".
     */
    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    /**
     * Proses reset kata sandi.
     *
     * Validasi kekuatan kata sandi:
     * - Min 8 karakter
     * - Harus ada huruf besar, huruf kecil, angka, dan simbol
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => [
                'required',
                'confirmed',
                PasswordRule::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'password.min'        => 'Kata sandi minimal 8 karakter.',
            'password.mixed_case' => 'Kata sandi harus mengandung huruf besar dan kecil.',
            'password.numbers'    => 'Kata sandi harus mengandung angka.',
            'password.symbols'    => 'Kata sandi harus mengandung simbol.',
            'password.confirmed'  => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));

                LogAudit::catat(
                    entitas: 'User',
                    idEntitas: $user->id,
                    aksi: 'reset_password',
                    idAktor: $user->id,
                    metadata: ['via' => 'tautan_email']
                );
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk.');
        }

        return back()->withErrors(['email' => 'Token tidak valid atau sudah kedaluwarsa.']);
    }
}
