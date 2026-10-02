<?php

namespace App\Http\Controllers\Inovator;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotifikasiController extends Controller
{
    /**
     * Tampilkan semua notifikasi milik pengguna yang sedang login.
     */
    public function index()
    {
        $notifikasis = Notifikasi::where('id_pengguna', Auth::id())
            ->orderBy('waktu', 'desc')
            ->paginate(15);
            
        return view('inovator.notifikasi.index', compact('notifikasis'));
    }

    /**
     * Tandai sebuah notifikasi telah dibaca.
     */
    public function markAsRead(Notifikasi $notifikasi)
    {
        // Pastikan hanya pemilik notifikasi yang bisa menandainya
        if ($notifikasi->id_pengguna !== Auth::id()) {
            abort(403);
        }

        $notifikasi->update(['sudah_dibaca' => true]);

        return redirect()->back();
    }

    /**
     * Tandai semua notifikasi telah dibaca.
     */
    public function markAllAsRead()
    {
        Notifikasi::where('id_pengguna', Auth::id())
            ->where('sudah_dibaca', false)
            ->update(['sudah_dibaca' => true]);

        return redirect()->back();
    }
}
