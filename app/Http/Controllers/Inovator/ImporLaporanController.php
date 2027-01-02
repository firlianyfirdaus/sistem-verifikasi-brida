<?php

namespace App\Http\Controllers\Inovator;

use App\Http\Controllers\Controller;
use App\Models\Inovasi;
use App\Models\ImporLaporan;
use App\Models\ImporBaris;
use App\Models\ImporBukti;
use App\Models\LogAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use App\Services\KlaimService;
use App\Services\PemetaanIndikatorService;
use App\Services\DeteksiBintangService;
use App\Support\NamaPemda;

class ImporLaporanController extends Controller
{
    protected PemetaanIndikatorService $pemetaanService;
    protected DeteksiBintangService $bintangService;

    public function __construct(PemetaanIndikatorService $pemetaanService, DeteksiBintangService $bintangService)
    {
        $this->pemetaanService = $pemetaanService;
        $this->bintangService = $bintangService;
    }

    protected function disk()
    {
        return Storage::disk(config('impor_laporan.disk_laporan', 'local'));
    }

    /** Hapus berkas laporan privat (setelah selesai/gagal/kedaluwarsa). */
    protected function hapusBerkasLaporan(ImporLaporan $impor): void
    {
        if ($impor->path_privat && $this->disk()->exists($impor->path_privat)) {
            $this->disk()->delete($impor->path_privat);
        }
    }

    public function create(Inovasi $inovasi)
    {
        Gate::authorize('impor-inovasi', $inovasi);

        return view('inovator.inovasi.impor.create', compact('inovasi'));
    }

