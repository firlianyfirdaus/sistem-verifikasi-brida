<?php

namespace App\Console\Commands;

use App\Models\KlaimIndikator;
use App\Services\SlotEvidenService;
use Illuminate\Console\Command;

class PerbaikiSlotImporCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'impor:perbaiki-slot {--dry-run : Menampilkan rencana perbaikan tanpa mengubah data di database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Perbaiki slot dan tahun eviden pada berkas hasil impor lama secara idempoten';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        if ($isDryRun) {
            $this->info("Menjalankan perbaikan slot dan tahun dalam mode DRY-RUN (tidak ada data yang diubah)...");
        } else {
            $this->info("Menjalankan perbaikan slot dan tahun pada berkas impor...");
        }

        // Ambil klaim yang memiliki dokumen hasil impor, memiliki parameter,
        // dan HANYA yang belum memiliki keputusan Verifikator
        $klaims = KlaimIndikator::whereNotNull('id_parameter')
            ->whereHas('dokumenEvidens', function ($q) {
                $q->where('is_diimpor', true)
                  ->orWhereNotNull('id_impor_baris');
            })
            ->whereDoesntHave('keputusanVerifikasis')
            ->with(['inovasi', 'indikator', 'parameter', 'dokumenEvidens.imporBukti', 'dokumenEvidens.imporBaris'])
            ->get();

        $totalPerubahanBerkas = 0;
        $klaimTerdampakCount = 0;
        $itemsToSave = [];

        foreach ($klaims as $klaim) {
            $rencana = SlotEvidenService::tentukanTargetAlokasiKlaim($klaim);
            if (empty($rencana)) {
                continue;
            }

            $parameter = $klaim->parameter;
            $slots = is_string($parameter->slot_eviden)
                ? json_decode($parameter->slot_eviden, true)
                : $parameter->slot_eviden;
            if (!is_array($slots)) {
                $slots = [];
            }
            $validSlotCodes = array_filter(array_column($slots, 'kode'));

            $adaPerubahanKlaim = false;
            $perubahanKlaimList = [];

            // Evaluasi perubahan berkas
            foreach ($klaim->dokumenEvidens as $dok) {
                // Lewati berkas manual
                if ($dok->is_dipindah_manual) {
                    continue;
                }

                if (!isset($rencana[$dok->id])) {
                    continue;
                }

                $target = $rencana[$dok->id];
                $targetSlot = $target['slot'];
                $targetTahun = $target['tahun'];

                $slotBerubah = ($dok->slot !== $targetSlot);
                $tahunBerubah = ($dok->tahun_eviden != $targetTahun);

                if ($slotBerubah || $tahunBerubah) {
                    $adaPerubahanKlaim = true;
                    $perubahanKlaimList[$dok->id] = [
                        'slot_lama'  => $dok->slot ?? '-',
                        'slot_baru'  => $targetSlot ?? '-',
                        'tahun_lama' => $dok->tahun_eviden ?? '-',
                        'tahun_baru' => $targetTahun ?? '-',
                    ];

                    $itemsToSave[] = [
                        'model'     => $dok,
                        'new_slot'  => $targetSlot,
                        'new_tahun' => $targetTahun,
                    ];
                }
            }

            if ($adaPerubahanKlaim) {
                $klaimTerdampakCount++;
                $totalPerubahanBerkas += count($perubahanKlaimList);

                $indName = $klaim->indikator?->nama ?? 'Indikator ' . ($klaim->indikator?->nomor_urut ?? '-');
                $bintang = $klaim->parameter?->level_bintang ? 'Bintang ' . $klaim->parameter->level_bintang : '-';
                $this->line("");
                $this->line("================================================================================");
                $this->info("Klaim #{$klaim->id} - {$indName} ({$bintang}) - Inovasi: {$klaim->inovasi?->nama_inovasi}");
                $this->line("================================================================================");

                // Tampilkan KEADAAN AKHIR per-slot
                foreach ($slots as $slotDef) {
                    $sKode = $slotDef['kode'] ?? '';
                    $sLabel = $slotDef['label'] ?? $sKode;
                    $this->line("  Slot [{$sKode}]: {$sLabel}");

                    $docsInSlot = $klaim->dokumenEvidens->filter(function ($d) use ($rencana, $sKode) {
                        return isset($rencana[$d->id]) && $rencana[$d->id]['slot'] === $sKode;
                    });

                    if ($docsInSlot->isEmpty()) {
                        $this->line("    (kosong)");
                    } else {
                        foreach ($docsInSlot as $doc) {
                            $t = $rencana[$doc->id]['tahun'] ?? $doc->tahun_eviden ?? '-';
                            $tStr = $t ? $t : '-';
                            if (isset($perubahanKlaimList[$doc->id])) {
                                $p = $perubahanKlaimList[$doc->id];
                                $this->line("    * [DIUBAH] {$doc->nama_berkas} (Tahun: {$tStr}) [slot: {$p['slot_lama']} -> {$p['slot_baru']}, thn: {$p['tahun_lama']} -> {$p['tahun_baru']}]");
                            } else {
                                $this->line("    - {$doc->nama_berkas} (Tahun: {$tStr})");
                            }
                        }
                    }
                }

                // Tampilkan Berkas Lainnya (Tanpa Slot)
                $this->line("  Berkas Lainnya (Tanpa Slot):");
                $docsLainnya = $klaim->dokumenEvidens->filter(function ($d) use ($rencana, $validSlotCodes) {
                    $assigned = $rencana[$d->id]['slot'] ?? null;
                    return empty($assigned) || !in_array($assigned, $validSlotCodes, true);
                });

                if ($docsLainnya->isEmpty()) {
                    $this->line("    (tidak ada berkas)");
                } else {
                    foreach ($docsLainnya as $doc) {
                        $t = $rencana[$doc->id]['tahun'] ?? $doc->tahun_eviden ?? '-';
                        $tStr = $t ? $t : '-';
                        if (isset($perubahanKlaimList[$doc->id])) {
                            $p = $perubahanKlaimList[$doc->id];
                            $this->line("    * [DIUBAH] {$doc->nama_berkas} (Tahun: {$tStr}) [slot: {$p['slot_lama']} -> (tanpa slot), thn: {$p['tahun_lama']} -> {$p['tahun_baru']}]");
                        } else {
                            $this->line("    - {$doc->nama_berkas} (Tahun: {$tStr})");
                        }
                    }
                }
            }
        }

        if ($totalPerubahanBerkas === 0) {
            $this->info("Semua berkas impor sudah memiliki slot dan tahun yang benar. Tidak ada perubahan diperlukan.");
            return 0;
        }

        $this->line("");
        if ($isDryRun) {
            $this->warn("Mode DRY-RUN selesai: {$totalPerubahanBerkas} berkas pada {$klaimTerdampakCount} klaim teridentifikasi perlu perbaikan. Data di database TIDAK diubah.");
        } else {
            foreach ($itemsToSave as $item) {
                $item['model']->slot = $item['new_slot'];
                $item['model']->tahun_eviden = $item['new_tahun'];
                $item['model']->save();
            }
            $this->info("Berhasil: {$totalPerubahanBerkas} berkas pada {$klaimTerdampakCount} klaim telah diperbaiki dan disimpan ke database.");
        }

        return 0;
    }
}
