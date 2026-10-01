<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Models\DokumenEviden;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        if ($user->hasRole('Inovator')) {
            $inovasis = Inovasi::where('id_pengguna', $user->id)->get();
            $inovasiIds = $inovasis->pluck('id');
            
            $klaims = KlaimIndikator::with(['parameter.indikator', 'inovasi', 'keputusanTerbaru'])
                ->whereIn('id_inovasi', $inovasiIds)
                ->get();
                
            $countSedangDiperiksa = $klaims->where('status_klaim', 'Dalam Verifikasi')->count();
            $countSesuai = $klaims->where('status_klaim', 'Sesuai')->count();
            $countTidakSesuai = $klaims->where('status_klaim', 'Tidak Sesuai')->count();
            $countPerluRevisi = $klaims->where('status_klaim', 'Perlu Revisi')->count();
            
            // Panel Perlu Tindakan
            $perluTindakan = $klaims->whereIn('status_klaim', ['Perlu Revisi', 'Menunggu Eviden'])->sortByDesc('updated_at');
            
            // Inovasi Saya (Max 5)
            $recentInovasis = Inovasi::with(['klaimIndikators.parameter.indikator'])
                ->where('id_pengguna', $user->id)
                ->orderBy('updated_at', 'desc')
                ->take(5)
                ->get();
                
            // Dokumen Terbaru (Max 5)
            $dokumenTerbaru = DokumenEviden::with(['klaim.inovasi', 'klaim.parameter.indikator'])
                ->whereHas('klaim', function ($q) use ($inovasiIds) {
                    $q->whereIn('id_inovasi', $inovasiIds);
                })
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get();
                
            return view('dashboard.index', compact(
                'countSedangDiperiksa', 'countSesuai', 'countTidakSesuai', 'countPerluRevisi',
                'perluTindakan', 'recentInovasis', 'dokumenTerbaru', 'inovasis'
            ));
        }
        
        return view('dashboard.index');
    }
}