    public function store(Request $request, Inovasi $inovasi)
    {
        Gate::authorize('impor-inovasi', $inovasi);

        $request->validate([
            'laporan_pdf' => 'required|file|mimes:pdf|max:' . (config('impor_laporan.laporan_maks_mb', 25) * 1024),
        ]);

        $file = $request->file('laporan_pdf');

        // Laporan TIDAK dipercaya: pastikan isinya benar-benar PDF (bukan .exe berekstensi .pdf).
        $kepala = (string) file_get_contents($file->getRealPath(), false, null, 0, 5);
        if ($kepala !== '%PDF-') {
            return back()->withErrors(['laporan_pdf' => 'Berkas bukan PDF yang valid.']);
        }

        $namaBerkas = $file->getClientOriginalName();

        // Simpan di disk PRIVAT; tidak pernah disajikan lewat URL publik.
        $path = $this->disk()->putFile(config('impor_laporan.direktori_laporan', 'impor_laporan_privat'), $file);
        $hash = hash_file('sha256', $this->disk()->path($path));

        $impor = ImporLaporan::create([
            'id_inovasi' => $inovasi->id,
            'id_pengguna' => auth()->id(),
            'nama_berkas' => $namaBerkas,
            'path_privat' => $path,
            'hash_sha256' => $hash,
            // 'membaca' = parser sedang berjalan; dikenali oleh ImporLaporan::sedangBerjalan().
            'status' => 'membaca',
        ]);

        $scriptPath = base_path('scripts/impor_laporan/parse_laporan.py');
        $pdfPath = $this->disk()->path($path);

        $process = new Process(
            [config('impor_laporan.python_bin', 'python'), $scriptPath, $pdfPath],
            null,
            array_filter(['PYTHON_USER_SITE' => config('impor_laporan.python_user_site')])
        );
        $process->setTimeout(config('impor_laporan.parser_timeout', 120));

        try {
            $process->mustRun();
        } catch (ProcessFailedException $e) {
            $errorMsg = $process->getErrorOutput() ?: $process->getOutput();
            $impor->update([
                'status' => 'gagal',
                'pesan_galat' => $errorMsg ?: $e->getMessage(),
            ]);
            $this->hapusBerkasLaporan($impor);
            Log::error("Parser Python Error: " . $errorMsg . " | " . $e->getMessage());
            return back()->with('error', 'Gagal memproses PDF. Pesan: ' . ($errorMsg ?: $e->getMessage()));
        }

        $data = json_decode($process->getOutput(), true);

        if (!$data || !isset($data['baris'])) {
            $impor->update([
                'status' => 'gagal',
                'pesan_galat' => 'Format JSON tidak valid dari parser.',
            ]);
            $this->hapusBerkasLaporan($impor);
            return back()->with('error', 'Format output parser tidak valid.');
        }

        $nomorLaporan = $data['header']['nomor_registrasi'] ?? null;
        $pemdaLaporan = $data['header']['pemda'] ?? null;

        // Pemda pemilik inovasi: isi hanya bila masih kosong (dipakai aturan replikasi).
        if (!empty($pemdaLaporan) && empty($inovasi->pemda)) {
            $inovasi->update(['pemda' => $pemdaLaporan]);
        }

        // Jenis inovasi (Digital/Non Digital): isi hanya bila masih kosong (dipakai aturan Kemanfaatan
        // dan Layanan Terintegrasi); inovator tetap dapat mengubahnya di profil.
        $jenisLaporan = Inovasi::normalJenis($data['header']['jenis'] ?? null);
        if ($jenisLaporan && empty($inovasi->jenis_inovasi)) {
            $inovasi->update(['jenis_inovasi' => $jenisLaporan]);
        }

        // Nomor registrasi resmi: isi HANYA bila masih kosong. Bila berbeda, tanya di layar konfirmasi.
        if (!empty($nomorLaporan) && empty($inovasi->nomor_registrasi_bskdn)) {
            $inovasi->update(['nomor_registrasi_bskdn' => $nomorLaporan]);
        }

        $impor->update([
            'nomor_registrasi_laporan' => $nomorLaporan,
            'nama_inovasi_laporan' => $data['header']['nama_inovasi'] ?? null,
            'tahapan_laporan' => $data['header']['tahapan'] ?? null,
            'jenis_inovasi_laporan' => $jenisLaporan,
            'tahun_laporan' => $data['header']['tahun'] ?? null,
            'pemda_laporan' => $pemdaLaporan,
        ]);

        foreach ($data['baris'] as $barisData) {
            $namaIndikator = $barisData['nama'] ?? '';
            $informasi = $barisData['informasi'] ?? '';
            $teksTanpaTautan = $barisData['teks_tanpa_tautan'] ?? '';
            $nomorBaris = $barisData['nomor'] ?? 0;

            $pemetaan = $this->pemetaanService->petakan($namaIndikator);
            $nomorUrut = $pemetaan ? $pemetaan['nomor_urut'] : null;
            $varian = $pemetaan && isset($pemetaan['varian']) ? $pemetaan['varian'] : null;

            $statusPemetaan = $pemetaan['status'] ?? 'tidak_dapat_dipetakan';
            if (strtolower(trim($teksTanpaTautan)) === 'tidak tersedia' || strtolower(trim($informasi)) === 'tidak tersedia') {
                $statusPemetaan = 'tidak_tersedia';
            }

            $bintang = null;
            if ($nomorUrut && $statusPemetaan !== 'tidak_tersedia') {
                $hasilDeteksi = $this->bintangService->deteksi($informasi, $nomorUrut, $inovasi->tahun_ukur);
                $bintang = $hasilDeteksi['bintang'];
                if ($hasilDeteksi['status'] === 'perlu_konfirmasi' && $statusPemetaan === 'otomatis') {
                    $statusPemetaan = 'perlu_konfirmasi';
                }
            }

            $indikatorId = $nomorUrut ? \App\Models\Indikator::where('nomor_urut', $nomorUrut)->value('id') : null;

            $baris = ImporBaris::create([
                'id_impor' => $impor->id,
                'nomor_baris' => $nomorBaris,
                'nama_indikator_laporan' => $namaIndikator,
                'id_indikator_terpetakan' => $indikatorId,
                'bintang_terdeteksi' => $bintang,
                'varian_terdeteksi' => $varian,
                'teks_informasi' => $informasi,
                'status_pemetaan' => $statusPemetaan,
                'dikonfirmasi' => false,
            ]);

            if (isset($barisData['bukti']) && is_array($barisData['bukti'])) {
                foreach ($barisData['bukti'] as $bukti) {
                    $label = $bukti['label'] ?? 'Bukti';
                    $tahunDiklaim = null;
                    if (preg_match('/\b(20[0-2][0-9])\b/', $label, $matches)) {
                        $tahunDiklaim = $matches[1];
                    }

                    ImporBukti::create([
                        'id_impor_baris' => $baris->id,
                        'label_bukti' => $label,
                        'url_bukti' => $bukti['url'] ?? null,
                        'halaman' => $bukti['halaman'] ?? 1,
                        'tahun_diklaim' => $tahunDiklaim,
                        'status_unduh' => 'menunggu',
                    ]);
                }
            }
        }

        $impor->update(['status' => 'menunggu_konfirmasi']);

        return redirect()->route('inovator.impor-laporan.konfirmasi', $impor->id)
            ->with('success', 'PDF berhasil diproses, silakan konfirmasi hasil ekstraksi.');
    }

