<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\KalibrasiService;
use App\Services\RekapVerifikasiService;
use Illuminate\Http\Request;

/**
 * Statistik kalibrasi (SRS UC-14) untuk Admin: seberapa sering keputusan verifikator sama dengan usulan
 * screening otomatis, per indikator. Halaman ini hanya menampilkan data; perubahan aturan tetap lewat kode
 * yang diuji.
 */
class KalibrasiController extends Controller
{
    public function index(Request $request, KalibrasiService $kalibrasi, RekapVerifikasiService $rekap)
    {
        $valid = $request->validate(['tahun' => ['nullable', 'integer', 'min:2000', 'max:2099']]);
        $tahun = isset($valid['tahun']) ? (int) $valid['tahun'] : null;

        return view('admin.kalibrasi.index', [
            'data' => $kalibrasi->susun($tahun),
            'daftarTahun' => $rekap->daftarTahun(),
        ]);
    }
}
