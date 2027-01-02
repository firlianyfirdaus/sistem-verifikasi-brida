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

    // PRATINJAU & UNDUH BERKAS AMAN (Streaming terotorisasi untuk Verifikator & Pemilik Berkas)
    Route::get('/verifikator/berkas/{dokumen}/pratinjau', [\App\Http\Controllers\Verifikator\BerkasController::class, 'pratinjau'])
        ->name('verifikator.berkas.pratinjau');
    Route::get('/verifikator/berkas/{dokumen}/unduh', [\App\Http\Controllers\Verifikator\BerkasController::class, 'unduh'])
        ->name('verifikator.berkas.unduh');


    // -----------------------------------------------------------------
    // ROLE: INOVATOR
    // -----------------------------------------------------------------
    Route::middleware(['role:Inovator'])->prefix('inovator')->name('inovator.')->group(function () {

        // CRUD Inovasi (Tahap 3)
        Route::post('inovasi/{inovasi}/ajukan-hapus', [\App\Http\Controllers\Inovator\InovasiController::class, 'ajukanHapus'])
            ->name('inovasi.ajukan-hapus');
        Route::resource('inovasi', \App\Http\Controllers\Inovator\InovasiController::class);

        // Klaim Indikator (Tahap 4)
        Route::get('/inovasi/{inovasi}/klaim/{indikator}', [\App\Http\Controllers\Inovator\DokumenEvidenController::class, 'klaim'])
            ->name('inovasi.klaim');
            
        Route::post('/inovasi/{inovasi}/klaim/{indikator}/simpan', [\App\Http\Controllers\Inovator\DokumenEvidenController::class, 'simpanKlaim'])
            ->name('inovasi.klaim.simpan');

        Route::post('/klaim/{klaim}/kirim', [\App\Http\Controllers\Inovator\DokumenEvidenController::class, 'kirimKlaim'])
            ->name('klaim.kirim');

        Route::post('/inovasi/{inovasi}/kirim-semua-klaim', [\App\Http\Controllers\Inovator\DokumenEvidenController::class, 'kirimSemuaKlaim'])
            ->name('inovasi.kirim-semua-klaim');

        Route::post('/klaim/{klaim}/pindah-slot', [\App\Http\Controllers\Inovator\DokumenEvidenController::class, 'pindahSlot'])
            ->name('klaim.pindah-slot');
        Route::post('/klaim/{klaim}/slot-tambahan', [\App\Http\Controllers\Inovator\DokumenEvidenController::class, 'slotTambahan'])
            ->name('klaim.slot-tambahan');
        Route::post('/klaim/{klaim}/atur-slot-berkas', [\App\Http\Controllers\Inovator\DokumenEvidenController::class, 'aturSlotBerkas'])
            ->name('klaim.atur-slot-berkas');
            
        // Impor Laporan BSKDN
        Route::get('/inovasi/{inovasi}/impor', [\App\Http\Controllers\Inovator\ImporLaporanController::class, 'create'])
            ->name('inovasi.impor.create');
        Route::post('/inovasi/{inovasi}/impor', [\App\Http\Controllers\Inovator\ImporLaporanController::class, 'store'])
            ->name('inovasi.impor.store');
        Route::get('/impor-laporan/{imporLaporan}/konfirmasi', [\App\Http\Controllers\Inovator\ImporLaporanController::class, 'konfirmasi'])
            ->name('impor-laporan.konfirmasi');
        Route::post('/impor-laporan/{imporLaporan}/proses', [\App\Http\Controllers\Inovator\ImporLaporanController::class, 'proses'])
            ->name('impor-laporan.proses');
        Route::get('/impor-laporan/{imporLaporan}', [\App\Http\Controllers\Inovator\ImporLaporanController::class, 'show'])
            ->name('impor-laporan.show');
        Route::delete('/impor-laporan/{imporLaporan}', [\App\Http\Controllers\Inovator\ImporLaporanController::class, 'destroy'])
            ->name('impor-laporan.destroy');
        Route::post('/impor-laporan/{imporLaporan}/retry-bukti/{imporBukti?}', [\App\Http\Controllers\Inovator\ImporLaporanController::class, 'retryBukti'])
            ->name('impor-laporan.retry-bukti');

            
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
    // Lihat klaim, dokumen, hasil screening, dan riwayat: Verifikator dan Admin (SRS Tabel 21: Admin
    // melihat seluruh dokumen dan skor/alasan AI, tetapi tidak menetapkan keputusan akhir).
    Route::middleware(['role:Verifikator|Admin'])->prefix('verifikator')->name('verifikator.')->group(function () {
        // Antrian Klaim (SKPL-08 / UC-07)
        Route::get('/klaim', [\App\Http\Controllers\Verifikator\KlaimVerifikasiController::class, 'index'])
            ->name('klaim.index');

        Route::get('/klaim/{klaim}', [\App\Http\Controllers\Verifikator\KlaimVerifikasiController::class, 'show'])
            ->name('klaim.show');

        // Klaim per inovasi
        Route::get('/inovasi/{inovasi}', [\App\Http\Controllers\Verifikator\KlaimVerifikasiController::class, 'inovasi'])
            ->name('inovasi.show');
        Route::get('/inovasi/{inovasi}/status-screening', [\App\Http\Controllers\Verifikator\KlaimVerifikasiController::class, 'statusScreening'])
            ->name('inovasi.status-screening');

        // Riwayat Keputusan (readonly)
        Route::get('/riwayat', [\App\Http\Controllers\Verifikator\RiwayatController::class, 'index'])
            ->name('riwayat.index');
    });

    Route::middleware(['role:Verifikator'])->prefix('verifikator')->name('verifikator.')->group(function () {

        // Keputusan akhir (UC-07) dan jalankan ulang screening: hanya Verifikator.
        Route::post('/klaim/{klaim}/putuskan', [\App\Http\Controllers\Verifikator\KlaimVerifikasiController::class, 'putuskan'])
            ->name('klaim.putuskan');
        Route::post('/inovasi/{inovasi}/screening', [\App\Http\Controllers\Verifikator\KlaimVerifikasiController::class, 'jalankanScreening'])
            ->name('inovasi.screening');

        // Laporan & Rekapitulasi (SKPL-13 / UC-11)
        Route::get('/laporan', [\App\Http\Controllers\Verifikator\LaporanController::class, 'index'])
            ->name('laporan.index');
        Route::get('/laporan/excel', [\App\Http\Controllers\Verifikator\LaporanController::class, 'excel'])
            ->name('laporan.excel');
        Route::get('/laporan/cetak', [\App\Http\Controllers\Verifikator\LaporanController::class, 'cetak'])
            ->name('laporan.cetak');

        // Pengajuan Hapus Inovasi
        Route::get('/pengajuan-hapus', [\App\Http\Controllers\Verifikator\PengajuanHapusController::class, 'index'])
            ->name('pengajuan-hapus.index');
        Route::post('/pengajuan-hapus/{inovasi}/putuskan', [\App\Http\Controllers\Verifikator\PengajuanHapusController::class, 'putuskan'])
            ->name('pengajuan-hapus.putuskan');

        // Redirect: /verifikator/validasi (legacy placeholder) → klaim.index
        Route::get('/validasi', fn() => redirect()->route('verifikator.klaim.index'))
            ->name('validasi');
    });


    // -----------------------------------------------------------------
    // ROLE: ADMIN
    // -----------------------------------------------------------------
    Route::middleware(['role:Admin'])->prefix('admin')->name('admin.')->group(function () {

        // Hub Master Data
        Route::get('/master-data', [\App\Http\Controllers\Admin\MasterDataController::class, 'index'])
            ->name('master-data');

        // Kelola Akun Pengguna
        Route::get('/kelola-akun', [\App\Http\Controllers\Admin\AkunController::class, 'index'])
            ->name('kelola-akun');
        Route::get('/akun/create', [\App\Http\Controllers\Admin\AkunController::class, 'create'])
            ->name('akun.create');
        Route::post('/akun', [\App\Http\Controllers\Admin\AkunController::class, 'store'])
            ->name('akun.store');
        Route::get('/akun/{akun}/edit', [\App\Http\Controllers\Admin\AkunController::class, 'edit'])
            ->name('akun.edit');
        Route::put('/akun/{akun}', [\App\Http\Controllers\Admin\AkunController::class, 'update'])
            ->name('akun.update');
        Route::delete('/akun/{akun}', [\App\Http\Controllers\Admin\AkunController::class, 'destroy'])
            ->name('akun.destroy');
        Route::patch('/akun/{akun}/toggle-status', [\App\Http\Controllers\Admin\AkunController::class, 'toggleStatus'])
            ->name('akun.toggle-status');
        Route::patch('/akun/{akun}/reset-password', [\App\Http\Controllers\Admin\AkunController::class, 'resetPassword'])
            ->name('akun.reset-password');

        // Kelola OPD
        Route::resource('opd', \App\Http\Controllers\Admin\OpdController::class)->except(['show']);

        // Kelola Indikator & Parameter
        Route::resource('indikator', \App\Http\Controllers\Admin\IndikatorController::class);
        Route::post('/indikator/{indikator}/parameter', [\App\Http\Controllers\Admin\IndikatorController::class, 'storeParameter'])
            ->name('indikator.parameter.store');
        Route::put('/indikator/{indikator}/parameter/{parameter}', [\App\Http\Controllers\Admin\IndikatorController::class, 'updateParameter'])
            ->name('indikator.parameter.update');
        Route::delete('/indikator/{indikator}/parameter/{parameter}', [\App\Http\Controllers\Admin\IndikatorController::class, 'destroyParameter'])
            ->name('indikator.parameter.destroy');

        // Log Audit
        Route::get('/log-audit', [\App\Http\Controllers\Admin\LogAuditController::class, 'index'])
            ->name('log-audit.index');

        // Token API mitra dan ekspor hasil verifikasi (UC-13)
        Route::get('/api-token', [\App\Http\Controllers\Admin\TokenApiController::class, 'index'])
            ->name('api-token.index');
        Route::post('/api-token', [\App\Http\Controllers\Admin\TokenApiController::class, 'store'])
            ->name('api-token.store');
        Route::delete('/api-token/{apiToken}', [\App\Http\Controllers\Admin\TokenApiController::class, 'destroy'])
            ->name('api-token.destroy');
        Route::get('/ekspor-hasil-verifikasi', [\App\Http\Controllers\Admin\TokenApiController::class, 'ekspor'])
            ->name('ekspor-hasil');

        // Statistik kalibrasi (UC-14)
        Route::get('/kalibrasi', [\App\Http\Controllers\Admin\KalibrasiController::class, 'index'])
            ->name('kalibrasi.index');

        // Laporan & Rekapitulasi (UC-11: aktor Verifikator dan Admin)
        Route::get('/laporan', [\App\Http\Controllers\Verifikator\LaporanController::class, 'index'])
            ->name('laporan.index');
        Route::get('/laporan/excel', [\App\Http\Controllers\Verifikator\LaporanController::class, 'excel'])
            ->name('laporan.excel');
        Route::get('/laporan/cetak', [\App\Http\Controllers\Verifikator\LaporanController::class, 'cetak'])
            ->name('laporan.cetak');
    });
});