    public function konfirmasi(ImporLaporan $imporLaporan)
    {
        Gate::authorize('view', $imporLaporan);

        if ($imporLaporan->status !== 'menunggu_konfirmasi') {
            return redirect()->route('inovator.inovasi.show', $imporLaporan->id_inovasi)
                ->with('error', 'Laporan ini sudah diproses, gagal, atau kedaluwarsa.');
        }

        $imporLaporan->load(['barises.buktis', 'inovasi']);
        $indikators = \App\Models\Indikator::all()->keyBy('nomor_urut');

        $klaimSelesai = \App\Models\KlaimIndikator::where('id_inovasi', $imporLaporan->id_inovasi)
            ->whereIn('status_klaim', ['Dalam Verifikasi', 'Sesuai', 'Tidak Sesuai'])
            ->with(['indikator', 'parameter.indikator'])
            ->get();

        $indikatorSelesaiNomorUrut = $klaimSelesai->map(function ($klaim) {
            $ind = $klaim->indikator ?? $klaim->parameter?->indikator;
            return $ind?->nomor_urut;
        })->filter()->toArray();

        // Nomor registrasi dari laporan berbeda dengan yang tersimpan -> minta persetujuan eksplisit.
        $nomorLaporan = trim((string) $imporLaporan->nomor_registrasi_laporan);
        $nomorTersimpan = trim((string) $imporLaporan->inovasi->nomor_registrasi_bskdn);
        $nomorBerbeda = $nomorLaporan !== '' && $nomorTersimpan !== '' && strcasecmp($nomorLaporan, $nomorTersimpan) !== 0;

        // Laporan dari pemda lain (mis. inovasi yang direplikasi): beri tahu, jangan tolak.
        $pemdaLaporan = (string) ($imporLaporan->pemda_laporan ?? '');
        $pemdaAplikasi = (string) config('screening_aturan.pemda_asal');
        $pemdaBerbeda = $pemdaLaporan !== '' && ! NamaPemda::sama($pemdaLaporan, $pemdaAplikasi);

        // Tahun ukur menentukan T-0, T-1, T-2 seluruh aturan; beda dengan tahun IGA berjalan -> peringatan.
        $tahunUkur = (int) $imporLaporan->inovasi->tahun_ukur;
        $tahunIga = (int) config('screening_aturan.tahun_iga');
        $tahunUkurBerbeda = $tahunIga > 0 && $tahunUkur !== $tahunIga;

        $totalTautan = 0;
        foreach ($imporLaporan->barises as $baris) {
            if ($baris->status_pemetaan !== 'tidak_tersedia') {
                $totalTautan += $baris->buktis()->count();
            }
        }
        $maksTautan = config('impor_laporan.maks_tautan', 60);

        return view('inovator.inovasi.impor.konfirmasi', compact(
            'imporLaporan', 'indikators', 'indikatorSelesaiNomorUrut', 'nomorBerbeda', 'nomorLaporan', 'nomorTersimpan', 'pemdaBerbeda', 'pemdaLaporan', 'pemdaAplikasi', 'tahunUkurBerbeda', 'tahunUkur', 'tahunIga', 'totalTautan', 'maksTautan'
        ));
    }

