<?php

namespace App\Http\Controllers\Inovator;

use App\Http\Controllers\Controller;
use App\Models\Inovasi;
use App\Models\Indikator;
use App\Models\KlaimIndikator;
use App\Models\DokumenEviden;
use App\Models\Parameter;
use App\Models\LogAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

use Illuminate\Support\Facades\Gate;

class DokumenEvidenController extends Controller
{
    /**
     * Halaman Stepper Penuh untuk Klaim & Unggah Dokumen
     */
    public function klaim(Inovasi $inovasi, Indikator $indikator): View
    {
        Gate::authorize('view', $inovasi);

        // Ambil klaim yang mungkin sudah ada (berstatus "Menunggu Eviden")
        $klaim = KlaimIndikator::where('id_inovasi', $inovasi->id)
            ->where(function ($q) use ($indikator) {
                $q->where('id_indikator', $indikator->id)
                    ->orWhereHas('parameter', function ($p) use ($indikator) {
                        $p->where('id_indikator', $indikator->id);
                    });
            })->with('dokumenEvidens', 'parameter')->first();

        if ($klaim && $klaim->parameter) {
            \App\Services\SlotEvidenService::alokasikanSlotKlaim($klaim);
            $klaim->load('dokumenEvidens');
        }

        $indikator->load(['parameters' => function ($q) {
            $q->orderBy('level_bintang', 'asc');
        }]);

        return view('inovator.dokumen.klaim', compact('inovasi', 'indikator', 'klaim'));
    }

