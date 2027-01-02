<?php

namespace App\Http\Controllers\Verifikator;

use App\Http\Controllers\Controller;
use App\Models\KlaimIndikator;
use App\Models\KeputusanVerifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RiwayatController extends Controller
{
    /**
     * Riwayat keputusan yang dibuat verifikator yang sedang login (append-only, readonly)
     */
    public function index(Request $request)
    {
        $query = KeputusanVerifikasi::with([
                'klaim.inovasi',
                'klaim.indikator',
                'klaim.parameter.indikator',
            ])
            // Admin melihat seluruh riwayat keputusan; verifikator hanya keputusannya sendiri.
            ->when(! Auth::user()->hasRole('Admin'), fn ($q) => $q->where('id_verifikator', Auth::id()));

        // Filter Keputusan
        if ($request->filled('keputusan') && $request->keputusan !== 'semua') {
            $query->where('keputusan', $request->keputusan);
        }

        // Filter Periode (bulan-tahun)
        if ($request->filled('bulan')) {
            $query->whereMonth('waktu_keputusan', $request->bulan);
        }
        if ($request->filled('tahun')) {
            $query->whereYear('waktu_keputusan', $request->tahun);
        }

        // Filter OPD
        if ($request->filled('opd')) {
            $query->whereHas('klaim.inovasi', fn($q) => $q->where('id_opd', $request->opd));
        }

        $riwayats = $query->orderBy('waktu_keputusan', 'desc')->paginate(20)->withQueryString();

        // Statistik singkat bulan berjalan
        $bulanIni = now()->month;
        $tahunIni = now()->year;
        $statsBulanIni = KeputusanVerifikasi::when(! Auth::user()->hasRole('Admin'), fn ($q) => $q->where('id_verifikator', Auth::id()))
            ->whereMonth('waktu_keputusan', $bulanIni)
            ->whereYear('waktu_keputusan', $tahunIni)
            ->selectRaw('keputusan, count(*) as total')
            ->groupBy('keputusan')
            ->pluck('total', 'keputusan');

        $opds = \App\Models\Opd::orderBy('nama_opd')->get();

        return view('verifikator.riwayat.index', compact('riwayats', 'statsBulanIni', 'opds'));
    }
}
