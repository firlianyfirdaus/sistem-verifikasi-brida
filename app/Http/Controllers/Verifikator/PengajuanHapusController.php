<?php

namespace App\Http\Controllers\Verifikator;

use App\Http\Controllers\Controller;
use App\Models\Inovasi;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\LogAudit;
use Illuminate\Support\Facades\Auth;

class PengajuanHapusController extends Controller
{
    public function index()
    {
        $inovasis = Inovasi::with(['opd', 'klaimIndikators'])
            ->whereNotNull('status_pengajuan_hapus')
            ->orderByRaw("CASE WHEN status_pengajuan_hapus = 'menunggu' THEN 1 WHEN status_pengajuan_hapus = 'ditolak' THEN 2 ELSE 3 END")
            ->orderBy('updated_at', 'desc')
            ->get();

        return view('verifikator.pengajuan-hapus.index', compact('inovasis'));
    }

    public function putuskan(Request $request, Inovasi $inovasi)
    {
        $request->validate([
            'keputusan' => 'required|in:setuju,tolak',
            'pesan_penolakan' => 'nullable|required_if:keputusan,tolak|string|max:1000'
        ]);

        if ($request->keputusan === 'tolak') {
            $inovasi->update([
                'status_pengajuan_hapus' => 'ditolak',
                'pesan_penolakan_hapus' => $request->pesan_penolakan
            ]);

            Notifikasi::create([
                'id_pengguna' => $inovasi->id_pengguna,
                'isi' => "Verifikator MENOLAK pengajuan penghapusan inovasi {$inovasi->nama_inovasi}. Alasan: {$request->pesan_penolakan}"
            ]);

            return back()->with('success', 'Pengajuan penghapusan berhasil ditolak.');
        }

        // Jika disetujui, maka HAPUS PERMANEN
        try {
            DB::beginTransaction();

            $klaims = \App\Models\KlaimIndikator::where('id_inovasi', $inovasi->id)->get();
            
            $dokumens = \App\Models\DokumenEviden::whereHas('klaim', function ($q) use ($inovasi) {
                $q->where('id_inovasi', $inovasi->id);
            })->get();
            $dokumenIds = $dokumens->pluck('id');
            $paths = $dokumens->where('mime_type', '!=', 'link')->pluck('path_penyimpanan')->filter()->unique();

            $impors = \App\Models\ImporLaporan::where('id_inovasi', $inovasi->id)->get();
            $imporIds = $impors->pluck('id');

            // Tandai batal impor yang sedang jalan 
            \App\Models\ImporLaporan::whereIn('id', $imporIds)
                ->whereIn('status', ['memproses', 'mengunduh'])
                ->update(['status' => 'dibatalkan']);
                
            $imporBaris = \App\Models\ImporBaris::whereIn('id_impor', $imporIds)->get();
            $imporBarisIds = $imporBaris->pluck('id');

            // Hapus Impor Bukti (dan Lognya)
            $imporBuktis = \App\Models\ImporBukti::whereIn('id_impor_baris', $imporBarisIds)->get();
            $imporBuktiIds = $imporBuktis->pluck('id');
            \App\Models\LogAudit::where('entitas', 'ImporBukti')->whereIn('id_entitas', $imporBuktiIds)->delete();
            \App\Models\ImporBukti::whereIn('id', $imporBuktiIds)->delete();

            // Hapus Dokumen Eviden
            \App\Models\DokumenEviden::whereIn('id', $dokumenIds)->delete();

            // Hapus Impor Baris & Laporan
            \App\Models\ImporBaris::whereIn('id', $imporBarisIds)->delete();
            \App\Models\ImporLaporan::whereIn('id', $imporIds)->delete();

            // Hapus Klaim dan lognya
            \App\Models\LogAudit::where('entitas', 'KlaimIndikator')->whereIn('id_entitas', $klaims->pluck('id'))->delete();
            \App\Models\KlaimIndikator::whereIn('id', $klaims->pluck('id'))->delete();

            // Hapus Notifikasi terkait klaim dari inovasi ini
            \App\Models\Notifikasi::whereIn('id_klaim', $klaims->pluck('id'))->delete();

            // Hapus log inovasi lama
            \App\Models\LogAudit::where('entitas', 'Inovasi')->where('id_entitas', $inovasi->id)->delete();

            $nomor_registrasi = $inovasi->nomor_registrasi;
            
            // Hapus Inovasi
            $inovasi->delete();

            // Log Hapus
            LogAudit::catat(
                entitas: 'Inovasi',
                idEntitas: 0,
                aksi: 'hapus_inovasi_disetujui',
                idAktor: Auth::id(),
                metadata: [
                    'nomor_registrasi' => $nomor_registrasi,
                ]
            );

            // Kirim Notif (inovasi sudah tidak ada di db)
            Notifikasi::create([
                'id_pengguna' => $inovasi->id_pengguna,
                'isi' => "Verifikator telah menyetujui penghapusan inovasi {$inovasi->nama_inovasi} ({$nomor_registrasi})."
            ]);

            DB::commit();

            // Hapus berkas fisik
            foreach ($paths as $path) {
                $digunakanLain = \App\Models\DokumenEviden::where('path_penyimpanan', $path)->exists();
                if (!$digunakanLain && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            return back()->with('success', "Inovasi {$nomor_registrasi} berhasil dihapus permanen.");

        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus inovasi: ' . $e->getMessage());
        }
    }
}
