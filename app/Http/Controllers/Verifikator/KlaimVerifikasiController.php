<?php

namespace App\Http\Controllers\Verifikator;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessOcrJob;
use App\Models\HasilScreening;
use App\Models\Inovasi;
use App\Models\KeputusanVerifikasi;
use App\Models\KlaimIndikator;
use App\Models\LogAudit;
use App\Models\Notifikasi;
use App\Models\Opd;
use App\Services\AntreanScreeningService;
use App\Services\KlaimService;
use App\Services\RingkasanVerifikasiService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class KlaimVerifikasiController extends Controller
{
    /**
     * Antrian klaim per INOVASI (SKPL-08 / UC-07): satu baris per inovasi agar verifikator
     * tidak melihat puluhan baris indikator sekaligus. Indikator tampil setelah inovasi dibuka.
     */
    public function index(Request $request, RingkasanVerifikasiService $ringkasan)
    {
        $daftar = $ringkasan->daftarInovasi(
            $request->input('status'),
            $request->filled('opd') ? (int) $request->opd : null,
            $request->input('tahun'),
        );

        $perHalaman = 15;
        $halaman = LengthAwarePaginator::resolveCurrentPage();
        $inovasis = new LengthAwarePaginator(
            $daftar->forPage($halaman, $perHalaman)->values(),
            $daftar->count(),
            $perHalaman,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()],
        );
        $opds = Opd::orderBy('nama_opd')->get();

        return view('verifikator.klaim.index', compact('inovasis', 'opds'));
    }

    /**
     * Semua klaim indikator satu inovasi: bintang klaim vs usulan sistem, status, alasan.
     */
    public function inovasi(Request $request, Inovasi $inovasi, RingkasanVerifikasiService $ringkasan, AntreanScreeningService $antrean)
    {
        $inovasi->load('opd');
        $semua = $ringkasan->klaimInovasi($inovasi);
        $ring = $ringkasan->ringkas($semua);
        $menunggu = $antrean->klaimMenunggu($semua->pluck('id')) ?? [];

        $klaims = $semua;
        if ($request->filled('status') && $request->status !== 'semua') {
            $klaims = $semua->where('status_klaim', $request->status)->values();
        }

        return view('verifikator.klaim.inovasi', [
            'inovasi' => $inovasi,
            'klaims' => $klaims,
            'ringkasan' => $ring,
            'layanan' => $ringkasan,
            'screeningMenunggu' => $menunggu,
        ]);
    }

    /**
     * Status screening satu inovasi (JSON, baca-saja): klaim yang masih di antrean dan ID hasil
     * screening terbaru per klaim. Dipanggil berkala oleh halaman verifikator selama ada klaim
     * yang menunggu, agar hasil muncul tanpa muat ulang manual. Tidak memanggil Gemini.
     */
    public function statusScreening(Inovasi $inovasi, AntreanScreeningService $antrean)
    {
        $ids = $inovasi->klaimIndikators()->pluck('id')->map(fn ($i) => (int) $i)->all();

        return response()->json($antrean->status($ids));
    }

    /**
     * Jalankan ulang screening otomatis untuk klaim inovasi yang masih menunggu (antrean latar belakang).
     */
    public function jalankanScreening(Inovasi $inovasi, AntreanScreeningService $antrean)
    {
        if (! config('screening.aktif')) {
            return back()->with('error', 'Screening otomatis sedang dinonaktifkan (SCREENING_AKTIF=false).');
        }

        $klaims = $inovasi->klaimIndikators()->where('status_klaim', 'Dalam Verifikasi')->get();
        // Klaim yang tugasnya masih di antrean tidak dimasukkan lagi (cegah tugas ganda).
        $sudahAntre = array_flip($antrean->klaimMenunggu($klaims->pluck('id')) ?? []);
        $baru = $klaims->reject(fn ($k) => isset($sudahAntre[$k->id]));
        foreach ($baru as $klaim) {
            ProcessOcrJob::dispatch($klaim);
        }
        LogAudit::catat('Inovasi', $inovasi->id, 'jalankan_ulang_screening', Auth::id(), null, null,
            ['jumlah_klaim' => $baru->count(), 'sudah_di_antrean' => count($sudahAntre)]);

        if ($baru->isEmpty()) {
            return back()->with('success', 'Semua klaim sudah ada di antrean screening. Hasil akan muncul otomatis di halaman ini.');
        }

        return back()->with('success', $baru->count().' klaim dimasukkan ke antrean screening. Hasil akan muncul otomatis di halaman ini.');
    }

    /**
     * Detail klaim + form keputusan (SKPL-09 / UC-07)
     */
    public function show(KlaimIndikator $klaim, AntreanScreeningService $antrean)
    {
        $klaim->load([
            'inovasi.opd',
            'inovasi.pengguna',
            'indikator',
            'parameter.indikator',
            'dokumenEvidens.imporBukti',
            'keputusanTerbaru',
            'screeningTerbaru',
        ]);

        // Riwayat semua keputusan sebelumnya (append-only)
        $riwayatKeputusan = KeputusanVerifikasi::where('id_klaim', $klaim->id)
            ->orderBy('waktu_keputusan', 'desc')
            ->get();

        $screeningMenunggu = in_array($klaim->id, $antrean->klaimMenunggu([$klaim->id]) ?? [], true);

        return view('verifikator.klaim.show', compact('klaim', 'riwayatKeputusan', 'screeningMenunggu'));
    }

    /**
     * Simpan keputusan verifikator (POST)
     */
    /** Lampiran II no 35: 5 unsur bintang 3, 3-4 unsur bintang 2, 1-2 unsur bintang 1. */
    public static function bintangVideo(int $jumlahUnsur): ?int
    {
        $a = config('screening_aturan.video');

        return match (true) {
            $jumlahUnsur >= $a['min3'] => 3,
            $jumlahUnsur >= $a['min2'] => 2,
            $jumlahUnsur >= $a['min1'] => 1,
            default => null,
        };
    }

    public function putuskan(Request $request, KlaimIndikator $klaim)
    {
        $request->validate([
            'keputusan' => 'required|in:Sesuai,Tidak Sesuai,Perlu Revisi',
            'catatan' => 'nullable|string|max:2000',
            'alasan_beda_sistem' => 'nullable|string|max:2000',
            'bintang_disetujui' => 'nullable|integer|min:1|max:3',
            'unsur_video' => 'nullable|array',
            'unsur_video.*' => 'string|in:'.implode(',', array_keys(config('screening_aturan.video.unsur', []))),
            'teknis_video' => 'nullable|array',
            'teknis_video.*' => 'string|in:'.implode(',', array_keys(config('screening_aturan.video.teknis', []))),
        ]);

        // Bintang yang disetujui (hanya untuk keputusan Sesuai): bawaan = bintang klaim,
        // boleh diturunkan tetapi tidak melebihi klaim inovator.
        $klaim->loadMissing('parameter', 'indikator');
        $bintangKlaim = $klaim->parameter?->level_bintang ? (int) $klaim->parameter->level_bintang : null;
        $bintangDisetujui = null;
        $parameterDisetujui = null;
        if ($request->keputusan === 'Sesuai') {
            $bintangDisetujui = $request->filled('bintang_disetujui') ? (int) $request->bintang_disetujui : $bintangKlaim;
            if ($bintangDisetujui === null) {
                return back()->withErrors(['bintang_disetujui' => 'Pilih bintang yang disetujui.'])->withInput();
            }
            if ($bintangKlaim !== null && $bintangDisetujui > $bintangKlaim) {
                return back()->withErrors(['bintang_disetujui' => "Bintang yang disetujui tidak boleh melebihi bintang yang diklaim ({$bintangKlaim})."])->withInput();
            }
            if ($bintangKlaim !== null && $bintangDisetujui < $bintangKlaim && blank($request->catatan)) {
                return back()->withErrors(['catatan' => 'Catatan wajib diisi bila bintang yang disetujui lebih rendah dari klaim.'])->withInput();
            }
            // Indikator 20 (video): bintang berasal dari daftar periksa lima unsur (Lampiran II no 35).
            if ((int) ($klaim->indikator ?? $klaim->parameter?->indikator)?->nomor_urut === 20) {
                $unsur = array_values(array_unique($request->input('unsur_video', [])));
                $bintangVideo = self::bintangVideo(count($unsur));
                if ($bintangVideo === null) {
                    return back()->withErrors(['unsur_video' => 'Centang unsur video yang terpenuhi; tanpa unsur, klaim tidak dapat disetujui.'])->withInput();
                }
                if ($bintangDisetujui > $bintangVideo) {
                    return back()->withErrors(['bintang_disetujui' => 'Daftar periksa memuat '.count($unsur)." unsur ({$bintangVideo} bintang); bintang yang disetujui tidak boleh melebihinya."])->withInput();
                }
            }
            $idIndikator = $klaim->id_indikator ?? $klaim->parameter?->id_indikator;
            $parameterDisetujui = $bintangDisetujui === $bintangKlaim
                ? $klaim->id_parameter
                : KlaimService::parameterUntuk((int) $idIndikator, $bintangDisetujui, $klaim->varian_dipilih);
        }

        // Jika keputusan bukan Sesuai, catatan wajib
        if ($request->keputusan !== 'Sesuai' && empty($request->catatan)) {
            return back()->withErrors(['catatan' => 'Catatan wajib diisi jika keputusan bukan Sesuai.'])->withInput();
        }

        // Keputusan berbeda dari usulan screening otomatis: alasan wajib (catatan internal,
        // tidak dikirim ke inovator) agar keputusan dapat ditelusuri.
        $screening = $klaim->screeningTerbaru;
        if (self::berbedaDariSistem($request->keputusan, $screening?->status_screening, $bintangDisetujui, $screening?->bintang_sistem !== null ? (int) $screening->bintang_sistem : null)
            && blank($request->alasan_beda_sistem)) {
            return back()->withErrors(['alasan_beda_sistem' => 'Keputusan berbeda dari hasil screening otomatis; tuliskan alasannya (hanya untuk catatan internal).'])->withInput();
        }

        // Simpan keputusan (append-only — tidak update entri lama)
        KeputusanVerifikasi::create([
            'id_klaim' => $klaim->id,
            'id_verifikator' => Auth::id(),
            'keputusan' => $request->keputusan,
            'bintang_disetujui' => $bintangDisetujui,
            'id_parameter_disetujui' => $parameterDisetujui,
            'catatan' => $request->catatan,
            'waktu_keputusan' => now(),
        ]);

        // Update status klaim
        $klaim->status_klaim = $request->keputusan;
        $klaim->save();

        // Catat log audit
        LogAudit::catat(
            'KlaimIndikator',
            $klaim->id,
            'keputusan_verifikator',
            Auth::id(),
            'Dalam Verifikasi',
            $request->keputusan,
            array_filter([
                'catatan_verifikator' => $request->catatan,
                'keterangan' => 'Keputusan: '.$request->keputusan,
                'status_screening' => $screening?->status_screening,
                'bintang_sistem' => $screening?->bintang_sistem,
                'bintang_klaim' => $bintangKlaim,
                'bintang_disetujui' => $bintangDisetujui,
                'alasan_beda_sistem' => $request->alasan_beda_sistem,
                'daftar_periksa_video' => (int) ($klaim->indikator ?? $klaim->parameter?->indikator)?->nomor_urut === 20 && $request->keputusan === 'Sesuai' ? [
                    'unsur' => array_values(array_unique($request->input('unsur_video', []))),
                    'teknis' => array_values(array_unique($request->input('teknis_video', []))),
                ] : null,
            ], fn ($v) => $v !== null && $v !== '')
        );

        // Kirim notifikasi ke inovator
        $ind = $klaim->indikator ?? $klaim->parameter?->indikator;
        $namaInd = $ind?->nama ?? 'Indikator';
        $nomorUrutInd = $ind?->nomor_urut ?? '';

        $pesanNotif = match ($request->keputusan) {
            'Sesuai' => 'Eviden Anda untuk indikator "'.$namaInd.'" telah diverifikasi dan disetujui.',
            'Tidak Sesuai' => 'Eviden Anda untuk indikator "'.$namaInd.'" ditolak (Tidak Sesuai). Silakan periksa catatan verifikator.',
            'Perlu Revisi' => 'Eviden Anda untuk indikator "'.$namaInd.'" memerlukan revisi. Silakan unggah ulang sesuai catatan verifikator.',
            default => 'Status klaim Anda telah diperbarui.',
        };

        if ($bintangDisetujui !== null && $bintangKlaim !== null && $bintangDisetujui < $bintangKlaim) {
            $pesanNotif = 'Eviden Anda untuk indikator "'.$namaInd.'" disetujui dengan bintang '.$bintangDisetujui
                .' (diklaim bintang '.$bintangKlaim.'). Silakan periksa catatan verifikator.';
        }

        Notifikasi::create([
            'id_pengguna' => $klaim->inovasi->id_pengguna,
            'id_klaim' => $klaim->id,
            'isi' => "Hasil Verifikasi Indikator {$nomorUrutInd}: {$pesanNotif}",
            'sudah_dibaca' => false,
            'waktu' => now(),
        ]);

        $pesan = match ($request->keputusan) {
            'Sesuai' => $bintangDisetujui !== null && $bintangDisetujui !== $bintangKlaim
                ? "Klaim disetujui, disesuaikan ke bintang {$bintangDisetujui}."
                : 'Klaim disetujui.',
            'Tidak Sesuai' => 'Klaim ditolak (Tidak Sesuai).',
            'Perlu Revisi' => 'Revisi telah diminta ke inovator.',
            default => 'Keputusan berhasil disimpan.',
        };

        return redirect()->route('verifikator.inovasi.show', $klaim->id_inovasi)->with('success', $pesan);
    }

    /**
     * Keputusan dianggap berbeda dari usulan sistem bila:
     * - Sesuai dengan bintang yang tidak sama dengan bintang usulan sistem, atau Sesuai padahal
     *   sistem tidak mengusulkan bintang (tidak sesuai / tidak sesuai ketentuan);
     * - Tidak Sesuai / Perlu Revisi padahal sistem menilai klaim cocok.
     * Hasil "perlu ditinjau manual" atau belum ada screening tidak dianggap berbeda.
     */
    public static function berbedaDariSistem(string $keputusan, ?string $statusScreening, ?int $bintangDisetujui = null, ?int $bintangSistem = null): bool
    {
        if ($statusScreening === null || $statusScreening === HasilScreening::PERLU_TINJAU_MANUAL) {
            return false;
        }
        if ($keputusan === 'Sesuai') {
            if ($bintangSistem === null) {
                return in_array($statusScreening, [HasilScreening::TIDAK_SESUAI, HasilScreening::TIDAK_SESUAI_KETENTUAN, HasilScreening::TIDAK_COCOK], true);
            }

            return $bintangDisetujui !== (int) $bintangSistem;
        }

        return $statusScreening === HasilScreening::COCOK;
    }
}
