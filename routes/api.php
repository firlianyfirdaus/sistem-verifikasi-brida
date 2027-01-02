<?php

use App\Http\Controllers\Api\MitraController;
use App\Http\Middleware\TokenApiMitra;
use Illuminate\Support\Facades\Route;

/*
| API baca-saja untuk sistem mitra (SRS UC-13). Dokumentasi: docs/API.md.
| Semua rute memerlukan token Bearer yang diterbitkan Admin (menu Token API).
*/
Route::prefix('v1')->middleware(TokenApiMitra::class)->group(function () {
    Route::get('/status', [MitraController::class, 'status'])->name('api.v1.status');
    Route::get('/hasil-verifikasi', [MitraController::class, 'hasilVerifikasi'])->name('api.v1.hasil-verifikasi');
    Route::get('/rekap', [MitraController::class, 'rekap'])->name('api.v1.rekap');
});