    public function proses(Request $request, ImporLaporan $imporLaporan, KlaimService $klaimService)
    {
        Gate::authorize('view', $imporLaporan);

        $data = $request->validate([
            'baris' => 'required|array',
            'baris.*.id' => 'required|exists:impor_barises,id',
            'baris.*.pilih' => 'nullable|boolean',
            'baris.*.indikator_id_terpetakan' => 'nullable|string', // nomor_urut
            'baris.*.parameter_bintang_terpetakan' => 'nullable|integer|in:1,2,3',
            'baris.*.varian_terpetakan' => 'nullable|string',
            'ganti_nomor_registrasi' => 'nullable|boolean',
        ]);

        // Bintang klaim dipilih sendiri oleh inovator: setiap baris yang dicentang
        // dan sudah dipetakan wajib diisi bintangnya. Tidak ada pilihan otomatis.
        $belumDipilih = [];
        foreach ($data['baris'] as $barisData) {
            if (empty($barisData['pilih']) || empty($barisData['indikator_id_terpetakan'])) {
                continue;
            }
            $baris = ImporBaris::find($barisData['id']);
            if (! $baris || (int) $baris->id_impor !== (int) $imporLaporan->id || $baris->status_pemetaan === 'tidak_tersedia') {
                continue;
            }
            if (empty($barisData['parameter_bintang_terpetakan'])) {
                $belumDipilih[] = $baris->nama_indikator_laporan;
            }
        }
        if ($belumDipilih) {
            return back()->withInput()->withErrors([
                'bintang' => 'Pilih bintang klaim untuk setiap indikator yang dicentang. Belum dipilih: '.implode('; ', $belumDipilih).'.',
            ]);
        }

        // Atomik: hanya satu permintaan yang boleh memproses (cegah dispatch ganda).
        $diklaim = ImporLaporan::where('id', $imporLaporan->id)
            ->where('status', 'menunggu_konfirmasi')
            ->update(['status' => 'memproses']);

        if (! $diklaim) {
            return redirect()->route('inovator.inovasi.show', $imporLaporan->id_inovasi)
                ->with('error', 'Laporan ini sudah diproses atau tidak lagi menunggu konfirmasi.');
        }

        $delay = 0;
        $dilewati = 0;
        $totalTautan = 0;
        $maksTautan = config('impor_laporan.maks_tautan', 60);

        foreach ($data['baris'] as $barisData) {
            $baris = ImporBaris::find($barisData['id']);
            if (! $baris || (int) $baris->id_impor !== (int) $imporLaporan->id) {
                continue;
            }

            // Baris "Tidak Tersedia" tidak pernah membuat klaim.
            if ($baris->status_pemetaan === 'tidak_tersedia' || empty($barisData['pilih'])) {
                $baris->update(['dikonfirmasi' => false]);
                continue;
            }

            $indikatorId = null;
            if (! empty($barisData['indikator_id_terpetakan'])) {
                $indikatorId = \App\Models\Indikator::where('nomor_urut', $barisData['indikator_id_terpetakan'])->value('id');
            }

            // Catat bila pilihan inovator berbeda dengan hasil baca teks laporan (jejak audit).
            $bintangDibaca = $baris->bintang_terdeteksi;
            $bintangDipilih = $barisData['parameter_bintang_terpetakan'] ?? null;
            if ((string) $bintangDibaca !== (string) $bintangDipilih) {
                LogAudit::catat('ImporBaris', $baris->id, 'pilih_bintang_klaim', auth()->id(),
                    $bintangDibaca === null ? null : (string) $bintangDibaca,
                    $bintangDipilih === null ? null : (string) $bintangDipilih);
            }

            $baris->update([
                'id_indikator_terpetakan' => $indikatorId,
                'bintang_terdeteksi' => $bintangDipilih,
                'varian_terdeteksi' => $barisData['varian_terpetakan'] ?? null,
                'dikonfirmasi' => true,
            ]);

            // Buat KLAIM_INDIKATOR saat konfirmasi (sebelum unduhan).
            if (! $klaimService->dapatkanAtauBuatDariBaris($baris)) {
                $baris->update(['dikonfirmasi' => false]);
                $dilewati++;
                continue;
            }

            foreach ($baris->buktis as $bukti) {
                if ($totalTautan >= $maksTautan) {
                    $bukti->update(['status_unduh' => 'ditolak', 'pesan' => "Melebihi batas maksimal $maksTautan tautan per impor"]);
                    continue;
                }
                
                $totalTautan++;
                \App\Jobs\UnduhBuktiLaporanJob::dispatch($bukti->id)
                    ->onQueue(config('impor_laporan.antrean', 'default'))
                    ->delay(now()->addSeconds($delay));
                $delay += config('impor_laporan.jeda_antar_unduhan', 1);
            }
        }

        // Ganti nomor registrasi hanya dengan persetujuan eksplisit.
        if (! empty($data['ganti_nomor_registrasi']) && filled($imporLaporan->nomor_registrasi_laporan)) {
            $lama = $imporLaporan->inovasi->nomor_registrasi_bskdn;
            if (strcasecmp((string) $lama, (string) $imporLaporan->nomor_registrasi_laporan) !== 0) {
                $imporLaporan->inovasi->update(['nomor_registrasi_bskdn' => $imporLaporan->nomor_registrasi_laporan]);
                LogAudit::catat('Inovasi', $imporLaporan->id_inovasi, 'ganti_nomor_registrasi', auth()->id(), $lama, $imporLaporan->nomor_registrasi_laporan);
            }
        }

        $imporLaporan->update(['status' => 'selesai']);

        // Berkas laporan tidak diperlukan lagi.
        $this->hapusBerkasLaporan($imporLaporan);

        $pesan = 'Laporan berhasil diproses. Sistem akan mengunduh bukti secara latar belakang.';
        if ($dilewati > 0) {
            $pesan .= " {$dilewati} baris dilewati karena belum dapat dipetakan ke indikator.";
        }

        return redirect()->route('inovator.impor-laporan.show', $imporLaporan->id)
            ->with('success', $pesan);
    }

