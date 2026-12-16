<?php

namespace App\Services;

use App\Models\DokumenEviden;
use App\Models\KlaimIndikator;
use App\Models\Parameter;
use Illuminate\Support\Collection;

class SlotEvidenService
{
    /**
     * Ekstrak 4-digit tahun (20xx) dari teks judul/label bukti di laporan.
     * Mengembalikan null jika tidak ada pola tahun.
     */
    public static function ekstrakTahun(?string $teks): ?int
    {
        if (!$teks) {
            return null;
        }

        // 1. Pola eksplisit "tahun 20xx" atau "thn. 20xx"
        if (preg_match('/(?:tahun|thn)\.?\s*(20\d{2})\b/i', $teks, $matches)) {
            return (int) $matches[1];
        }

        // 2. Pola 4 digit tahun 20xx berdiri sendiri (bukan bagian dari tanggal YYYY-MM-DD atau hash)
        // Contoh: "SK 2025", "TAHUN 2025", "INOVASI 2024"
        if (preg_match('/(?<![\d\-_])(20\d{2})(?![\d\-_])/', $teks, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * Apakah konfigurasi slot ini bertipe ber-tahun (mis. anggaran_*, rkpd_*).
     */
    public static function isSlotBerTahun(array $slots): bool
    {
        foreach ($slots as $s) {
            $kode = strtolower($s['kode'] ?? '');
            if (str_contains($kode, 't0') || str_contains($kode, 't1') || str_contains($kode, 't2')) {
                return true;
            }
        }
        return false;
    }

    /**
     * Tentukan daftar tahun yang diterima oleh sebuah kode slot berdasarkan tahun ukur inovasi.
     * T-0 = tahun ukur, T-1 = tahun ukur - 1, T-2 = tahun ukur - 2.
     */
    public static function tahunDiterimaSlot(string $kodeSlot, int $tahunUkur): array
    {
        $kode = strtolower($kodeSlot);
        $years = [];
        if (str_contains($kode, 't0')) {
            $years[] = $tahunUkur;
        }
        if (str_contains($kode, 't1')) {
            $years[] = $tahunUkur - 1;
        }
        if (str_contains($kode, 't2')) {
            $years[] = $tahunUkur - 2;
        }
        return array_unique($years);
    }

    /**
     * Apakah konfigurasi slot ini bertipe ber-nomor berurutan (mis. replikasi_N, bimtek_N_*).
     */
    public static function isSlotBerNomor(array $slots): bool
    {
        foreach ($slots as $s) {
            $kode = strtolower($s['kode'] ?? '');
            if (str_starts_with($kode, 'replikasi_') || str_starts_with($kode, 'bimtek_')) {
                return true;
            }
        }
        return false;
    }

    /**
     * Cari slot berdasarkan substring pada kodenya.
     */
    public static function findSlotWithPattern(array $slots, string $pattern): ?string
    {
        $lowerPattern = strtolower($pattern);
        foreach ($slots as $s) {
            if (str_contains(strtolower($s['kode'] ?? ''), $lowerPattern)) {
                return $s['kode'];
            }
        }
        return null;
    }

    /**
     * Ambil definisi slot berdasarkan kodenya.
     */
    public static function findSlotByCode(array $slots, string $code): ?array
    {
        foreach ($slots as $s) {
            if (($s['kode'] ?? '') === $code) {
                return $s;
            }
        }
        return null;
    }

    /**
     * Pencocokan kata kunci kuat untuk berkas berslot NULL pada slot lain (kategori c).
     * Hanya mengembalikan kode slot jika ada kecocokan kata kunci yang kuat; bila ragu, kembalikan NULL.
     */
    public static function cocokkanSlotTeksKuat(array $slots, string $labelBukti): ?string
    {
        if (empty($slots)) {
            return null;
        }

        $lower = strtolower(trim($labelBukti));
        if ($lower === '') {
            return null;
        }

        // Jika hanya ada 1 slot yang dikonfigurasi pada parameter
        if (count($slots) === 1) {
            $s = $slots[0];
            $kode = strtolower($s['kode'] ?? '');

            if (str_contains($kode, 'regulasi') || str_contains($kode, 'perda')) {
                if (str_contains($lower, 'perda') || str_contains($lower, 'peraturan') || str_contains($lower, 'sk') || str_contains($lower, 'penetapan') || str_contains($lower, 'keputusan') || str_contains($lower, 'surat keputusan')) {
                    return $s['kode'];
                }
            } elseif (str_contains($kode, 'sk_sdm') || str_contains($kode, 'sdm')) {
                if (str_contains($lower, 'sdm') || str_contains($lower, 'pengelola') || str_contains($lower, 'tim') || str_contains($lower, 'sk') || str_contains($lower, 'orang')) {
                    return $s['kode'];
                }
            } elseif (str_contains($kode, 'pedoman')) {
                if (str_contains($lower, 'pedoman') || str_contains($lower, 'panduan') || str_contains($lower, 'manual') || str_contains($lower, 'petunjuk') || str_contains($lower, 'sop') || str_contains($lower, 'buku')) {
                    return $s['kode'];
                }
            } elseif (str_contains($kode, 'aktor')) {
                if (str_contains($lower, 'aktor') || str_contains($lower, 'pemangku') || str_contains($lower, 'stakeholder') || str_contains($lower, 'sk') || str_contains($lower, 'pihak')) {
                    return $s['kode'];
                }
            } elseif (str_contains($kode, 'pelaksana')) {
                if (str_contains($lower, 'pelaksana') || str_contains($lower, 'tim') || str_contains($lower, 'sk') || str_contains($lower, 'penetapan')) {
                    return $s['kode'];
                }
            } elseif (str_contains($kode, 'jejaring')) {
                if (str_contains($lower, 'jejaring') || str_contains($lower, 'mou') || str_contains($lower, 'pks') || str_contains($lower, 'kerjasama') || str_contains($lower, 'perangkat daerah')) {
                    return $s['kode'];
                }
            } elseif (str_contains($kode, 'kemudahan') || str_contains($kode, 'sop')) {
                if (str_contains($lower, 'sop') || str_contains($lower, 'standar') || str_contains($lower, 'alur') || str_contains($lower, 'prosedur')) {
                    return $s['kode'];
                }
            } elseif (str_contains($kode, 'kecepatan')) {
                if (str_contains($lower, 'kecepatan') || str_contains($lower, 'waktu') || str_contains($lower, 'sop') || str_contains($lower, 'laporan')) {
                    return $s['kode'];
                }
            } elseif (str_contains($kode, 'monev')) {
                if (str_contains($lower, 'monev') || str_contains($lower, 'monitoring') || str_contains($lower, 'evaluasi') || str_contains($lower, 'pengukuran')) {
                    return $s['kode'];
                }
            } elseif (str_contains($kode, 'video')) {
                if (str_contains($lower, 'video') || str_contains($lower, 'youtube') || str_contains($lower, '.mp4')) {
                    return $s['kode'];
                }
            } elseif (str_contains($kode, 'kemanfaatan')) {
                if (str_contains($lower, 'manfaat') || str_contains($lower, 'penerima') || str_contains($lower, 'belanja') || str_contains($lower, 'keuangan') || str_contains($lower, 'rekapitulasi') || str_contains($lower, 'pengguna') || str_contains($lower, 'orang') || str_contains($lower, 'produk') || str_contains($lower, 'unit') || str_contains($lower, 'laporan') || str_contains($lower, 'daftar')) {
                    return $s['kode'];
                }
            } else {
                $slotLabel = strtolower($s['label'] ?? '');
                if (($kode !== '' && str_contains($lower, $kode)) || ($slotLabel !== '' && str_contains($lower, $slotLabel))) {
                    return $s['kode'];
                }
            }

            return null;
        }

        // Jika terdapat beberapa slot pada parameter (mis. pengaduan_*, sos_*, media_*, alat_*)
        foreach ($slots as $s) {
            $kode = strtolower($s['kode'] ?? '');

            // Pengaduan
            if ($kode === 'pengaduan_rekap') {
                if (str_contains($lower, 'rekap') || str_contains($lower, 'rasio') || str_contains($lower, '100%') || str_contains($lower, 'persentase') || str_contains($lower, 'tabel')) {
                    return $s['kode'];
                }
            } elseif ($kode === 'pengaduan_foto') {
                if (str_contains($lower, 'foto') || str_contains($lower, 'screenshot') || str_contains($lower, 'gambar') || str_contains($lower, 'dokumentasi')) {
                    return $s['kode'];
                }
            }

            // Sosialisasi
            if ($kode === 'sos_spanduk') {
                if (str_contains($lower, 'spanduk') || str_contains($lower, 'banner') || str_contains($lower, 'baliho') || str_contains($lower, 'poster')) {
                    return $s['kode'];
                }
            } elseif ($kode === 'sos_medsos') {
                if (str_contains($lower, 'medsos') || str_contains($lower, 'sosial') || str_contains($lower, 'instagram') || str_contains($lower, 'facebook') || str_contains($lower, 'youtube') || str_contains($lower, 'tiktok')) {
                    return $s['kode'];
                }
            } elseif ($kode === 'sos_berita') {
                if (str_contains($lower, 'berita') || str_contains($lower, 'koran') || str_contains($lower, 'media online') || str_contains($lower, 'media cetak') || str_contains($lower, 'portal berita')) {
                    return $s['kode'];
                }
            }

            // Media Layanan
            if ($kode === 'media_tatapmuka') {
                // IID 2026: media manual dibuktikan dengan buku tamu dan foto pertemuan pelayanan.
                if (str_contains($lower, 'tatap') || str_contains($lower, 'buku tamu') || str_contains($lower, 'ruang layanan') || str_contains($lower, 'manual') || str_contains($lower, 'luring') || str_contains($lower, 'pertemuan')) {
                    return $s['kode'];
                }
            } elseif ($kode === 'media_hotline') {
                if (str_contains($lower, 'hotline') || str_contains($lower, 'call center') || str_contains($lower, 'telepon') || str_contains($lower, 'no. hp') || str_contains($lower, 'whatsapp') || str_contains($lower, 'email')) {
                    return $s['kode'];
                }
            } elseif ($kode === 'media_medsos') {
                if (str_contains($lower, 'medsos') || str_contains($lower, 'media sosial') || str_contains($lower, 'instagram') || str_contains($lower, 'facebook') || str_contains($lower, 'youtube')) {
                    return $s['kode'];
                }
            } elseif ($kode === 'media_daring') {
                if (str_contains($lower, 'daring') || str_contains($lower, 'web') || str_contains($lower, 'website') || str_contains($lower, 'aplikasi') || str_contains($lower, 'portal') || str_contains($lower, 'online')) {
                    return $s['kode'];
                }
            }

            // Alat Kerja
            if ($kode === 'alat_manual') {
                if (str_contains($lower, 'manual') || str_contains($lower, 'form') || str_contains($lower, 'kertas') || str_contains($lower, 'blangko')) {
                    return $s['kode'];
                }
            } elseif ($kode === 'alat_elektronik') {
                if (str_contains($lower, 'elektronik') || str_contains($lower, 'spreadsheet') || str_contains($lower, 'excel') || str_contains($lower, 'komputer')) {
                    return $s['kode'];
                }
            } elseif ($kode === 'alat_daring') {
                if (str_contains($lower, 'daring') || str_contains($lower, 'aplikasi') || str_contains($lower, 'web') || str_contains($lower, 'online') || str_contains($lower, 'cloud')) {
                    return $s['kode'];
                }
            }

            // Integrasi Layanan
            if ($kode === 'integrasi_daring') {
                if (str_contains($lower, 'daring') || str_contains($lower, 'aplikasi') || str_contains($lower, 'web') || str_contains($lower, 'online') || str_contains($lower, 'medsos') || str_contains($lower, 'picscreen') || str_contains($lower, 'screenshot')) {
                    return $s['kode'];
                }
            } elseif ($kode === 'integrasi_luring') {
                if (str_contains($lower, 'luring') || str_contains($lower, 'program') || str_contains($lower, 'data') || str_contains($lower, 'manual') || str_contains($lower, 'dokumen') || str_contains($lower, 'sop')) {
                    return $s['kode'];
                }
            }

            // Kemanfaatan
            if ($kode === 'kemanfaatan_bukti') {
                if (str_contains($lower, 'manfaat') || str_contains($lower, 'penerima') || str_contains($lower, 'belanja') || str_contains($lower, 'keuangan') || str_contains($lower, 'rekapitulasi') || str_contains($lower, 'pengguna') || str_contains($lower, 'orang') || str_contains($lower, 'produk') || str_contains($lower, 'unit') || str_contains($lower, 'pendapatan') || str_contains($lower, 'laporan') || str_contains($lower, 'daftar')) {
                    return $s['kode'];
                }
            }

            // Regulasi / Perda
            if (str_contains($kode, 'perda') || str_contains($kode, 'regulasi')) {
                if (str_contains($lower, 'perda') || str_contains($lower, 'peraturan') || str_contains($lower, 'sk') || str_contains($lower, 'penetapan') || str_contains($lower, 'keputusan') || str_contains($lower, 'surat keputusan')) {
                    return $s['kode'];
                }
            }

            // Kecocokan label atau kode slot secara eksplisit
            $slotLabel = strtolower($s['label'] ?? '');
            if ($kode !== '' && str_contains($lower, $kode)) {
                return $s['kode'];
            }
            if ($slotLabel !== '' && (str_contains($lower, $slotLabel) || (strlen($lower) >= 4 && str_contains($slotLabel, $lower)))) {
                return $s['kode'];
            }
        }

        return null;
    }

    /**
     * Hitung rencana alokasi slot dan tahun untuk seluruh dokumen pada klaim.
     * Mengembalikan array [dokumen_id => ['slot' => ?string, 'tahun' => ?int, 'manual' => bool]]
     */
    public static function tentukanTargetAlokasiKlaim(KlaimIndikator $klaim): array
    {
        $parameter = $klaim->parameter;
        if (!$parameter) {
            return [];
        }

        $slots = is_string($parameter->slot_eviden)
            ? json_decode($parameter->slot_eviden, true)
            : $parameter->slot_eviden;

        if (empty($slots) || !is_array($slots)) {
            return [];
        }

        $tahunUkur = (int) ($klaim->inovasi?->tahun_ukur ?? date('Y'));
        $dokumens = $klaim->dokumenEvidens()->with(['imporBukti', 'imporBaris'])->orderBy('id', 'asc')->get();

        $rencana = [];
        $validSlotCodes = array_filter(array_column($slots, 'kode'));

        // ========================================================
        // KATEGORI (a): Slot Ber-Tahun (anggaran_*, rkpd_*)
        // Cocokkan tahun_eviden relatif terhadap tahun_ukur;
        // tahun NULL atau tidak cocok -> slot NULL (Berkas Lainnya).
        // ========================================================
        if (self::isSlotBerTahun($slots)) {
            foreach ($dokumens as $dok) {
                $label = $dok->imporBukti?->label_bukti ?? $dok->nama_berkas;
                $tahun = self::ekstrakTahun((string)$label) ?? $dok->tahun_eviden;
                $newTahun = ($dok->is_diimpor || !empty($dok->id_impor_baris)) ? $tahun : $dok->tahun_eviden;

                if ($dok->is_dipindah_manual) {
                    $rencana[$dok->id] = [
                        'slot'   => $dok->slot,
                        'tahun'  => $newTahun,
                        'manual' => true,
                    ];
                    continue;
                }

                if ($tahun === null) {
                    $rencana[$dok->id] = [
                        'slot'   => null,
                        'tahun'  => $newTahun,
                        'manual' => false,
                    ];
                    continue;
                }

                $targetSlot = null;
                foreach ($slots as $s) {
                    $allowed = self::tahunDiterimaSlot($s['kode'] ?? '', $tahunUkur);
                    if (in_array((int)$tahun, $allowed, true)) {
                        $targetSlot = $s['kode'];
                        break;
                    }
                }

                $rencana[$dok->id] = [
                    'slot'   => $targetSlot,
                    'tahun'  => $newTahun,
                    'manual' => false,
                ];
            }

            return $rencana;
        }

        // ========================================================
        // KATEGORI (b): Slot Ber-Nomor Berurutan (bimtek_N_*, replikasi_N)
        // Dihitung ulang atas SEMUA berkas klaim itu (bukan hanya yang slot NULL).
        // Satu berkas utama per nomor slot berurutan.
        // Berkas melebihi jumlah slot parameter -> slot NULL.
        // ========================================================
        if (self::isSlotBerNomor($slots)) {
            // Subkasus b.1: Replikasi (replikasi_1, replikasi_2, replikasi_3, ...)
            $isReplikasi = !empty(array_filter($slots, fn($s) => str_starts_with($s['kode'] ?? '', 'replikasi_')));
            if ($isReplikasi) {
                $replikasiSlots = array_values(array_filter($slots, fn($s) => str_starts_with($s['kode'] ?? '', 'replikasi_')));
                $slotIdx = 0;

                foreach ($dokumens as $dok) {
                    $label = $dok->imporBukti?->label_bukti ?? $dok->nama_berkas;
                    $newTahun = ($dok->is_diimpor || !empty($dok->id_impor_baris)) ? self::ekstrakTahun((string)$label) : $dok->tahun_eviden;

                    if ($dok->is_dipindah_manual) {
                        $rencana[$dok->id] = [
                            'slot'   => $dok->slot,
                            'tahun'  => $newTahun,
                            'manual' => true,
                        ];
                        continue;
                    }

                    if ($slotIdx < count($replikasiSlots)) {
                        $targetSlot = $replikasiSlots[$slotIdx]['kode'];
                        $slotIdx++;
                    } else {
                        $targetSlot = null;
                    }

                    $rencana[$dok->id] = [
                        'slot'   => $targetSlot,
                        'tahun'  => $newTahun,
                        'manual' => false,
                    ];
                }

                return $rencana;
            }

            // Subkasus b.2: Bimtek Inovasi (bimtek_{k}_sk, bimtek_{k}_hadir, bimtek_{k}_undang)
            $isBimtek = !empty(array_filter($slots, fn($s) => str_starts_with($s['kode'] ?? '', 'bimtek_')));
            if ($isBimtek) {
                $activitySlots = [];
                $maxActivity = 0;
                foreach ($slots as $s) {
                    if (preg_match('/bimtek_(\d+)_/i', $s['kode'] ?? '', $m)) {
                        $actNum = (int) $m[1];
                        $activitySlots[$actNum][] = $s;
                        if ($actNum > $maxActivity) {
                            $maxActivity = $actNum;
                        }
                    }
                }

                // Dihitung ulang atas SEMUA berkas klaim:
                // Satu berkas SK utama per kegiatan (Kegiatan 1, 2, ..., maxActivity)
                $kegiatanSeq = 1;
                foreach ($dokumens as $dok) {
                    $label = $dok->imporBukti?->label_bukti ?? $dok->nama_berkas;
                    $newTahun = ($dok->is_diimpor || !empty($dok->id_impor_baris)) ? self::ekstrakTahun((string)$label) : $dok->tahun_eviden;

                    if ($dok->is_dipindah_manual) {
                        $rencana[$dok->id] = [
                            'slot'   => $dok->slot,
                            'tahun'  => $newTahun,
                            'manual' => true,
                        ];
                        continue;
                    }

                    $lowerLabel = strtolower((string)$label);

                    // Cek apakah ada nomor kegiatan eksplisit di judul (mis. "Kegiatan 2")
                    $targetKegiatan = null;
                    if (preg_match('/(?:kegiatan|bimtek)\s*([1-9])/i', (string)$label, $m)) {
                        $targetKegiatan = (int) $m[1];
                    } else {
                        $targetKegiatan = $kegiatanSeq;
                        $kegiatanSeq++;
                    }

                    if ($targetKegiatan > $maxActivity || !isset($activitySlots[$targetKegiatan])) {
                        $rencana[$dok->id] = [
                            'slot'   => null,
                            'tahun'  => $newTahun,
                            'manual' => false,
                        ];
                        continue;
                    }

                    $actSlots = $activitySlots[$targetKegiatan];
                    $targetSlot = null;

                    // Perlakuan slot pendamping:
                    // Jika ada kata kunci spesifik "hadir" / "presensi" -> bimtek_{k}_hadir
                    // Jika ada kata kunci spesifik "undang" -> bimtek_{k}_undang
                    // Jika tidak atau menyebut SK/ST/umum -> berkas utama bimtek_{k}_sk
                    if (str_contains($lowerLabel, 'hadir') || str_contains($lowerLabel, 'presensi')) {
                        $targetSlot = self::findSlotWithPattern($actSlots, 'hadir');
                    } elseif (str_contains($lowerLabel, 'undang')) {
                        $targetSlot = self::findSlotWithPattern($actSlots, 'undang');
                    } else {
                        $targetSlot = self::findSlotWithPattern($actSlots, 'sk') ?? ($actSlots[0]['kode'] ?? null);
                    }

                    $rencana[$dok->id] = [
                        'slot'   => $targetSlot,
                        'tahun'  => $newTahun,
                        'manual' => false,
                    ];
                }

                return $rencana;
            }
        }

        // ========================================================
        // KATEGORI (c): Slot Lain (regulasi, sk_sdm, sk_jejaring, aktor,
        // sk_pelaksana, sos_*, pedoman, pengaduan_*, media_*, alat_*, dst.)
        // Aturan A3d:
        // 1. Berkas yang SUDAH berada di slot valid TIDAK PERNAH dipindahkan keluar!
        // 2. Berkas berslot NULL hanya diisi bila ada kecocokan kata kunci yang kuat; bila ragu, biarkan NULL.
        // 3. Aturan "satu berkas per slot" DIHAPUS. Berkas ganda di satu slot diperbolehkan.
        // ========================================================
        foreach ($dokumens as $dok) {
            $label = $dok->imporBukti?->label_bukti ?? $dok->nama_berkas;
            $newTahun = ($dok->is_diimpor || !empty($dok->id_impor_baris)) ? self::ekstrakTahun((string)$label) : $dok->tahun_eviden;

            if ($dok->is_dipindah_manual) {
                $rencana[$dok->id] = [
                    'slot'   => $dok->slot,
                    'tahun'  => $newTahun,
                    'manual' => true,
                ];
                continue;
            }

            // 1. Berkas yang SUDAH berada di slot valid TIDAK PERNAH dipindahkan keluar
            if (!empty($dok->slot) && in_array($dok->slot, $validSlotCodes, true)) {
                $rencana[$dok->id] = [
                    'slot'   => $dok->slot,
                    'tahun'  => $newTahun,
                    'manual' => false,
                ];
                continue;
            }

            // 2. Berkas berslot NULL hanya diisi bila ada kecocokan kata kunci yang kuat; bila ragu, biarkan NULL
            $matchedSlot = self::cocokkanSlotTeksKuat($slots, (string)$label);

            $rencana[$dok->id] = [
                'slot'   => $matchedSlot,
                'tahun'  => $newTahun,
                'manual' => false,
            ];
        }

        return $rencana;
    }

    /**
     * Tentukan kode slot eviden untuk satu dokumen berdasarkan parameter indikator dan label bukti.
     * (Cadangan untuk panggilan tunggal tanpa konteks kolektif klaim).
     */
    public static function tentukanSlot(?Parameter $parameter, string $labelBukti, $baris = null): ?string
    {
        if (!$parameter || empty($parameter->slot_eviden)) {
            return null;
        }

        $slots = is_string($parameter->slot_eviden)
            ? json_decode($parameter->slot_eviden, true)
            : $parameter->slot_eviden;

        if (empty($slots) || !is_array($slots)) {
            return null;
        }

        return self::cocokkanSlotTeksKuat($slots, $labelBukti);
    }

    /**
     * Alokasikan slot dan tahun untuk seluruh dokumen pada sebuah klaim secara idempoten.
     * Mengembalikan jumlah dokumen yang diperbarui.
     */
    public static function alokasikanSlotKlaim(KlaimIndikator $klaim, bool $paksa = false): int
    {
        $rencana = self::tentukanTargetAlokasiKlaim($klaim);
        if (empty($rencana)) {
            return 0;
        }

        $updatedCount = 0;
        $dokumens = $klaim->dokumenEvidens;

        foreach ($dokumens as $dok) {
            if (!isset($rencana[$dok->id])) {
                continue;
            }

            $target = $rencana[$dok->id];
            $targetSlot = $target['slot'];
            $targetTahun = $target['tahun'];
            $perluUpdate = false;

            // Dokumen yang dipindah manual oleh inovator tidak diubah slotnya kecuali dipaksa
            if (!$target['manual'] || $paksa) {
                if ($dok->slot !== $targetSlot) {
                    $dok->slot = $targetSlot;
                    $perluUpdate = true;
                }
            }

            // Perbarui tahun eviden jika perlu
            if ($dok->tahun_eviden != $targetTahun) {
                $dok->tahun_eviden = $targetTahun;
                $perluUpdate = true;
            }

            if ($perluUpdate) {
                $dok->save();
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    /**
     * Logika pengelompokan tunggal untuk tampilan Inovator dan Verifikator.
     * Mengelompokkan dokumen ke dalam slot parameter aktif dan 'Berkas Lainnya'.
     *
     * @return array{slots: array, per_slot: array<string, Collection>, lainnya: Collection}
     */
    public static function kelompokkanDokumenPerSlot(KlaimIndikator $klaim): array
    {
        $parameter = $klaim->parameter;
        $slots = $parameter?->slot_eviden ?? [];
        if (is_string($slots)) {
            $slots = json_decode($slots, true) ?: [];
        }

        $slotCodes = !empty($slots) && is_array($slots) ? array_filter(array_column($slots, 'kode')) : [];

        $dokumens = $klaim->dokumenEvidens;

        // Jika ada dokumen dan belum ada yang dialokasikan slotnya serta bukan manual, jalankan alokasi otomatis sekali
        if ($parameter && $dokumens->isNotEmpty() && $dokumens->every(fn($d) => empty($d->slot) && !$d->is_dipindah_manual)) {
            self::alokasikanSlotKlaim($klaim);
            $dokumens = $klaim->dokumenEvidens()->with(['imporBukti', 'imporBaris'])->get();
        }

        $perSlot = [];
        foreach ($slotCodes as $code) {
            $perSlot[$code] = collect();
        }
        $lainnya = collect();

        foreach ($dokumens as $dok) {
            if (!empty($dok->slot) && in_array($dok->slot, $slotCodes, true)) {
                $perSlot[$dok->slot]->push($dok);
            } else {
                $lainnya->push($dok);
            }
            // Berkas gabungan juga ditampilkan di slot tambahannya.
            foreach ((array) ($dok->slot_tambahan ?? []) as $kodeTambahan) {
                if ($kodeTambahan !== $dok->slot && isset($perSlot[$kodeTambahan])) {
                    $perSlot[$kodeTambahan]->push($dok);
                }
            }
        }

        return [
            'slots'    => $slots,
            'per_slot' => $perSlot,
            'lainnya'  => $lainnya,
        ];
    }
}
