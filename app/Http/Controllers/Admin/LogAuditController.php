<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogAuditController extends Controller
{
    /**
     * Daftar log audit dengan filter entitas, aksi, dan pencarian.
     */
    public function index(Request $request): View
    {
        $query = LogAudit::with('aktor')->orderByDesc('waktu');

        if ($request->filled('entitas')) {
            $query->where('entitas', $request->string('entitas'));
        }

        if ($request->filled('aksi')) {
            $query->where('aksi', 'like', '%' . $request->string('aksi') . '%');
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('waktu', $request->date('tanggal'));
        }

        $logs = $query->paginate(25)->withQueryString();

        $daftarEntitas = LogAudit::select('entitas')->distinct()->orderBy('entitas')->pluck('entitas');

        return view('admin.log-audit.index', compact('logs', 'daftarEntitas'));
    }
}