    /**
     * Endpoint untuk memproses form 3-Langkah
     */
    public function simpanKlaim(Request $request, Inovasi $inovasi, Indikator $indikator)
    {
        Gate::authorize('update', $inovasi);

        // 1. Validasi Input Dasar
        $request->validate([
            'id_parameter' => 'required|exists:parameters,id',
            'varian_dipilih' => $indikator->nomor_urut == 13 || $indikator->nomor_urut == 16 ? 'required|string' : 'nullable',
            'simpan_draft' => 'nullable|boolean', // jika true, simpan status "Menunggu Eviden" tanpa validasi file ketat
        ]);

        $parameter = Parameter::findOrFail($request->id_parameter);

        // 2. Buat / Update Klaim
        $klaim = KlaimIndikator::where('id_inovasi', $inovasi->id)
            ->where(function ($q) use ($indikator) {
                $q->where('id_indikator', $indikator->id)
                    ->orWhereHas('parameter', function ($p) use ($indikator) {
                        $p->where('id_indikator', $indikator->id);
                    });
            })->first();

        $isNewKlaim = false;
        $isChanged = false;

        if (!$klaim) {
            $klaim = new KlaimIndikator();
            $klaim->id_inovasi = $inovasi->id;
            $klaim->id_indikator = $indikator->id;
            $klaim->status_klaim = 'Menunggu Eviden';
            $isNewKlaim = true;
        } else {
            if (!$klaim->id_indikator) {
                $klaim->id_indikator = $indikator->id;
            }
            if ($klaim->id_parameter != $parameter->id || $klaim->varian_dipilih != $request->varian_dipilih) {
                $isChanged = true;
            }
        }

        $klaim->id_parameter = $parameter->id;
        
        if ($request->filled('varian_dipilih')) {
            $klaim->varian_dipilih = $request->varian_dipilih;
        }
        $klaim->save();
        $klaim->setRelation('parameter', $parameter);

        // Alokasikan slot parameter untuk berkas hasil impor pada klaim ini
        \App\Services\SlotEvidenService::alokasikanSlotKlaim($klaim);

        if ($isNewKlaim) {
            LogAudit::catat(
                'KlaimIndikator', 
                $klaim->id, 
                'klaim_dibuat', 
                Auth::id(),
                null,
                'Menunggu Eviden',
                ['keterangan' => 'Klaim awal dibuat dengan bintang ' . $parameter->level_bintang]
            );
        } elseif ($isChanged) {
            LogAudit::catat(
                'KlaimIndikator', 
                $klaim->id, 
                'klaim_diubah', 
                Auth::id(),
                $klaim->status_klaim,
                $klaim->status_klaim,
                ['keterangan' => 'Klaim diubah ke bintang ' . $parameter->level_bintang . ($request->filled('varian_dipilih') ? ' (' . $request->varian_dipilih . ')' : '')]
            );
        }

        // 3. Proses File
        if ($request->has('simpan_draft') && $request->simpan_draft == 1) {
            // User hanya menyimpan draft di step 1, belum upload file
            return response()->json(['status' => 'draft', 'message' => 'Klaim berhasil disimpan. Lanjutkan unggah berkas kapan saja.', 'klaim_id' => $klaim->id]);
        }

        // --- Proses Upload File ---
        // Jika request berisi file atau tautan
        $filesUploaded = 0;
        $aturan = $parameter->aturan_keras;

        // Menangani File Dropzone (bisa Array)
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $idx => $file) {
                // Validasi ekstensi dan magic byte menggunakan JenisBerkas
                $isiHeader = file_get_contents($file->getRealPath(), false, null, 0, 10);
                $tipeAsliObj = \App\Support\JenisBerkas::deteksi($isiHeader);
                $tipeAsli = $tipeAsliObj ? $tipeAsliObj['ext'] : 'unknown';
                $namaAsli = $file->getClientOriginalName();
                
                if (!in_array($tipeAsli, $aturan['format_diizinkan'])) {
                    return response()->json(['message' => 'Format file ' . $namaAsli . ' tidak diizinkan.'], 422);
                }
                
                if ($file->getSize() > ($aturan['ukuran_maks_mb'] * 1024 * 1024)) {
                    return response()->json(['message' => 'Ukuran file ' . $namaAsli . ' melebihi ' . $aturan['ukuran_maks_mb'] . 'MB.'], 422);
                }

                $ext = $tipeAsli; // Gunakan tipe yang terdeteksi sebagai ekstensi penyimpanan

                // Cek SHA-256 Dupes (Backend)
                $hash = hash_file('sha256', $file->getRealPath());
                $dupe = DokumenEviden::where('id_klaim', $klaim->id)->where('hash_sha256', $hash)->first();
                if ($dupe) {
                    continue; // Skip dupes silently, as frontend should have warned
                }

                $path = $file->store('eviden/' . date('Y/m'), 'public');
                $namaBebas = $request->input('nama_berkas.' . $idx, $file->getClientOriginalName());
                $tahun = $request->input('tahun_eviden.' . $idx, null);
                $slotCode = $request->input('slot.' . $idx, null) ?: null;
                $keteranganSlot = $request->input('keterangan.' . $idx, null);
                // Berkas gabungan (tampilan daftar berkas): slot lain yang juga dimuat berkas ini.
                $slotTambahan = array_values(array_diff(
                    array_intersect((array) $request->input('slot_tambahan.' . $idx, []), $this->kodeSlotSah($parameter)),
                    [$slotCode]
                ));

                DokumenEviden::create([
                    'id_klaim' => $klaim->id,
                    'nama_berkas' => $namaBebas,
                    'path_penyimpanan' => $path,
                    'mime_type' => $ext,
                    'ukuran_byte' => $file->getSize(),
                    'hash_sha256' => $hash,
                    'tahun_eviden' => $tahun,
                    'waktu_unggah' => now(),
                    'status_proses' => 'Menunggu Diproses',
                    'slot' => $slotCode,
                    'slot_tambahan' => $slotTambahan ?: null,
                    'keterangan' => $keteranganSlot,
                ]);
                $filesUploaded++;
                $uploadedNames[] = $namaBebas;
            }
        }

        // Tautan (Khusus Video / Indikator 20)
        if ($request->filled('tautan_eviden')) {
            $tautans = $request->input('tautan_eviden');
            $tautanSlots = $request->input('tautan_slot');
            
            if (is_array($tautans)) {
                foreach ($tautans as $tIdx => $tautan) {
                    if (empty($tautan)) continue;
                    $tSlot = $tautanSlots[$tIdx] ?? null;
                    DokumenEviden::create([
                        'id_klaim' => $klaim->id,
                        'nama_berkas' => 'Tautan Video: ' . $tautan,
                        'path_penyimpanan' => $tautan,
                        'mime_type' => 'link',
                        'ukuran_byte' => 0,
                        'hash_sha256' => hash('sha256', $tautan),
                        'waktu_unggah' => now(),
                        'status_proses' => 'Selesai',
                        'slot' => $tSlot,
                    ]);
                    $filesUploaded++;
                    $uploadedNames[] = 'Tautan Video';
                }
            } else {
                DokumenEviden::create([
                    'id_klaim' => $klaim->id,
                    'nama_berkas' => 'Tautan Video: ' . $request->tautan_eviden,
                    'path_penyimpanan' => $request->tautan_eviden,
                    'mime_type' => 'link',
                    'ukuran_byte' => 0,
                    'hash_sha256' => hash('sha256', $request->tautan_eviden),
                    'waktu_unggah' => now(),
                    'status_proses' => 'Selesai'
                ]);
                $filesUploaded++;
                $uploadedNames[] = 'Tautan Video';
            }
        }

        if ($filesUploaded > 0) {
            $isRevisi = ($klaim->status_klaim === 'Perlu Revisi');
            $aksi = $isRevisi ? 'unggah_revisi' : 'unggah_berkas';
            LogAudit::catat(
                'KlaimIndikator', 
                $klaim->id, 
                $aksi, 
                Auth::id(),
                $klaim->status_klaim,
                $klaim->status_klaim,
                ['keterangan' => 'Mengunggah ' . $filesUploaded . ' berkas: ' . implode(', ', $uploadedNames)]
            );
        }

        // Hitung total berkas di DB sekarang
        $totalBerkas = DokumenEviden::where('id_klaim', $klaim->id)->count();

        // 4. Ubah status jika syarat minimum terpenuhi menggunakan KlaimService
        $klaimService = app(\App\Services\KlaimService::class);
        $dikirim = $klaimService->cobaKirim($klaim, Auth::id());

        if ($dikirim) {
            return response()->json(['status' => 'success', 'message' => 'Berkas berhasil dikirim dan masuk antrean proses.']);
        }

        // Jika belum terpenuhi
        $minimum = $parameter->jumlah_eviden_minimum;
        if ($minimum === 0) {
            return response()->json(['status' => 'draft', 'message' => 'Berkas tersimpan. Unggah minimal 1 berkas untuk mengirim ke verifikator.']);
        }
        return response()->json(['status' => 'draft', 'message' => 'Berkas tersimpan, tetapi jumlah minimum belum terpenuhi (kurang ' . ($minimum - $totalBerkas) . ' berkas).']);
    }

    /**
     * Halaman Daftar "Menunggu Eviden" / "Perlu Revisi" (Pintasan di Sidebar)
     */
    public function menungguEviden()
    {
        $inovator = Auth::user();
        
        $klaims = KlaimIndikator::whereHas('inovasi', function($q) use ($inovator) {
                $q->where('opd_pengusul', $inovator->id_opd);
            })
            ->whereIn('status_klaim', ['Menunggu Eviden', 'Perlu Revisi'])
            ->with(['inovasi', 'indikator', 'parameter.indikator'])
            ->get();

        return view('inovator.dokumen.menunggu', compact('klaims'));
    }

    /**
     * Kirim klaim tunggal yang siap ke verifikator.
     */
    public function kirimKlaim(Request $request, KlaimIndikator $klaim)
    {
        $klaim->loadMissing(['inovasi', 'indikator', 'parameter.indikator', 'dokumenEvidens']);
        Gate::authorize('update', $klaim->inovasi);

        if (! $klaim->isSiapKirim()) {
            return redirect()->back()->with('error', 'Klaim tidak dapat dikirim: ' . $klaim->alasanTidakBisaKirim());
        }

        $statusLama = $klaim->status_klaim;
        $klaim->status_klaim = 'Dalam Verifikasi';
        $klaim->save();

        LogAudit::catat(
            'KlaimIndikator',
            $klaim->id,
            'kirim_klaim',
            Auth::id(),
            $statusLama,
            'Dalam Verifikasi',
            ['keterangan' => 'Klaim dikirim oleh inovator untuk diverifikasi.']
        );

        \App\Jobs\ProcessOcrJob::dispatch($klaim);

        $ind = $klaim->indikator ?? $klaim->parameter?->indikator;
        return redirect()->back()->with('success', 'Klaim indikator ' . ($ind?->nomor_urut ?? '') . ' berhasil dikirim ke verifikator.');
    }

    /**
     * Kirim semua klaim inovasi yang sudah siap ke verifikator sekaligus.
     */
    public function kirimSemuaKlaim(Request $request, Inovasi $inovasi)
    {
        Gate::authorize('update', $inovasi);

        $klaims = KlaimIndikator::where('id_inovasi', $inovasi->id)
            ->whereIn('status_klaim', ['Menunggu Eviden', 'Perlu Revisi'])
            ->with(['indikator', 'parameter.indikator', 'dokumenEvidens'])
            ->get();

        $siapKirim = $klaims->filter(fn($k) => $k->isSiapKirim());

        if ($siapKirim->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada klaim yang siap dikirim. Pastikan bintang dan dokumen eviden telah dilengkapi.');
        }

        $totalTerkirim = 0;
        foreach ($siapKirim as $klaim) {
            $statusLama = $klaim->status_klaim;
            $klaim->status_klaim = 'Dalam Verifikasi';
            $klaim->save();

            LogAudit::catat(
                'KlaimIndikator',
                $klaim->id,
                'kirim_klaim',
                Auth::id(),
                $statusLama,
                'Dalam Verifikasi',
                ['keterangan' => 'Klaim dikirim massal oleh inovator.']
            );

            \App\Jobs\ProcessOcrJob::dispatch($klaim);
            $totalTerkirim++;
        }

        return redirect()->back()->with('success', "{$totalTerkirim} klaim yang siap berhasil dikirim ke verifikator.");
    }

    /**
     * Pindahkan berkas eviden ke slot yang benar.
     */
    public function pindahSlot(Request $request, KlaimIndikator $klaim)
    {
        $klaim->loadMissing('inovasi');
        Gate::authorize('update', $klaim->inovasi);

        $request->validate([
            'id_dokumen' => 'required|exists:dokumen_evidens,id',
            'slot_tujuan' => 'nullable|string',
        ]);

        $dokumen = DokumenEviden::where('id', $request->id_dokumen)
            ->where('id_klaim', $klaim->id)
            ->firstOrFail();

        $slotLama = $dokumen->slot;
        $tambahan = array_values(array_diff((array) ($dokumen->slot_tambahan ?? []), [$request->slot_tujuan]));
        $dokumen->update([
            'slot' => $request->slot_tujuan,
            'slot_tambahan' => $tambahan ?: null,
            'is_dipindah_manual' => true,
        ]);

        LogAudit::catat(
            'DokumenEviden',
            $dokumen->id,
            'pindah_slot',
            Auth::id(),
            $slotLama,
            $request->slot_tujuan,
            ['keterangan' => "Inovator memindahkan slot berkas dari '{$slotLama}' ke '{$request->slot_tujuan}'."]
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Berkas berhasil dipindahkan ke slot yang dipilih.',
                'slot' => $request->slot_tujuan,
            ]);
        }

        return redirect()->back()->with('success', 'Berkas berhasil dipindahkan ke slot yang dipilih.');
    }

    /** Kode slot yang sah pada parameter. */
    private function kodeSlotSah(?\App\Models\Parameter $parameter): array
    {
        $slots = $parameter?->slot_eviden ?? [];
        if (is_string($slots)) {
            $slots = json_decode($slots, true) ?: [];
        }

        return array_values(array_filter(array_column((array) $slots, 'kode')));
    }

    /**
     * Tampilan daftar berkas: atur seluruh slot (jenis media) yang dimuat satu berkas.
     * Slot utama = slot pertama menurut urutan parameter; sisanya menjadi slot tambahan.
     * Tanpa centang = berkas belum ditempatkan.
     */
    public function aturSlotBerkas(Request $request, KlaimIndikator $klaim)
    {
        $klaim->loadMissing(['inovasi', 'parameter']);
        Gate::authorize('update', $klaim->inovasi);

        if (! in_array($klaim->status_klaim, ['Menunggu Eviden', 'Perlu Revisi'], true)) {
            return response()->json(['status' => 'error', 'message' => 'Klaim sudah dikirim; berkas tidak dapat diubah.'], 422);
        }

        $request->validate([
            'id_dokumen' => 'required|exists:dokumen_evidens,id',
            'slot_dimuat' => 'nullable|array',
            'slot_dimuat.*' => 'string',
        ]);

        $dokumen = DokumenEviden::where('id', $request->id_dokumen)
            ->where('id_klaim', $klaim->id)
            ->firstOrFail();

        $urutan = $this->kodeSlotSah($klaim->parameter);
        $dimuat = array_values(array_intersect($urutan, (array) $request->input('slot_dimuat', [])));
        $sebelum = $dokumen->semuaSlot();

        $dokumen->update([
            'slot' => $dimuat[0] ?? null,
            'slot_tambahan' => array_slice($dimuat, 1) ?: null,
            'is_dipindah_manual' => true,
        ]);

        LogAudit::catat(
            'DokumenEviden',
            $dokumen->id,
            'atur_slot_berkas',
            Auth::id(),
            implode(',', $sebelum) ?: null,
            implode(',', $dimuat) ?: null,
            ['keterangan' => 'Inovator menandai isi berkas: '.(implode(', ', $dimuat) ?: 'tidak ada').'.']
        );

        $segar = $klaim->fresh();

        return response()->json([
            'status' => 'success',
            'message' => $dimuat ? 'Isi berkas disimpan.' : 'Berkas belum memuat media apa pun.',
            'slot' => $dokumen->slot,
            'slot_tambahan' => $dokumen->slot_tambahan ?? [],
            'siap_kirim' => $segar->isSiapKirim(),
            'alasan' => $segar->alasanTidakBisaKirim(),
        ]);
    }

    /**
     * Berkas gabungan: tandai slot lain yang juga dimuat oleh satu berkas
     * (mis. satu PDF berisi buku tamu, nomor hotline, dan tangkapan layar media sosial).
     */
    public function slotTambahan(Request $request, KlaimIndikator $klaim)
    {
        $klaim->loadMissing(['inovasi', 'parameter']);
        Gate::authorize('update', $klaim->inovasi);

        if (! in_array($klaim->status_klaim, ['Menunggu Eviden', 'Perlu Revisi'], true)) {
            return response()->json(['status' => 'error', 'message' => 'Klaim sudah dikirim; berkas tidak dapat diubah.'], 422);
        }

        $request->validate([
            'id_dokumen' => 'required|exists:dokumen_evidens,id',
            'slot_tambahan' => 'nullable|array',
            'slot_tambahan.*' => 'string',
        ]);

        $dokumen = DokumenEviden::where('id', $request->id_dokumen)
            ->where('id_klaim', $klaim->id)
            ->firstOrFail();

        $slots = $klaim->parameter?->slot_eviden ?? [];
        if (is_string($slots)) {
            $slots = json_decode($slots, true) ?: [];
        }
        $kodeSah = array_filter(array_column((array) $slots, 'kode'));

        $baru = array_values(array_unique(array_diff(
            array_intersect((array) $request->input('slot_tambahan', []), $kodeSah),
            [$dokumen->slot]
        )));
        $lama = (array) ($dokumen->slot_tambahan ?? []);

        $dokumen->update(['slot_tambahan' => $baru ?: null, 'is_dipindah_manual' => true]);

        LogAudit::catat(
            'DokumenEviden',
            $dokumen->id,
            'slot_tambahan',
            Auth::id(),
            implode(',', $lama) ?: null,
            implode(',', $baru) ?: null,
            ['keterangan' => 'Inovator menandai berkas gabungan yang juga memuat slot: '.(implode(', ', $baru) ?: '-').'.']
        );

        $klaim->unsetRelation('dokumenEvidens');

        return response()->json([
            'status' => 'success',
            'message' => $baru ? 'Berkas ditandai juga memuat '.count($baru).' slot lain.' : 'Tanda berkas gabungan dihapus.',
            'slot_tambahan' => $baru,
            'siap_kirim' => $klaim->fresh()->isSiapKirim(),
            'alasan' => $klaim->fresh()->alasanTidakBisaKirim(),
        ]);
    }
}