    public function show(ImporLaporan $imporLaporan)
    {
        Gate::authorize('view', $imporLaporan);

        $imporLaporan->load(['inovasi', 'barises.buktis' => function ($q) {
            $q->whereHas('baris', function ($q2) {
                $q2->whereNotNull('id_indikator_terpetakan')->where('dikonfirmasi', true);
            });
        }]);

        // Hitung total bukti dan yang sudah selesai (berhasil/gagal/ditolak/duplikat dll)
        $totalBukti = 0;
        $selesaiBukti = 0;
        $statusCounts = [
            'berhasil' => 0,
            'tautan_saja' => 0,
            'perlu_login' => 0,
            'duplikat' => 0,
            'gagal' => 0,
        ];
        $buktis = collect();

        foreach ($imporLaporan->barises as $baris) {
            if ($baris->dikonfirmasi && $baris->id_indikator_terpetakan) {
                foreach ($baris->buktis as $bukti) {
                    $totalBukti++;
                    if ($bukti->status_unduh !== 'menunggu' && $bukti->status_unduh !== 'mengunduh') {
                        $selesaiBukti++;
                        
                        if ($bukti->status_unduh === 'berhasil') {
                            $statusCounts['berhasil']++;
                        } elseif ($bukti->status_unduh === 'tautan_saja') {
                            $statusCounts['tautan_saja']++;
                        } elseif ($bukti->status_unduh === 'perlu_login') {
                            $statusCounts['perlu_login']++;
                        } elseif ($bukti->status_unduh === 'duplikat') {
                            $statusCounts['duplikat']++;
                        } elseif (in_array($bukti->status_unduh, ['gagal', 'ditolak', 'dibatalkan'])) {
                            $statusCounts['gagal']++;
                        } else {
                            $statusCounts['gagal']++;
                        }
                    }
                    $buktis->push($bukti);
                }
            }
        }

        return view('inovator.inovasi.impor.show', compact('imporLaporan', 'totalBukti', 'selesaiBukti', 'statusCounts', 'buktis'));
    }

