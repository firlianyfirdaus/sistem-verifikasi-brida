<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Indikator;
use App\Models\Opd;
use App\Models\User;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    /**
     * Halaman hub Master Data — ringkasan jumlah entitas master.
     */
    public function index(): View
    {
        $statistik = [
            'opd'        => Opd::count(),
            'indikator'  => Indikator::count(),
            'pengguna'   => User::count(),
            'tahunData'  => Indikator::distinct()->count('tahun_berlaku'),
        ];

        return view('admin.master-data.index', compact('statistik'));
    }
}
