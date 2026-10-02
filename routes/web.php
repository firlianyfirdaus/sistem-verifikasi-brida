<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// ROOT — redirect ke login
// =========================================================================
Route::get('/', fn () => redirect()->route('login'));


// =========================================================================
// AUTH GUEST — hanya untuk tamu (belum login)
// =========================================================================
Route::middleware('guest')->group(function () {

    // LOGIN
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1'); // max 10 percobaan / menit (rate limiting)

    // REGISTER (view saja, belum ada logika — scope Tahap 2)
    Route::get('/register', fn () => view('auth.register'))->name('register');

    // LUPA KATA SANDI — rate limiting 5 permintaan/menit
    Route::get('/forgot-password', [PasswordController::class, 'showForgotForm'])
        ->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'sendResetLink'])
        ->name('password.email')
        ->middleware('throttle:5,1');

    // EMAIL SENT (halaman konfirmasi)
    Route::get('/email-sent', fn () => view('auth.email-sent'))
        ->name('password.email-sent');

    // RESET KATA SANDI
    Route::get('/reset-password/{token}', [PasswordController::class, 'showResetForm'])
        ->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'resetPassword'])
        ->name('password.update');
});


// =========================================================================
// LOGOUT — hanya untuk yang sudah login
// =========================================================================
Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');


// =========================================================================
// PROTECTED — Harus sudah login
// =========================================================================
Route::middleware('auth')->group(function () {

    // DASHBOARD UMUM
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    // PROFIL
    Route::get('/profil', [ProfileController::class, 'show'])->name('profil.show');
    Route::post('/profil/info', [ProfileController::class, 'updateInfo'])->name('profil.update-info');
    Route::post('/profil/password', [ProfileController::class, 'updatePassword'])->name('profil.update-password');


    // -----------------------------------------------------------------
    // ROLE: INOVATOR
    // -----------------------------------------------------------------
    Route::middleware(['role:Inovator'])->prefix('inovator')->name('inovator.')->group(function () {

        // CRUD Inovasi (Tahap 3)
        Route::resource('inovasi', \App\Http\Controllers\Inovator\InovasiController::class)
             ->except(['destroy']);

        // Klaim Indikator (Tahap 4)
        Route::get('/inovasi/{inovasi}/klaim/{indikator}', [\App\Http\Controllers\Inovator\DokumenEvidenController::class, 'klaim'])
            ->name('inovasi.klaim');
            
        Route::post('/inovasi/{inovasi}/klaim/{indikator}/simpan', [\App\Http\Controllers\Inovator\DokumenEvidenController::class, 'simpanKlaim'])
            ->name('inovasi.klaim.simpan');
            
        // Daftar "Menunggu Eviden" untuk Upload Dokumen (sidebar)
        Route::get('/menunggu-eviden', [\App\Http\Controllers\Inovator\DokumenEvidenController::class, 'menungguEviden'])
            ->name('menunggu-eviden');
            
        // Notifikasi (Tahap 5)
        Route::get('/notifikasi', [\App\Http\Controllers\Inovator\NotifikasiController::class, 'index'])
            ->name('notifikasi.index');
        Route::patch('/notifikasi/{notifikasi}/read', [\App\Http\Controllers\Inovator\NotifikasiController::class, 'markAsRead'])
            ->name('notifikasi.read');
        Route::post('/notifikasi/read-all', [\App\Http\Controllers\Inovator\NotifikasiController::class, 'markAllAsRead'])
            ->name('notifikasi.read-all');
    });


    // -----------------------------------------------------------------
    // ROLE: VERIFIKATOR
    // -----------------------------------------------------------------
    Route::middleware(['role:Verifikator'])->prefix('verifikator')->name('verifikator.')->group(function () {

        Route::get('/validasi', fn () => 'Halaman Validasi Verifikator — Tahap 5')
            ->name('validasi');
    });


    // -----------------------------------------------------------------
    // ROLE: ADMIN
    // -----------------------------------------------------------------
    Route::middleware(['role:Admin'])->prefix('admin')->name('admin.')->group(function () {

        Route::get('/master-data', fn () => 'Kelola Master Data — Tahap Admin')
            ->name('master-data');

        Route::get('/kelola-akun', fn () => 'Kelola Akun — Tahap Admin')
            ->name('kelola-akun');
    });
});