    public function destroy(ImporLaporan $imporLaporan)
    {
        Gate::authorize('delete', $imporLaporan);

        $barisIds = $imporLaporan->barises()->pluck('id');
        $dokumens = \App\Models\DokumenEviden::whereIn('id_impor_baris', $barisIds)->get();
        $klaimIds = $dokumens->pluck('id_klaim')->unique();
        
        $klaimDikirim = \App\Models\KlaimIndikator::whereIn('id', $klaimIds)
            ->where(function ($q) {
                $q->where('status_klaim', '!=', 'Menunggu Eviden')
                  ->orWhereHas('keputusanVerifikasis');
            })
            ->exists();
            
        if ($klaimDikirim) {
            return redirect()->back()->with('error', 'Impor tidak dapat dihapus karena sebagian klaim sudah diproses verifikator.');
        }

        // Tandai dibatalkan bila masih memproses, belum hapus fisik
        if ($imporLaporan->status === 'memproses') {
            $imporLaporan->update(['status' => 'dibatalkan']);
            \App\Models\ImporBukti::whereIn('id_impor_baris', $barisIds)
                ->where('status_unduh', 'menunggu')
                ->update(['status_unduh' => 'dibatalkan', 'pesan' => 'Dibatalkan oleh pengguna']);
            return redirect()->back()->with('success', 'Proses impor dibatalkan. Silakan klik hapus kembali untuk menghapus permanen.');
        }
        
        $jumlahTerhapus = 0;
        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $paths = $dokumens->where('mime_type', '!=', 'link')->pluck('path_penyimpanan')->filter()->unique();
            foreach ($paths as $path) {
                // Cek apakah dipakai record lain (yang tidak akan dihapus ini)
                $digunakanLain = \App\Models\DokumenEviden::where('path_penyimpanan', $path)
                    ->whereNotIn('id', $dokumens->pluck('id')->toArray() ?: [0])
                    ->exists();
                if (!$digunakanLain && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                    $jumlahTerhapus++;
                }
            }
            
            \App\Models\DokumenEviden::whereIn('id_impor_baris', $barisIds)->delete();
            $this->hapusBerkasLaporan($imporLaporan);
            
            $imporLaporan->delete();
            
            LogAudit::catat('ImporLaporan', $imporLaporan->id, 'hapus_impor', auth()->id(), null, null, ['jumlah_berkas_terhapus' => $jumlahTerhapus]);
            
            \Illuminate\Support\Facades\DB::commit();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            Log::error('Gagal menghapus impor: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal menghapus impor.');
        }

        return redirect()->route('inovator.inovasi.show', $imporLaporan->id_inovasi)
            ->with('success', 'Impor laporan beserta ' . $jumlahTerhapus . ' berkas bukti fisik telah dihapus.');
    }

    public function retryBukti(Request $request, ImporLaporan $imporLaporan, ?ImporBukti $imporBukti = null)
    {
        Gate::authorize('view', $imporLaporan);

        $query = ImporBukti::whereHas('baris', function ($q) use ($imporLaporan) {
            $q->where('id_impor', $imporLaporan->id)->where('dikonfirmasi', true)->whereNotNull('id_indikator_terpetakan');
        })->where(function ($q) {
            $q->whereIn('status_unduh', ['gagal', 'ditolak', 'perlu_login', 'dibatalkan'])
                // Macet: job hilang (mis. "database is locked") sehingga tertahan di menunggu/mengunduh.
                ->orWhere(function ($q2) {
                    $q2->whereIn('status_unduh', ['menunggu', 'mengunduh'])
                        ->where('updated_at', '<', now()->subMinutes((int) config('impor_laporan.menit_macet', 10)));
                });
        });

        if ($imporBukti) {
            $query->where('id', $imporBukti->id);
        }

        $buktis = $query->get();

        if ($buktis->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada bukti gagal yang bisa diulangi.');
        }

        foreach ($buktis as $bukti) {
            $bukti->update(['status_unduh' => 'menunggu', 'pesan' => null]);
            \App\Jobs\UnduhBuktiLaporanJob::dispatch($bukti->id)
                ->onQueue(config('impor_laporan.antrean', 'default'));
        }

        return redirect()->back()->with('success', $buktis->count() . ' unduhan bukti telah dimasukkan kembali ke antrean.');
    }
}
