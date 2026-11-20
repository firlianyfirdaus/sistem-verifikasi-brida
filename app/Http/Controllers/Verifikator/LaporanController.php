<?php

namespace App\Http\Controllers\Verifikator;

use App\Http\Controllers\Controller;
use App\Models\KlaimIndikator;
use App\Models\Indikator;
use App\Models\Opd;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    /**
     * Rekapitulasi & Laporan Hasil Verifikasi (SKPL-13 / UC-11)
     * CATATAN: Tidak menghitung skor IID — itu kewenangan BRIDA/Kemendagri (SRS UC-11)
     */
    public function index(Request $request)
    {
        $tahun = $request->get('tahun', now()->year);
        $bulan = $request->get('bulan', null);

        // Statistik per status (semua klaim yg sudah pernah diputuskan)
        $statPerStatus = KlaimIndikator::selectRaw('status_klaim, count(*) as total')
            ->whereIn('status_klaim', ['Sesuai', 'Tidak Sesuai', 'Perlu Revisi', 'Dalam Verifikasi'])
            ->groupBy('status_klaim')
            ->pluck('total', 'status_klaim');

        // Per indikator
        $statPerIndikator = Indikator::with(['klaimIndikators', 'parameters.klaimIndikators'])
            ->orderBy('nomor_urut')
            ->get()
            ->map(function ($ind) {
                $klaims = $ind->klaimIndikators->merge($ind->parameters->flatMap->klaimIndikators)->unique('id');
                return [
                    'nomor'    => $ind->nomor_urut,
                    'nama'     => $ind->nama,
                    'bobot'    => $ind->bobot,
                    'wajib'    => $ind->wajib,
                    'total'    => $klaims->count(),
                    'sesuai'   => $klaims->where('status_klaim', 'Sesuai')->count(),
                    'revisi'   => $klaims->where('status_klaim', 'Perlu Revisi')->count(),
                    'antrian'  => $klaims->where('status_klaim', 'Dalam Verifikasi')->count(),
                ];
            });

        // Per OPD
        $statPerOpd = Opd::withCount([
            'inovasis as total_inovasi',
        ])->orderBy('nama_opd')->get();

        // Progress verifikasi periode berjalan
        $totalKlaim = KlaimIndikator::whereIn('status_klaim', ['Dalam Verifikasi', 'Sesuai', 'Tidak Sesuai', 'Perlu Revisi'])->count();
        $totalSelesai = KlaimIndikator::whereIn('status_klaim', ['Sesuai', 'Tidak Sesuai'])->count();

        return view('verifikator.laporan.index', compact(
            'statPerStatus', 'statPerIndikator', 'statPerOpd',
            'totalKlaim', 'totalSelesai', 'tahun', 'bulan'
        ));
    }
}
