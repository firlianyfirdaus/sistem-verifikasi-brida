<?php

namespace App\Console\Commands;

use App\Models\Indikator;
use App\Models\Parameter;
use Database\Seeders\IndikatorSeeder;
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
    protected $description = 'Sinkronkan data master (slot eviden, status wajib, teks kriteria, slot bimtek, varian Dampak) dengan pedoman BSKDN 2026 secara idempoten';

    /**
     * Nilai bawaan seeder sebelum pedoman BSKDN 2026 (commit Tahap 7C).
     * Nilai di DB hanya diganti bila masih sama dengan nilai lama ini; nilai lain dianggap ubahan admin.
     */
    protected const WAJIB_LAMA = [1 => true, 2 => false, 3 => true, 8 => true, 16 => true, 17 => false, 20 => true];

    protected const DEFINISI_LAMA = [
        2 => 'Jumlah SDM yang mengelola inovasi (tahun terakhir).',
        8 => 'Jumlah perangkat daerah yang terlibat dalam penerapan inovasi.',
        20 => 'Kualitas inovasi daerah dapat dibuktikan dengan video penerapan.',
    ];

    /**
     * Nama indikator sebelum penamaan Lampiran II dan Kick Off IID 2026 (Tahap 8A). Diganti hanya bila
     * nama di DB masih sama dengan nama lama ini; nama lain dianggap ubahan admin.
     */
    protected const NAMA_LAMA = [
        2 => 'Ketersediaan SDM Terhadap Inovasi Daerah',
        11 => 'Kuantitas / Jumlah Media Informasi Layanan',
        13 => 'Integrasi Layanan',
        19 => 'Monitoring & Evaluasi Inovasi Daerah',
        20 => 'Kualitas Inovasi Daerah',
    ];

    protected const KRITERIA_LAMA = [
        1 => [1 => 'SK Kepala Perangkat Daerah', 2 => 'SK Kepala Daerah', 3 => 'Peraturan Kepala Daerah / Peraturan Daerah'],
        2 => [1 => '1 - 10', 2 => '11 - 30', 3 => 'Lebih dari 30'],
        3 => [
            1 => 'Anggaran dialokasikan pada kegiatan penerapan inovasi di T-0 (Tahun berjalan)',
            2 => 'Anggaran dialokasikan pada kegiatan penerapan inovasi di T-1 atau T-2',
            3 => 'Anggaran dialokasikan pada kegiatan penerapan inovasi di T-0, T-1 dan T-2',
        ],
        4 => [
            1 => 'Dalam 2 tahun terakhir pernah 1 kali kegiatan transfer pengetahuan (Bimtek, sharing, FGD, atau kegiatan transfer pengetahuan yang lain)',
            2 => 'Dalam 2 tahun terakhir pernah 2 kali bimtek (Bimtek, training dan TOT)',
            3 => 'Dalam 2 tahun terakhir pernah lebih dari 2 kali bimtek (Bimtek, training dan TOT)',
        ],
        6 => [1 => 'Inovasi melibatkan 3 aktor', 2 => 'Inovasi melibatkan 4 aktor', 3 => 'Inovasi melibatkan lebih dari 5 aktor'],
        7 => [
            1 => 'Ada pelaksana namun tidak ditetapkan dengan SK Kepala Perangkat Daerah',
            2 => 'Ada pelaksana dan ditetapkan dengan SK Kepala Perangkat Daerah',
            3 => 'Ada pelaksana dan ditetapkan dengan SK Kepala Daerah',
        ],
        8 => [1 => 'Inovasi melibatkan 1-2 Perangkat Daerah atau lebih', 3 => 'Inovasi melibatkan 5 atau lebih Perangkat Daerah'],
        9 => [
            1 => 'Foto kegiatan yang berlatar belakang spanduk kegiatan inovasi yang diterapkan',
            2 => 'Konten melalui media sosial',
            3 => 'Media berita',
        ],
        16 => [
            1 => '1-100 Orang / 5-20% Unit / 0,1-10% Efisiensi / 0,1-49,99% Pendapatan / 1-100 Produk',
            2 => '101-200 Orang / 20,1-50% Unit / 10,1-20% Efisiensi / 50-99,99% Pendapatan / 101-200 Produk',
            3 => '201 Orang Keatas / >50% Unit / >20,1% Efisiensi / >100% Pendapatan / >201 Produk',
        ],
        18 => [2 => '51% s.d. 85%', 3 => '≥ 86%'],
    ];

    /** Kode slot bimtek bawaan lama per bintang (tanpa slot sertifikat). */
    protected const SLOT_BIMTEK_LAMA = [
        1 => ['bimtek_1_sk', 'bimtek_1_hadir', 'bimtek_1_undang'],
        2 => ['bimtek_1_sk', 'bimtek_1_hadir', 'bimtek_1_undang', 'bimtek_2_sk', 'bimtek_2_hadir', 'bimtek_2_undang'],
        3 => ['bimtek_1_sk', 'bimtek_1_hadir', 'bimtek_1_undang', 'bimtek_2_sk', 'bimtek_2_hadir', 'bimtek_2_undang', 'bimtek_3_sk', 'bimtek_3_hadir', 'bimtek_3_undang'],
    ];

    protected const VARIAN_KEMANFAATAN_LAMA = ['Jumlah Penerima Manfaat', '% Peningkatan Jumlah Unit', 'Efisiensi Belanja', 'Peningkatan Pendapatan', 'Jumlah Produk'];

    protected int $masterDiubah = 0;
    protected int $masterSesuai = 0;
    protected int $masterDilewati = 0;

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

        $this->sinkronMasterBskdn2026($isDryRun);

        $modeLabel = $isDryRun ? " (DRY-RUN)" : "";
        $this->info(str_repeat('-', 80));
        $this->info("Sinkronisasi master parameter selesai{$modeLabel}:");
        $this->info(" - Parameter perlu diperbarui : {$totalDiperbarui}");
        $this->info(" - Parameter sudah sesuai     : {$totalSudahSesuai}");
        $this->info(" - Parameter dilewati (admin) : {$totalDilewati}");
        $this->info(" - Master BSKDN 2026 diperbarui: {$this->masterDiubah}");
        $this->info(" - Master BSKDN 2026 sesuai    : {$this->masterSesuai}");
        $this->info(" - Master BSKDN 2026 dilewati  : {$this->masterDilewati}");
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
                        ['kode' => 'kemanfaatan_bukti', 'label' => 'Daftar penerima manfaat / laporan belanja / rekapitulasi / laporan keuangan / kajian dampak', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 1, 'per_tahun' => false],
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
                        ['kode' => 'kemanfaatan_bukti', 'label' => 'Daftar penerima manfaat / laporan belanja / rekapitulasi / laporan keuangan / kajian dampak', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 1, 'per_tahun' => false],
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
                        ['kode' => 'kemanfaatan_bukti', 'label' => 'Daftar penerima manfaat / laporan belanja / rekapitulasi / laporan keuangan / kajian dampak', 'format' => ['pdf', 'jpg', 'jpeg', 'png'], 'min' => 1, 'per_tahun' => false],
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

    /**
     * Bagian 2: status wajib, definisi, teks kriteria, slot bimtek dan varian Dampak
     * menurut Lampiran II Surat 400.10.11/1887/BSKDN. Target dibaca dari IndikatorSeeder::data().
     */
    protected function sinkronMasterBskdn2026(bool $isDryRun): void
    {
        $this->masterDiubah = $this->masterSesuai = $this->masterDilewati = 0;
        $target = collect(IndikatorSeeder::data())->keyBy('nomor_urut');

        $this->line(str_repeat('=', 80));
        $this->line('Master indikator menurut pedoman BSKDN 2026');
        $this->line(str_repeat('=', 80));

        $indikators = Indikator::where('tahun_berlaku', IndikatorSeeder::TAHUN)
            ->with('parameters')->orderBy('nomor_urut')->get();

        foreach ($indikators as $indikator) {
            $nomor = (int) $indikator->nomor_urut;
            $t = $target->get($nomor);
            if (! $t) {
                continue;
            }

            if (array_key_exists($nomor, self::WAJIB_LAMA)) {
                $this->terapkan($isDryRun, "Indikator {$nomor} wajib",
                    (bool) $indikator->wajib, self::WAJIB_LAMA[$nomor], (bool) $t['wajib'],
                    fn ($v) => $indikator->forceFill(['wajib' => $v])->save(),
                    fn ($v) => $v ? 'ya' : 'tidak');
            }

            if (isset(self::NAMA_LAMA[$nomor])) {
                $this->terapkan($isDryRun, "Indikator {$nomor} nama",
                    (string) $indikator->nama, self::NAMA_LAMA[$nomor], $t['nama'],
                    fn ($v) => $indikator->forceFill(['nama' => $v])->save());
            }

            if (isset(self::DEFINISI_LAMA[$nomor])) {
                $this->terapkan($isDryRun, "Indikator {$nomor} definisi operasional",
                    (string) $indikator->definisi_operasional, self::DEFINISI_LAMA[$nomor], $t['definisi_operasional'],
                    fn ($v) => $indikator->forceFill(['definisi_operasional' => $v])->save());
            }

            foreach ($indikator->parameters->where('tahun_berlaku', IndikatorSeeder::TAHUN) as $param) {
                $b = (int) $param->level_bintang;

                if (isset(self::KRITERIA_LAMA[$nomor][$b]) && isset($t['kriteria'][$b])) {
                    $this->terapkan($isDryRun, "Indikator {$nomor} bintang {$b} kriteria",
                        (string) $param->kriteria_teks, self::KRITERIA_LAMA[$nomor][$b], $t['kriteria'][$b],
                        fn ($v) => $param->forceFill(['kriteria_teks' => $v])->save());
                }

                if ($nomor === 4 && isset($t['slots'][$b])) {
                    $this->sinkronSlotBimtek($isDryRun, $param, $b, array_values($t['slots'][$b]));
                }

                if ($nomor === 16 && isset($t['varians']['Dampak'])) {
                    $this->sinkronVarianDampak($isDryRun, $param, $b, $t['varians']['Dampak']);
                }
            }
        }
        $this->line('');
    }

    /**
     * Ganti satu nilai bila masih sama dengan nilai lama; lewati bila sudah diubah admin.
     */
    protected function terapkan(bool $isDryRun, string $nama, mixed $sekarang, mixed $lama, mixed $baru, callable $simpan, ?callable $format = null): void
    {
        $format ??= fn ($v) => "'{$v}'";

        if ($sekarang === $baru) {
            $this->masterSesuai++;

            return;
        }
        if ($sekarang !== $lama) {
            $this->masterDilewati++;
            $this->warn(" [DILEWATI - DIUBAH ADMIN] {$nama}: {$format($sekarang)}");

            return;
        }

        $this->masterDiubah++;
        $this->line(' '.($isDryRun ? '[PERLU DISINKRONKAN]' : '[DISINKRONKAN]')." {$nama}: {$format($lama)} -> {$format($baru)}");
        if (! $isDryRun) {
            $simpan($baru);
        }
    }

    protected function sinkronSlotBimtek(bool $isDryRun, Parameter $param, int $b, array $targetSlots): void
    {
        $sekarang = is_string($param->slot_eviden) ? (json_decode($param->slot_eviden, true) ?: []) : ($param->slot_eviden ?? []);
        $kode = array_column($sekarang, 'kode');
        $kodeTarget = array_column($targetSlots, 'kode');

        if ($this->areSlotsIdentical($sekarang, $targetSlots)) {
            $this->masterSesuai++;

            return;
        }
        if ($kode !== self::SLOT_BIMTEK_LAMA[$b] && $kode !== $kodeTarget) {
            $this->masterDilewati++;
            $this->warn(" [DILEWATI - DIUBAH ADMIN] Indikator 4 bintang {$b} slot: ".implode(', ', $kode));

            return;
        }

        $this->masterDiubah++;
        $this->line(' '.($isDryRun ? '[PERLU DISINKRONKAN]' : '[DISINKRONKAN]')." Indikator 4 bintang {$b} slot: + sertifikat, label SK Kegiatan/Surat Tugas");
        if (! $isDryRun) {
            $param->slot_eviden = $targetSlots;
            $param->save();
        }
    }

    protected function sinkronVarianDampak(bool $isDryRun, Parameter $param, int $b, array $dampak): void
    {
        $varian = is_string($param->varian) ? json_decode($param->varian, true) : $param->varian;
        $varian = is_array($varian) ? $varian : [];
        $kunci = array_keys($varian);

        if (array_key_exists('Dampak', $varian)) {
            $this->masterSesuai++;

            return;
        }
        if ($kunci !== self::VARIAN_KEMANFAATAN_LAMA) {
            $this->masterDilewati++;
            $this->warn(" [DILEWATI - DIUBAH ADMIN] Indikator 16 bintang {$b} varian: ".($kunci ? implode(', ', $kunci) : '(kosong)'));

            return;
        }

        $this->masterDiubah++;
        $this->line(' '.($isDryRun ? '[PERLU DISINKRONKAN]' : '[DISINKRONKAN]')." Indikator 16 bintang {$b} varian: + Dampak");
        if (! $isDryRun) {
            $varian['Dampak'] = $dampak;
            $param->varian = json_encode($varian);
            $param->save();
        }
    }
}
