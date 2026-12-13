<?php

namespace App\Console\Commands;

use App\Models\Indikator;
use App\Models\Parameter;
use Illuminate\Console\Command;

class SinkronAturan2026Command extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'master:sinkron-aturan-2026 {--dry-run : Menjalankan simulasi sinkronisasi tanpa mengubah database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronkan data master parameter dan slot eviden dengan aturan 20 Indikator IID 2026 secara idempoten';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        if ($isDryRun) {
            $this->info("Menjalankan sinkronisasi master parameter aturan 2026 dalam mode DRY-RUN (tidak ada data yang diubah)...\n");
        } else {
            $this->info("Menjalankan sinkronisasi master parameter aturan 2026...\n");
        }

        // Definisi aturan target 2026 untuk 7 indikator terdampak
        $aturanTarget = $this->dapatkanDefinisiAturan2026();

        $indikators = Indikator::whereIn('nomor_urut', array_keys($aturanTarget))
            ->with(['parameters' => fn($q) => $q->orderBy('level_bintang', 'asc')])
            ->orderBy('nomor_urut', 'asc')
            ->get();

        if ($indikators->isEmpty()) {
            $this->warn("Tidak ditemukan indikator terkait pada database. Pastikan seeder telah dijalankan.");
            return 0;
        }

        $totalDiperbarui = 0;
        $totalSudahSesuai = 0;
        $totalDilewati = 0;

        foreach ($indikators as $indikator) {
            $nomor = $indikator->nomor_urut;
            $konfigIndikator = $aturanTarget[$nomor] ?? null;
            if (!$konfigIndikator) {
                continue;
            }

            foreach ($indikator->parameters as $param) {
                $bintang = $param->level_bintang;
                $target = $konfigIndikator[$bintang] ?? null;
                if (!$target) {
                    continue;
                }

                $evaluasi = $this->evaluasiParameter($param, $target);

                $this->line(str_repeat('=', 80));
                $this->line("Indikator {$nomor}: {$indikator->nama} - Bintang {$bintang} (Parameter #{$param->id})");
                $this->line(str_repeat('=', 80));

                if ($evaluasi['status'] === 'admin_modified') {
                    $totalDilewati++;
                    $this->warn(" Status: [DILEWATI - DIUBAH ADMIN]");
                    $this->line(" - Alasan: " . $evaluasi['alasan']);
                    $this->line("");
                    continue;
                }

                if ($evaluasi['status'] === 'sudah_sesuai') {
                    $totalSudahSesuai++;
                    $this->info(" Status: [SUDAH SESUAI]");
                    $this->line(" - jumlah_eviden_minimum: {$param->jumlah_eviden_minimum}");
                    $this->line(" - slot_eviden: " . $this->formatSlotsSummary($param->slot_eviden));
                    $this->line("");
                    continue;
                }

                // Status perlu_diubah
                $totalDiperbarui++;
                $tagStatus = $isDryRun ? '[PERLU DISINKRONKAN]' : '[DISINKRONKAN]';
                $this->line(" Status: {$tagStatus}");
                $this->line(" - jumlah_eviden_minimum : {$param->jumlah_eviden_minimum} -> {$target['min_eviden']}");
                $this->line(" - slot_eviden :");
                $this->line("   Sebelum : " . $this->formatSlotsSummary($param->slot_eviden));
                $this->line("   Sesudah : " . $this->formatSlotsSummary($target['slots']));

                if (!$isDryRun) {
                    $param->jumlah_eviden_minimum = $target['min_eviden'];
                    $param->slot_eviden = $target['slots'];
                    $param->save();
                }

                $this->line("");
            }
        }

        $modeLabel = $isDryRun ? " (DRY-RUN)" : "";
        $this->info(str_repeat('-', 80));
        $this->info("Sinkronisasi master parameter selesai{$modeLabel}:");
        $this->info(" - Parameter perlu diperbarui : {$totalDiperbarui}");
        $this->info(" - Parameter sudah sesuai     : {$totalSudahSesuai}");
        $this->info(" - Parameter dilewati (admin) : {$totalDilewati}");
        if ($isDryRun) {
            $this->comment("Mode DRY-RUN aktif: tidak ada perubahan yang disimpan ke database.");
        }
        $this->info(str_repeat('-', 80));

        return 0;
    }

    /**
     * Evaluasi kondisi parameter terhadap nilai lama dan nilai target.
     */
    protected function evaluasiParameter(Parameter $param, array $target): array
    {
        $currentMin = (int) $param->jumlah_eviden_minimum;
        $targetMin = (int) $target['min_eviden'];
        $allowedOldMins = array_map('intval', $target['allowed_old_mins'] ?? [1]);

        $currentSlots = is_string($param->slot_eviden)
            ? json_decode($param->slot_eviden, true)
            : ($param->slot_eviden ?? []);
        if (!is_array($currentSlots)) {
            $currentSlots = [];
        }

        $targetSlots = $target['slots'];

        // 1. Cek proteksi admin pada jumlah_eviden_minimum
        $isMinSamaTarget = ($currentMin === $targetMin);
        $isMinSamaOld = in_array($currentMin, $allowedOldMins, true);

        if (!$isMinSamaTarget && !$isMinSamaOld) {
            return [
                'status' => 'admin_modified',
                'alasan' => "Nilai jumlah_eviden_minimum ({$currentMin}) berbeda dari nilai default lama (" . implode(', ', $allowedOldMins) . ") maupun nilai target ({$targetMin})."
            ];
        }

        // 2. Cek proteksi admin pada slot_eviden
        if (isset($target['cek_admin_slots'])) {
            $cekSlots = ($target['cek_admin_slots'])($currentSlots, $targetSlots);
            if ($cekSlots !== true) {
                return [
                    'status' => 'admin_modified',
                    'alasan' => $cekSlots
                ];
            }
        }

        // 3. Cek apakah sudah sesuai
        $slotsIdentik = $this->areSlotsIdentical($currentSlots, $targetSlots);
        if ($isMinSamaTarget && $slotsIdentik) {
            return ['status' => 'sudah_sesuai'];
        }

        return ['status' => 'perlu_diubah'];
    }

    /**
     * Bandingkan dua array slot apakah identik (kode, label, min).
     */
    protected function areSlotsIdentical(array $a, array $b): bool
    {
        if (count($a) !== count($b)) {
            return false;
        }

        foreach ($a as $i => $slotA) {
            $slotB = $b[$i] ?? null;
            if (!$slotB) {
                return false;
            }
            if (($slotA['kode'] ?? '') !== ($slotB['kode'] ?? '')) {
                return false;
            }
            if (($slotA['label'] ?? '') !== ($slotB['label'] ?? '')) {
                return false;
            }
            if ((int)($slotA['min'] ?? 0) !== (int)($slotB['min'] ?? 0)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Format ringkas daftar slot untuk log output.
     */
    protected function formatSlotsSummary($slots): string
    {
        if (is_string($slots)) {
            $slots = json_decode($slots, true) ?: [];
        }
        if (empty($slots) || !is_array($slots)) {
            return '(tidak ada slot terkonfigurasi)';
        }

        $parts = [];
        foreach ($slots as $s) {
            $kode = $s['kode'] ?? '-';
            $label = $s['label'] ?? '-';
            $min = $s['min'] ?? 0;
            $parts[] = "[{$kode}: {$label} (min: {$min})]";
        }

        return implode(', ', $parts);
    }

    /**
     * Seluruh aturan target 2026 per indikator dan bintang.
     */
    protected function dapatkanDefinisiAturan2026(): array
    {
        return [
            // 1. Indikator 3 Dukungan Anggaran: min B1=1, B2=1, B3=3; slot min mengikuti
            3 => [
                1 => [
                    'min_eviden' => 1,
                    'allowed_old_mins' => [0, 1],
                    'slots' => [
                        ['kode' => 'anggaran_t0', 'label' => 'Dokumen Anggaran', 'format' => ['pdf'], 'min' => 1, 'per_tahun' => true, 'tahun_syarat' => 'T-0']
                    ],
                ],
                2 => [
                    'min_eviden' => 1,
                    'allowed_old_mins' => [1],
                    'slots' => [
                        ['kode' => 'anggaran_t1_t2', 'label' => 'Dokumen Anggaran', 'format' => ['pdf'], 'min' => 1, 'per_tahun' => true, 'tahun_syarat' => 'T-1/T-2']
                    ],
                ],
                3 => [
                    'min_eviden' => 3,
                    'allowed_old_mins' => [1, 3],
                    'slots' => [
                        ['kode' => 'anggaran_t0_t1_t2', 'label' => 'Dokumen Anggaran', 'format' => ['pdf'], 'min' => 3, 'per_tahun' => true, 'tahun_syarat' => 'T-0,T-1,T-2']
                    ],
                ],
            ],

            // 2. Indikator 5 Integrasi RKPD: min B1=1, B2=2, B3=3
            5 => [
                1 => [
                    'min_eviden' => 1,
                    'allowed_old_mins' => [1],
                    'slots' => [
                        ['kode' => 'rkpd_t1_t2', 'label' => 'Dokumen RKPD', 'format' => ['pdf'], 'min' => 1, 'per_tahun' => true, 'tahun_syarat' => 'T-1/T-2']
                    ],
                ],
                2 => [
                    'min_eviden' => 2,
                    'allowed_old_mins' => [1, 2],
                    'slots' => [
                        ['kode' => 'rkpd_t1_t2_both', 'label' => 'Dokumen RKPD', 'format' => ['pdf'], 'min' => 2, 'per_tahun' => true, 'tahun_syarat' => 'T-1,T-2']
                    ],
                ],
                3 => [
                    'min_eviden' => 3,
                    'allowed_old_mins' => [1, 3],
                    'slots' => [
                        ['kode' => 'rkpd_t0_t1_t2', 'label' => 'Dokumen RKPD', 'format' => ['pdf'], 'min' => 3, 'per_tahun' => true, 'tahun_syarat' => 'T-0,T-1,T-2']
                    ],
                ],
            ],

            // 3. Indikator 14 Replikasi: min B1=1, B2=2, B3=3
            14 => [
                1 => [
                    'min_eviden' => 1,
                    'allowed_old_mins' => [1],
                    'slots' => [
                        ['kode' => 'replikasi_1', 'label' => 'PKS/MoU Daerah 1', 'format' => ['pdf'], 'min' => 1, 'per_tahun' => false]
                    ],
                ],
                2 => [
                    'min_eviden' => 2,
                    'allowed_old_mins' => [1, 2],
                    'slots' => [
                        ['kode' => 'replikasi_1', 'label' => 'PKS/MoU Daerah 1', 'format' => ['pdf'], 'min' => 1, 'per_tahun' => false],
                        ['kode' => 'replikasi_2', 'label' => 'PKS/MoU Daerah 2', 'format' => ['pdf'], 'min' => 1, 'per_tahun' => false],
                    ],
                ],
                3 => [
                    'min_eviden' => 3,
                    'allowed_old_mins' => [1, 3],
                    'slots' => [
                        ['kode' => 'replikasi_1', 'label' => 'PKS/MoU Daerah 1', 'format' => ['pdf'], 'min' => 1, 'per_tahun' => false],
                        ['kode' => 'replikasi_2', 'label' => 'PKS/MoU Daerah 2', 'format' => ['pdf'], 'min' => 1, 'per_tahun' => false],
                        ['kode' => 'replikasi_3', 'label' => 'PKS/MoU Daerah 3', 'format' => ['pdf'], 'min' => 1, 'per_tahun' => false],
                    ],
                ],
            ],

            // 4. Indikator 11 Kuantitas Media: B1=1, B2=2, B3=3; semua slot min 0
            11 => [
                1 => [
                    'min_eviden' => 1,
                    'allowed_old_mins' => [1],
                    'slots' => [
                        ['kode' => 'media_tatapmuka', 'label' => 'Tatap Muka (Buku Tamu + Foto)', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                        ['kode' => 'media_hotline', 'label' => 'Hotline (Screenshot Email/No)', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                        ['kode' => 'media_medsos', 'label' => 'Media Sosial (Screenshot)', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                        ['kode' => 'media_daring', 'label' => 'Layanan Daring (Screenshot Web/App)', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                    ],
                ],
                2 => [
                    'min_eviden' => 2,
                    'allowed_old_mins' => [1, 2],
                    'slots' => [
                        ['kode' => 'media_tatapmuka', 'label' => 'Tatap Muka (Buku Tamu + Foto)', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                        ['kode' => 'media_hotline', 'label' => 'Hotline (Screenshot Email/No)', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                        ['kode' => 'media_medsos', 'label' => 'Media Sosial (Screenshot)', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                        ['kode' => 'media_daring', 'label' => 'Layanan Daring (Screenshot Web/App)', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                    ],
                ],
                3 => [
                    'min_eviden' => 3,
                    'allowed_old_mins' => [1, 3],
                    'slots' => [
                        ['kode' => 'media_tatapmuka', 'label' => 'Tatap Muka (Buku Tamu + Foto)', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                        ['kode' => 'media_hotline', 'label' => 'Hotline (Screenshot Email/No)', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                        ['kode' => 'media_medsos', 'label' => 'Media Sosial (Screenshot)', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                        ['kode' => 'media_daring', 'label' => 'Layanan Daring (Screenshot Web/App)', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                    ],
                ],
            ],

            // 5. Indikator 13 Integrasi Layanan: 2 slot (integrasi_daring, integrasi_luring) min 0, param min 1
            13 => [
                1 => [
                    'min_eviden' => 1,
                    'allowed_old_mins' => [1],
                    'slots' => [
                        ['kode' => 'integrasi_daring', 'label' => 'Picscreen dukungan aplikasi/medsos terintegrasi', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                        ['kode' => 'integrasi_luring', 'label' => 'Dokumen program/data terintegrasi', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                    ],
                    'cek_admin_slots' => function (array $current, array $target) {
                        if (empty($current)) return true;
                        $codes = array_column($current, 'kode');
                        if (count($codes) > 0 && !in_array('integrasi_daring', $codes) && !in_array('integrasi_luring', $codes)) {
                            return "Slot eviden telah diubah oleh Admin dengan kode kustom: " . implode(', ', $codes);
                        }
                        return true;
                    }
                ],
                2 => [
                    'min_eviden' => 1,
                    'allowed_old_mins' => [1],
                    'slots' => [
                        ['kode' => 'integrasi_daring', 'label' => 'Picscreen dukungan aplikasi/medsos terintegrasi', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                        ['kode' => 'integrasi_luring', 'label' => 'Dokumen program/data terintegrasi', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                    ],
                    'cek_admin_slots' => function (array $current, array $target) {
                        if (empty($current)) return true;
                        $codes = array_column($current, 'kode');
                        if (count($codes) > 0 && !in_array('integrasi_daring', $codes) && !in_array('integrasi_luring', $codes)) {
                            return "Slot eviden telah diubah oleh Admin dengan kode kustom: " . implode(', ', $codes);
                        }
                        return true;
                    }
                ],
                3 => [
                    'min_eviden' => 1,
                    'allowed_old_mins' => [1],
                    'slots' => [
                        ['kode' => 'integrasi_daring', 'label' => 'Picscreen dukungan aplikasi/medsos terintegrasi', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                        ['kode' => 'integrasi_luring', 'label' => 'Dokumen program/data terintegrasi', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 0, 'per_tahun' => false],
                    ],
                    'cek_admin_slots' => function (array $current, array $target) {
                        if (empty($current)) return true;
                        $codes = array_column($current, 'kode');
                        if (count($codes) > 0 && !in_array('integrasi_daring', $codes) && !in_array('integrasi_luring', $codes)) {
                            return "Slot eviden telah diubah oleh Admin dengan kode kustom: " . implode(', ', $codes);
                        }
                        return true;
                    }
                ],
            ],

            // 6. Indikator 16 Kemanfaatan: slot kemanfaatan_bukti min 1, param min 1
            16 => [
                1 => [
                    'min_eviden' => 1,
                    'allowed_old_mins' => [1],
                    'slots' => [
                        ['kode' => 'kemanfaatan_bukti', 'label' => 'Daftar penerima manfaat / laporan belanja / rekapitulasi / laporan keuangan', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 1, 'per_tahun' => false],
                    ],
                    'cek_admin_slots' => function (array $current, array $target) {
                        if (empty($current)) return true;
                        $codes = array_column($current, 'kode');
                        if (count($codes) > 0 && !in_array('kemanfaatan_bukti', $codes)) {
                            return "Slot eviden telah diubah oleh Admin dengan kode kustom: " . implode(', ', $codes);
                        }
                        return true;
                    }
                ],
                2 => [
                    'min_eviden' => 1,
                    'allowed_old_mins' => [1],
                    'slots' => [
                        ['kode' => 'kemanfaatan_bukti', 'label' => 'Daftar penerima manfaat / laporan belanja / rekapitulasi / laporan keuangan', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 1, 'per_tahun' => false],
                    ],
                    'cek_admin_slots' => function (array $current, array $target) {
                        if (empty($current)) return true;
                        $codes = array_column($current, 'kode');
                        if (count($codes) > 0 && !in_array('kemanfaatan_bukti', $codes)) {
                            return "Slot eviden telah diubah oleh Admin dengan kode kustom: " . implode(', ', $codes);
                        }
                        return true;
                    }
                ],
                3 => [
                    'min_eviden' => 1,
                    'allowed_old_mins' => [1],
                    'slots' => [
                        ['kode' => 'kemanfaatan_bukti', 'label' => 'Daftar penerima manfaat / laporan belanja / rekapitulasi / laporan keuangan', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 1, 'per_tahun' => false],
                    ],
                    'cek_admin_slots' => function (array $current, array $target) {
                        if (empty($current)) return true;
                        $codes = array_column($current, 'kode');
                        if (count($codes) > 0 && !in_array('kemanfaatan_bukti', $codes)) {
                            return "Slot eviden telah diubah oleh Admin dengan kode kustom: " . implode(', ', $codes);
                        }
                        return true;
                    }
                ],
            ],

            // 7. Indikator 17 Kecepatan: label slot kecepatan_dok diperbarui
            17 => [
                1 => [
                    'min_eviden' => 1,
                    'allowed_old_mins' => [1],
                    'slots' => [
                        ['kode' => 'kecepatan_dok', 'label' => 'Dokumen/laporan/proposal inovasi (tahapan dan durasi penciptaan)', 'format' => ['pdf'], 'min' => 1, 'per_tahun' => false],
                    ],
                    'cek_admin_slots' => function (array $current, array $target) {
                        if (empty($current)) return true;
                        $label = $current[0]['label'] ?? '';
                        $oldLabel = 'Dokumen/Laporan/Proposal Tahapan';
                        $targetLabel = 'Dokumen/laporan/proposal inovasi (tahapan dan durasi penciptaan)';
                        if ($label !== '' && $label !== $oldLabel && $label !== $targetLabel) {
                            return "Label slot telah diubah oleh Admin menjadi: '{$label}'";
                        }
                        return true;
                    }
                ],
                2 => [
                    'min_eviden' => 1,
                    'allowed_old_mins' => [1],
                    'slots' => [
                        ['kode' => 'kecepatan_dok', 'label' => 'Dokumen/laporan/proposal inovasi (tahapan dan durasi penciptaan)', 'format' => ['pdf'], 'min' => 1, 'per_tahun' => false],
                    ],
                    'cek_admin_slots' => function (array $current, array $target) {
                        if (empty($current)) return true;
                        $label = $current[0]['label'] ?? '';
                        $oldLabel = 'Dokumen/Laporan/Proposal Tahapan';
                        $targetLabel = 'Dokumen/laporan/proposal inovasi (tahapan dan durasi penciptaan)';
                        if ($label !== '' && $label !== $oldLabel && $label !== $targetLabel) {
                            return "Label slot telah diubah oleh Admin menjadi: '{$label}'";
                        }
                        return true;
                    }
                ],
                3 => [
                    'min_eviden' => 1,
                    'allowed_old_mins' => [1],
                    'slots' => [
                        ['kode' => 'kecepatan_dok', 'label' => 'Dokumen/laporan/proposal inovasi (tahapan dan durasi penciptaan)', 'format' => ['pdf'], 'min' => 1, 'per_tahun' => false],
                    ],
                    'cek_admin_slots' => function (array $current, array $target) {
                        if (empty($current)) return true;
                        $label = $current[0]['label'] ?? '';
                        $oldLabel = 'Dokumen/Laporan/Proposal Tahapan';
                        $targetLabel = 'Dokumen/laporan/proposal inovasi (tahapan dan durasi penciptaan)';
                        if ($label !== '' && $label !== $oldLabel && $label !== $targetLabel) {
                            return "Label slot telah diubah oleh Admin menjadi: '{$label}'";
                        }
                        return true;
                    }
                ],
            ],
        ];
    }
}
