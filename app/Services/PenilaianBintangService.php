<?php

namespace App\Services;

use App\Models\HasilEkstraksi;
use App\Models\HasilScreening;
use App\Models\ImporLaporan;
use App\Models\KlaimIndikator;
use App\Support\NamaPemda;
use Illuminate\Support\Collection;

/**
 * Tahap 4: menghitung bintang sistem untuk SATU klaim dari fakta semua dokumennya,
 * memakai aturan deterministik (if/else) sesuai dokumen Indikator IID 2026.
 *
 * Masukan : klaim + hasil_ekstraksis terbaru tiap dokumen (fakta dari Gemini + hitungan sistem).
 * Keluaran: satu baris hasil_screenings (bintang sistem, poin, status, alasan, aturan, kutipan).
 * Hasil hanya usulan untuk verifikator (K-03); tidak mengubah status klaim.
 */
class PenilaianBintangService
{
    /** @var array<int, array{kode:string, label:string, hasil:string, catatan:?string}> */
    protected array $aturan = [];

    protected array $kutipan = [];

    /** @var array<int, string> varian nama inovasi yang dinormalkan, untuk pencarian teks sistem */
    protected array $varianNama = [];

    public function nilai(KlaimIndikator $klaim): HasilScreening
    {
        $mulai = microtime(true);
        $this->aturan = [];
        $this->kutipan = [];

        $klaim->loadMissing('indikator', 'parameter', 'inovasi', 'dokumenEvidens.ekstraksiTerbaru');
        $indikator = $klaim->indikator;
        $nomor = (int) $indikator->nomor_urut;
        $bobot = (float) $indikator->bobot;
        $wajib = (bool) $indikator->wajib;
        $bintangKlaim = $klaim->parameter?->level_bintang ? (int) $klaim->parameter->level_bintang : null;

        $semua = $klaim->dokumenEvidens;
        $berhasil = $semua->filter(fn ($d) => $d->ekstraksiTerbaru?->berhasil());
        $dokumenGagal = $semua->count() - $berhasil->count();

        $tahunUkur = (int) ($klaim->inovasi->tahun_ukur ?: now()->year);
        [$tahunMulai, $catatanMulai] = $this->tahunMulaiInovasi($klaim);
        $this->jendela = $this->jendelaDuaTahun($tahunUkur);
        $this->peringatanSyarat = $this->cekSyaratIid($klaim, $tahunUkur, $tahunMulai);
        $versiTahun = config('screening_aturan.versi_per_tahun', []);
        if ($versiTahun && ! isset($versiTahun[$tahunUkur])) {
            $terakhir = max(array_keys($versiTahun));
            $this->catat('versi_aturan', 'Aturan tahun ukur', 'peringatan',
                "Aturan IID {$tahunUkur} belum ditetapkan di sistem; dinilai dengan aturan {$versiTahun[$terakhir]}.");
        }

        $simpan = function (?int $bintang, string $status, string $alasan, array $faktaGabungan = []) use ($klaim, $bintangKlaim, $bobot, $semua, $dokumenGagal, $mulai, $berhasil) {
            if ($dokumenGagal > 0 && $semua->count() > 0) {
                $alasan .= " {$dokumenGagal} dari {$semua->count()} dokumen tidak dapat diperiksa otomatis.";
            }
            if ($this->peringatanSyarat) {
                $alasan = 'Perhatian: '.$this->peringatanSyarat.' '.$alasan;
            }

            return HasilScreening::create([
                'id_klaim' => $klaim->id,
                'bintang_klaim' => $bintangKlaim,
                'bintang_sistem' => $bintang,
                'poin_klaim' => $bintangKlaim !== null ? $bintangKlaim * $bobot : null,
                'poin_sistem' => $bintang !== null ? $bintang * $bobot : null,
                'status_screening' => $status,
                'alasan' => trim($alasan),
                'kutipan' => array_slice($this->kutipan, 0, 12),
                'aturan' => $this->aturan,
                'fakta_gabungan' => $faktaGabungan,
                'jumlah_dokumen' => $semua->count(),
                'dokumen_gagal' => $dokumenGagal,
                'versi_aturan' => config('screening_aturan.versi', 'BSKDN-2026'),
                'versi_model' => $berhasil->first()?->ekstraksiTerbaru?->versi_model,
                'waktu_proses_ms' => (int) round((microtime(true) - $mulai) * 1000),
            ]);
        };

        // 1. Kasus yang memang manual.
        if ($nomor === 20) {
            $this->catat('manual', 'Kualitas inovasi (video)', 'tidak_dapat_diperiksa', 'Lima unsur substansi dinilai verifikator.');

            return $simpan(null, HasilScreening::PERLU_TINJAU_MANUAL, 'Indikator 20 (video) dinilai manual oleh verifikator.');
        }
        if ($berhasil->isEmpty()) {
            $this->catat('dokumen', 'Dokumen terbaca', 'tidak_dapat_diperiksa', 'Tidak ada dokumen yang berhasil diekstrak.');

            return $simpan(null, HasilScreening::PERLU_TINJAU_MANUAL, 'Tidak ada dokumen yang dapat diperiksa otomatis.');
        }

        $this->varianNama = $this->varianNamaInovasi($klaim);
        $fakta = $berhasil->map(fn ($d) => $this->faktaDokumen($d))->values();
        foreach ($fakta as $f) {
            foreach (array_slice($f['kutipan'], 0, 2) as $k) {
                $this->kutipan[] = $k + ['id_dokumen' => $f['id_dokumen'], 'nama_berkas' => $f['nama_berkas']];
            }
        }

        $hanyaTambahan = $fakta->filter(fn ($f) => $f['nama_hanya_tambahan'])->pluck('nama_berkas')->all();
        if ($hanyaTambahan) {
            $this->catat('nama_tambahan_penyusun', 'Nama inovasi di tulisan tambahan penyusun', 'peringatan',
                'Nama inovasi hanya tertulis di judul/label tambahan penyusun berkas, bukan di isi dokumen resmi; tidak dihitung: '.implode(', ', $hanyaTambahan).'.');
        }

        $this->cekHalamanKembar($fakta);

        // 2. Aturan umum: nama inovasi.
        $namaPerluCek = false;
        $namaAda = $fakta->contains(fn ($f) => $f['nama_ditemukan'] === true);
        $namaWajib = in_array($nomor, config('screening_aturan.nama_wajib', []), true);
        if ($namaAda) {
            $olehSistem = ! $fakta->contains(fn ($f) => $f['nama_oleh_ai'] === true);
            $this->catat('nama_inovasi', 'Nama inovasi tertulis di bukti', 'lulus',
                $olehSistem ? 'Ditemukan oleh pencarian teks sistem (AI tidak menandainya).' : null);
        } elseif ($namaWajib && $fakta->contains(fn ($f) => $f['jalur'] !== HasilEkstraksi::JALUR_TEKS)) {
            // Bukti hasil scan/foto: OCR atau AI bisa saja tidak menangkap nama. Jangan digagalkan,
            // serahkan ke verifikator dengan usulan bintang bila nama terbukti.
            $namaPerluCek = true;
            $this->catat('nama_inovasi', 'Nama inovasi tertulis di bukti', 'tidak_dapat_diperiksa', 'Tidak terdeteksi otomatis pada bukti hasil scan/foto; mohon dicek.');
        } elseif ($namaWajib) {
            $this->catat('nama_inovasi', 'Nama inovasi tertulis di bukti', 'gagal', 'Nama inovasi tidak ditemukan di dokumen mana pun.');

            return $simpan(null, $wajib ? HasilScreening::TIDAK_SESUAI_KETENTUAN : HasilScreening::TIDAK_SESUAI,
                'Nama inovasi tidak ditemukan di bukti, sehingga bukti tidak dapat dikaitkan dengan inovasi ini.');
        } else {
            $this->catat('nama_inovasi', 'Nama inovasi tertulis di bukti', 'peringatan',
                config("screening_aturan.pesan_nama_tidak_wajib.{$nomor}", 'Tidak terlihat; wajar untuk tangkapan layar/SOP, mohon dicek.'));
        }

        // 3. Aturan umum: rentang tahun (K-17), hanya peringatan.
        $this->cekRentang($nomor, $fakta, $tahunUkur, $tahunMulai, $catatanMulai);

        // 4. Aturan khusus indikator.
        $hasil = $this->aturanIndikator($nomor, $fakta, $klaim, $tahunUkur, $tahunMulai);
        $bintang = $hasil['bintang'];

        if ($namaPerluCek) {
            $usulan = $hasil['bintang'] ? " Bila nama inovasi terbukti pada bukti, sistem mengusulkan {$hasil['bintang']} bintang ({$hasil['alasan']})" : ' '.$hasil['alasan'];

            return $simpan(null, HasilScreening::PERLU_TINJAU_MANUAL, 'Nama inovasi tidak terdeteksi otomatis pada bukti hasil scan/foto.'.$usulan, $hasil['fakta']);
        }
        if (! $hasil['dapat_dinilai']) {
            return $simpan(null, HasilScreening::PERLU_TINJAU_MANUAL, $hasil['alasan'], $hasil['fakta']);
        }
        if ($bintang === null) {
            return $simpan(null, $wajib ? HasilScreening::TIDAK_SESUAI_KETENTUAN : HasilScreening::TIDAK_SESUAI, $hasil['alasan'], $hasil['fakta']);
        }

        $status = $bintangKlaim === $bintang ? HasilScreening::COCOK : HasilScreening::TIDAK_COCOK;
        $alasan = $hasil['alasan'];
        if ($status === HasilScreening::TIDAK_COCOK) {
            $alasan .= $bintangKlaim === null
                ? " Klaim belum memilih bintang; sistem mengusulkan {$bintang} bintang."
                : " Klaim {$bintangKlaim} bintang, sistem mengusulkan {$bintang} bintang.";
        }

        return $simpan($bintang, $status, $alasan, $hasil['fakta']);
    }

    /* ======================================================================
     | Aturan per indikator (if/else sesuai dokumen Indikator IID 2026)
     | Setiap fungsi mengembalikan: bintang (?int), dapat_dinilai (bool), alasan, fakta.
     ====================================================================== */

    protected function aturanIndikator(int $nomor, Collection $fakta, KlaimIndikator $klaim, int $t0, ?int $tahunMulai): array
    {
        $a = config("screening_aturan.ambang.{$nomor}", []);

        switch ($nomor) {
            case 1: // Regulasi (BSKDN 2026): Perda ★3, Perkada ★2, SK Kepala Daerah / SK Kepala PD a.n. Kepala Daerah ★1
                // Perkada/SK harus memuat nama inovasi (Lampiran II catatan a). Perda landasan inovasi daerah
                // tidak perlu memuat nama, asal disertai Perkada/SK yang memuat daftar inovasi dan juncto
                // perda tersebut (catatan b); Perda/Perkada berlaku dan diatur sebelum tahun ukur (catatan c).
                $peta = $a['peta'];
                $label = [3 => 'Peraturan Daerah', 2 => 'Peraturan Kepala Daerah', 1 => 'SK Kepala Daerah atau SK Kepala Perangkat Daerah a.n. Kepala Daerah'];
                $sah = [];
                $sahDok = [];
                $umum = [];
                $tanpaAn = [];
                foreach ($fakta as $f) {
                    $jenis = $f['fi']['jenis_regulasi'] ?? $f['jenis'];
                    $b = $peta[$jenis] ?? null;
                    if ($b === null) {
                        continue;
                    }
                    // Lampiran II parameter 1: SK Kepala Perangkat Daerah hanya diakui bila ditandatangani atas nama
                    // Kepala Daerah (Kick Off hlm 10: mulai 2026 Permendagri 1/2023 diterapkan penuh).
                    $an = strtolower((string) ($f['fi']['ditandatangani_atas_nama_kepala_daerah'] ?? ''));
                    if ($jenis === 'sk_kepala_perangkat_daerah' && $an === 'tidak') {
                        $tanpaAn[] = $f['nama_berkas'];

                        continue;
                    }
                    $menyebut = $f['nama_ditemukan'] === true
                        || strtolower((string) ($f['fi']['nama_inovasi_disebut_dalam_regulasi'] ?? '')) === 'ya';
                    if ($menyebut) {
                        $sah[] = $b;
                        $sahDok[] = $f;
                    } else {
                        $umum[] = ['bintang' => $b, 'jalur' => $f['jalur'], 'berkas' => $f['nama_berkas'], 'fakta' => $f];
                    }
                }
                if ($tanpaAn) {
                    $this->catat('sk_tanpa_atas_nama', 'SK Kepala Perangkat Daerah tanpa a.n. Kepala Daerah', 'peringatan',
                        'Tidak dihitung: parameter 1 Lampiran II hanya mengakui SK Kepala Daerah atau Keputusan Kepala Perangkat Daerah atas nama Kepala Daerah ('.implode(', ', $tanpaAn).').');
                }
                $perdaLandasan = null;
                if ($sah) {
                    foreach ($umum as $i => $u) {
                        $f = $u['fakta'];
                        $topik = strtolower((string) ($f['fi']['perda_tentang_inovasi_daerah'] ?? ''));
                        if ($u['bintang'] === 3 && $topik !== 'tidak') {
                            $perdaLandasan = $u;
                            unset($umum[$i]);
                            break;
                        }
                    }
                }
                foreach ($umum as $u) {
                    $this->catat('regulasi_umum', 'Regulasi tanpa nama inovasi', 'peringatan',
                        "{$label[$u['bintang']]} ({$u['berkas']}) tidak menyebut nama inovasi; dianggap regulasi umum dan tidak dihitung.");
                }
                // Catatan b: Perkada/SK yang memuat nama inovasi harus juncto Perda tersebut. Ekstraksi v4 menanyakan
                // rujukan Perda; bila sudah ditanyakan dan tidak ada satu pun yang merujuk, Perda tidak dihitung.
                $faktaBaru = collect($sahDok)->contains(fn ($f) => array_key_exists('ditandatangani_atas_nama_kepala_daerah', $f['fi']));
                $merujuk = collect($sahDok)->contains(fn ($f) => trim((string) ($f['fi']['merujuk_perda'] ?? '')) !== '');
                if ($perdaLandasan && $faktaBaru && ! $merujuk) {
                    $this->catat('perda_landasan', 'Perda landasan inovasi daerah', 'peringatan',
                        'Perda ('.$perdaLandasan['berkas'].') tidak dihitung: Perkada/SK yang memuat nama inovasi tidak merujuk Perda tersebut (Lampiran II catatan b).');
                    $perdaLandasan = null;
                }
                if ($perdaLandasan) {
                    $sah[] = 3;
                    $f = $perdaLandasan['fakta'];
                    $cek = 'Perda ('.$perdaLandasan['berkas'].') dihitung sebagai landasan inovasi daerah karena ada Perkada/SK yang memuat nama inovasi (Lampiran II catatan b). '
                        .($merujuk ? 'Perkada/SK merujuk Perda '.collect($sahDok)->pluck('fi.merujuk_perda')->filter()->first().'; pastikan nomornya sama' : 'Pastikan SK tersebut juncto Perda ini');
                    if (strtolower((string) ($f['fi']['perda_tentang_inovasi_daerah'] ?? '')) !== 'ya') {
                        $cek .= ' dan Perda ini memang tentang inovasi daerah';
                    }
                    if ($f['tahun'] && $f['tahun'] >= $t0) {
                        $cek .= "; Perda harus diatur sebelum {$t0}, dokumen bertahun {$f['tahun']}";
                    }
                    $this->catat('perda_landasan', 'Perda landasan inovasi daerah', 'peringatan', $cek.'.');
                }
                if (! $sah && $tanpaAn && ! $umum) {
                    return $this->hasil(null, true, 'SK penetapan inovasi ditandatangani Kepala Perangkat Daerah tanpa a.n. Kepala Daerah, sehingga tidak diakui parameter Lampiran II.');
                }
                if (! $sah) {
                    if ($umum && collect($umum)->contains(fn ($u) => $u['jalur'] !== HasilEkstraksi::JALUR_TEKS)) {
                        return $this->hasil(null, false, 'Regulasi ditemukan, tetapi nama inovasi tidak terdeteksi otomatis pada bukti scan/foto. Mohon dicek apakah regulasi menetapkan inovasi ini.');
                    }

                    return $this->hasil(null, true, $umum
                        ? 'Regulasi di bukti tidak menyebut nama inovasi (regulasi umum), sehingga bukan penetapan inovasi ini.'
                        : 'Tidak ada Perda, Perkada, atau SK penetapan inovasi di bukti.', ['jenis' => $fakta->pluck('jenis')->all()]);
                }
                $b = max($sah);
                $this->catat('jenis_regulasi', 'Jenis regulasi', 'lulus', $label[$b]);
                // Catatan d: SK ditetapkan sesuai tahun penerapan inovasi. Tafsirnya belum pasti, jadi hanya peringatan.
                foreach ($sahDok as $f) {
                    $th = $this->tahunDari($f['fi']['tanggal_penetapan'] ?? null);
                    $jenisSk = in_array($f['fi']['jenis_regulasi'] ?? $f['jenis'], ['sk_kepala_daerah', 'sk_kepala_perangkat_daerah'], true);
                    if ($jenisSk && $th && $tahunMulai && $th !== $tahunMulai) {
                        $this->catat('catatan_d', 'SK sesuai tahun penerapan (catatan d)', 'peringatan',
                            "SK ({$f['nama_berkas']}) ditetapkan tahun {$th}, sedangkan inovasi mulai diterapkan tahun {$tahunMulai}; mohon dicek.");
                    }
                }
                // Kick Off hlm 49: pada regulasi payung (menetapkan banyak inovasi) nama inovasi ini diberi stabilo.
                $payung = collect($sahDok)->filter(fn ($f) => strtolower((string) ($f['fi']['menetapkan_banyak_inovasi'] ?? '')) === 'ya');
                $tanpaStabilo = $payung->filter(fn ($f) => $this->statusStabilo($f, 'nama_inovasi_distabilo') === 'tidak')->pluck('nama_berkas')->all();
                $tidakTerlihat = $payung->filter(fn ($f) => $this->statusStabilo($f, 'nama_inovasi_distabilo') === 'tidak_terlihat')->pluck('nama_berkas')->all();
                if ($tanpaStabilo) {
                    $this->catat('stabilo_payung', 'Highlight nama inovasi pada regulasi payung', 'peringatan',
                        'Regulasi menetapkan banyak inovasi; nama inovasi ini belum ditandai highlight berwarna pada: '.implode(', ', $tanpaStabilo).'. Mohon dicek.');
                }
                if ($tidakTerlihat) {
                    $this->catat('stabilo_payung_tidak_terlihat', 'Highlight nama inovasi pada regulasi payung', 'tidak_dapat_diperiksa',
                        'Warna tidak dapat diperiksa otomatis pada: '.implode(', ', $tidakTerlihat).'; mohon dicek.');
                }
                if ($b === 1 && collect($sahDok)->contains(fn ($f) => ($f['fi']['jenis_regulasi'] ?? $f['jenis']) === 'sk_kepala_perangkat_daerah'
                    && ! array_key_exists('ditandatangani_atas_nama_kepala_daerah', $f['fi']))) {
                    $this->catat('sk_atas_nama', 'SK Kepala Perangkat Daerah', 'peringatan',
                        'Mulai 2026 hanya SK Kepala Perangkat Daerah yang ditandatangani atas nama Kepala Daerah yang diterima; mohon dicek.');
                }

                return $this->hasil($b, true, "Regulasi penetapan inovasi tertinggi: {$label[$b]}."
                    .($perdaLandasan ? ' Perda tanpa nama inovasi dihitung sebagai landasan karena disertai SK yang memuat nama inovasi.' : '')
                    .($umum ? ' Regulasi umum tanpa nama inovasi tidak dihitung.' : ''), ['regulasi_tertinggi' => $label[$b]]);

            case 2: // SDM: >30 ★3, 11-30 ★2, 1-10 ★1
                $n = $this->jumlahOrang($fakta, 'jumlah_orang_tertulis', false, true);
                if ($n['nilai'] === null) {
                    return $this->hasil(null, false, 'Jumlah SDM tidak dapat dibaca dari SK/ST maupun lampirannya.', $n);
                }
                if ($beda = $this->bandingTertulisScan($n, fn ($x) => $this->tingkatMin($x, $a), 'orang SDM')) {
                    return $beda;
                }
                // Lampiran II: peran masing-masing SDM harus tertulis.
                $peran = $fakta->map(fn ($f) => strtolower((string) ($f['fi']['peran_tertulis'] ?? '')))->filter();
                if ($peran->isNotEmpty() && ! $peran->contains('ya')) {
                    $this->catat('peran_sdm', 'Peran SDM tertulis', 'peringatan', 'Dokumen hanya memuat daftar nama tanpa peran atau tugas masing-masing SDM; Lampiran II meminta peran tertulis.');
                }
                $skTanpaAn = $fakta->filter(fn ($f) => strtolower((string) ($f['fi']['jenis_penetapan'] ?? '')) === 'sk'
                    && strtolower((string) ($f['fi']['ditandatangani_atas_nama_kepala_daerah'] ?? '')) === 'tidak')->pluck('nama_berkas')->all();
                if ($skTanpaAn) {
                    $this->catat('sdm_bentuk_penetapan', 'Bentuk penetapan SDM', 'peringatan',
                        'SK tidak ditandatangani Kepala Daerah atau a.n. Kepala Daerah: '.implode(', ', $skTanpaAn).'. Mohon dicek bentuk penetapannya.');
                }
                $bSdm = $this->tingkatMin($n['nilai'], $a);
                $batasBawah = match ($bSdm) { 3 => $a['min3'], 2 => $a['min2'], default => null };
                if ($batasBawah !== null && $n['nilai'] - $batasBawah < 2) {
                    $this->catat('dekat_batas', 'Jumlah dekat batas bintang', 'peringatan',
                        "Jumlah {$n['nilai']} orang hanya sedikit di atas batas {$batasBawah}; mohon pastikan tidak ada nama ganda atau baris yang bukan SDM.");
                }

                return $this->hasil($bSdm, true, "Jumlah SDM {$n['nilai']} orang ({$n['sumber']}).", $n);

            case 3: // Anggaran (BSKDN 2026): T-2,T-1,T-0 ★3; dua tahun berturut-turut (T-1+T-0 / T-1+T-2) ★2; salah satu ★1
                $tahun = $this->tahunTercantum($fakta, 'tahun_anggaran', 'kegiatan_inovasi_tercantum');
                $b = self::bintangAnggaran($tahun, $t0);
                $this->cekStabilo($fakta, 'item_inovasi_distabilo', 'kegiatan_inovasi_tercantum', 'item belanja');
                $this->catat('tahun_anggaran', 'Tahun anggaran yang memuat kegiatan inovasi', $b ? 'lulus' : 'gagal', $tahun ? implode(', ', $tahun) : 'tidak ada');

                return $this->hasil($b, true, $b
                    ? 'Anggaran kegiatan inovasi ditemukan untuk tahun '.implode(', ', $tahun).'.'
                    : 'Tidak ada dokumen anggaran yang mencantumkan kegiatan inovasi pada T-0, T-1, atau T-2.', ['tahun_anggaran' => $tahun]);

            case 4: // Bimtek (BSKDN 2026): dalam 3 tahun (T-2..T-0) 3+ ★3, 2 ★2, 1 ★1 bimtek/training/TOT
                $kegiatan = [];
                $diLuar = [];
                $namaPerTanggal = [];
                $tidakTerkait = [];
                foreach ($fakta as $f) {
                    $jenis = strtolower((string) ($f['fi']['jenis_kegiatan'] ?? ''));
                    if ($jenis === '') {
                        continue;
                    }
                    if (strtolower((string) ($f['fi']['terkait_inovasi'] ?? '')) === 'tidak') {
                        $tidakTerkait[] = $f['nama_berkas'];
                    }
                    // Hanya kegiatan T-2..T-0 yang dihitung; tahun tak terbaca tetap dihitung (diberi peringatan).
                    $th = $this->tahunKegiatan($f);
                    if ($th !== null && ($th < $t0 - 2 || $th > $t0)) {
                        $diLuar[] = $th;

                        continue;
                    }
                    // Satu kegiatan = satu tanggal. Bukti tanpa tanggal dikelompokkan menurut nama kegiatan,
                    // supaya undangan, daftar hadir, dan sertifikat satu kegiatan tidak dihitung berkali-kali.
                    $namaKeg = $this->normalTeks($f['fi']['nama_kegiatan'] ?? null);
                    $tanggal = trim((string) ($f['fi']['tanggal_kegiatan'] ?? ''));
                    if ($tanggal !== '' && $namaKeg !== '') {
                        $namaPerTanggal[$tanggal][$namaKeg] = true;
                    }
                    $kunci = $tanggal !== '' ? $tanggal : ($namaKeg !== '' ? 'nama-'.$namaKeg : 'dok-'.$f['id_dokumen']);
                    $kegiatan[$kunci] = in_array($jenis, ['bimtek', 'training', 'tot'], true) || ($kegiatan[$kunci] ?? false);
                }
                foreach ($namaPerTanggal as $tanggal => $nama) {
                    if (count($nama) > 1) {
                        $this->catat('kegiatan_satu_tanggal', 'Beberapa nama kegiatan pada satu tanggal', 'peringatan',
                            "Tanggal {$tanggal} memuat ".count($nama).' nama kegiatan berbeda; dihitung satu kegiatan, mohon dicek.');
                    }
                }
                if ($tidakTerkait) {
                    $this->catat('bimtek_tidak_terkait', 'Kegiatan terkait inovasi', 'peringatan',
                        'Kegiatan tampak tidak berkaitan dengan inovasi ini (tetap dihitung): '.implode(', ', array_unique($tidakTerkait)).'. Mohon dicek.');
                }
                $bimtek = count(array_filter($kegiatan));
                $transfer = count($kegiatan);
                $b = match (true) {
                    $bimtek >= $a['min3'] => 3,
                    $bimtek >= $a['min2'] => 2,
                    $bimtek >= $a['min1'] => 1,
                    default => null,
                };
                if ($transfer > $bimtek) {
                    $this->catat('bukan_bimtek', 'Kegiatan selain bimtek/training/TOT', 'peringatan',
                        ($transfer - $bimtek).' kegiatan (mis. sharing/FGD) tidak dihitung; parameter BSKDN 2026 menyebut bimtek/training/TOT.');
                }
                if ($diLuar) {
                    $this->catat('kegiatan_luar_rentang', 'Kegiatan di luar '.($t0 - 2).'–'.$t0, 'peringatan',
                        count($diLuar).' kegiatan (tahun '.implode(', ', array_unique($diLuar)).') tidak dihitung.');
                }
                if ($fakta->contains(fn ($f) => ! empty($f['fi']['jenis_kegiatan']) && empty($f['fi']['tanggal_kegiatan']))) {
                    $this->catat('tanggal_kegiatan', 'Tanggal kegiatan', 'peringatan', 'Ada bukti tanpa tanggal; dikelompokkan menurut nama kegiatan (atau dihitung terpisah bila tanpa nama), mohon dicek.');
                }
                // Lampiran II hal. 40: bukti bimtek disertai sertifikat (minimal satu).
                if ($b !== null) {
                    // Satu berkas sering menggabungkan undangan, daftar hadir, dan sertifikat (fakta memuat_sertifikat).
                    $adaSertifikat = $fakta->contains(fn ($f) => ($f['slot'] ?? null) === 'bimtek_sertifikat'
                        || $f['jenis'] === 'sertifikat'
                        || strtolower((string) ($f['fi']['jenis_bukti'] ?? '')) === 'sertifikat'
                        || strtolower((string) ($f['fi']['memuat_sertifikat'] ?? '')) === 'ya');
                    $this->catat('sertifikat_bimtek', 'Sertifikat bimtek (minimal satu)', $adaSertifikat ? 'lulus' : 'peringatan',
                        $adaSertifikat ? null : 'Tidak ditemukan sertifikat bimtek di bukti; pedoman BSKDN 2026 mensyaratkan minimal satu sertifikat.');
                }

                return $this->hasil($b, true, "Ditemukan {$bimtek} bimtek/training/TOT pada ".($t0 - 2).'–'.$t0.($transfer > $bimtek ? " (ditambah ".($transfer - $bimtek).' kegiatan lain yang tidak dihitung).' : '.'), ['kegiatan' => $transfer, 'bimtek' => $bimtek]);

            case 5: // RKPD: T-1,T-2,T0 ★3; T-1 dan T-2 ★2; T-1 atau T-2 ★1
                $tahun = $this->tahunTercantum($fakta, 'tahun_rkpd', 'inovasi_tercantum_di_rkpd');
                $ada = fn ($t) => in_array($t, $tahun, true);
                $this->cekStabilo($fakta, 'program_distabilo', 'inovasi_tercantum_di_rkpd', 'program/kegiatan');
                $b = match (true) {
                    $ada($t0 - 1) && $ada($t0 - 2) && $ada($t0) => 3,
                    $ada($t0 - 1) && $ada($t0 - 2) => 2,
                    $ada($t0 - 1) || $ada($t0 - 2) => 1,
                    default => null,
                };
                $this->catat('tahun_rkpd', 'Tahun RKPD yang memuat inovasi', $b ? 'lulus' : 'gagal', $tahun ? implode(', ', $tahun) : 'tidak ada');

                return $this->hasil($b, true, $b
                    ? 'Inovasi tercantum di RKPD tahun '.implode(', ', $tahun).'.'
                    : 'Inovasi tidak ditemukan di RKPD T-1 atau T-2.', ['tahun_rkpd' => $tahun, 'jenis_dokumen' => $this->daftarUnik($fakta, 'jenis_dokumen_perencanaan')]);

            case 6: // Aktor (BSKDN 2026): 5 atau lebih ★3, 4 ★2, 3 ★1
                // Jumlah = unsur unik yang dikenali (Lampiran II hal. 41), bukan angka tulisan model.
                $dikenal = ['pemerintah', 'bisnis', 'komunitas', 'akademisi', 'media', 'masyarakat'];
                $semuaUnsur = $this->daftarUnik($fakta, 'unsur_aktor');
                $unsur = array_values(array_intersect($semuaUnsur, $dikenal));
                $lain = array_values(array_diff($semuaUnsur, $dikenal));
                if ($lain) {
                    $this->catat('unsur_aktor_lain', 'Unsur aktor lain', 'peringatan', 'Tidak dihitung otomatis, mohon dicek: '.implode(', ', $lain).'.');
                }
                $n = count($unsur) ?: null;
                if ($n === null && ($angka = $this->angkaMaks($fakta, ['jumlah_aktor', 'jumlah_unsur_aktor'])) !== null) {
                    $n = (int) $angka;
                    $this->catat('aktor_angka', 'Jumlah aktor', 'peringatan', 'Unsur aktor tidak terbaca; dipakai angka yang tertulis, mohon dicek.');
                }
                if ($n === null) {
                    return $this->hasil(null, false, 'Jumlah aktor tidak dapat dibaca.', ['unsur' => $unsur]);
                }
                $b = $this->tingkatMin($n, $a);

                return $this->hasil($b, true, "Melibatkan {$n} aktor".($unsur ? ' (unsur: '.implode(', ', $unsur).').' : '.'), ['jumlah_aktor' => $n, 'unsur' => $unsur]);

            case 7: // Pelaksana (BSKDN 2026 hal. 42): KDH / Kepala PD a.n. KDH ★3; Kepala PD atau setara ★2; tanpa penetapan ★1
                $peta = [
                    'kepala_daerah' => 3, 'kepala_pd_atas_nama_kepala_daerah' => 3,
                    'kepala_perangkat_daerah' => 2, 'pimpinan_unit' => 2,
                    'tanpa_penetapan' => 1,
                    // Nilai fakta versi lama (sebelum versi_fakta f2).
                    'sk_kepala_daerah' => 3, 'sk_kepala_perangkat_daerah' => 2, 'tanpa_sk' => 1,
                ];
                $nilai = $fakta->map(function ($f) use ($peta) {
                    $jenis = strtolower((string) ($f['fi']['jenis_penetapan_pelaksana'] ?? ''));
                    // Fakta terpisah a.n. Kepala Daerah (sama seperti Regulasi dan SDM) lebih andal daripada pilihan gabungan.
                    if ($jenis === 'kepala_perangkat_daerah' && strtolower((string) ($f['fi']['ditandatangani_atas_nama_kepala_daerah'] ?? '')) === 'ya') {
                        $jenis = 'kepala_pd_atas_nama_kepala_daerah';
                    }
                    if ($jenis === '' && $f['tingkat'] === 'kepala_daerah') {
                        $jenis = 'kepala_daerah';
                    } elseif ($jenis === '' && $f['tingkat'] === 'kepala_perangkat_daerah') {
                        $jenis = 'kepala_perangkat_daerah';
                    }
                    if (in_array($jenis, ['tanpa_penetapan', 'tanpa_sk'], true) && strtolower((string) ($f['fi']['ada_pelaksana'] ?? '')) !== 'ya') {
                        return null;
                    }

                    return $peta[$jenis] ?? null;
                })->filter();

                return $nilai->isEmpty()
                    ? $this->hasil(null, true, 'Tidak ditemukan pelaksana inovasi di bukti.')
                    : $this->hasil($nilai->max(), true, 'Pelaksana ditetapkan '.[
                        3 => 'oleh Kepala Daerah (atau Kepala Perangkat Daerah atas nama Kepala Daerah)',
                        2 => 'dengan Surat Penugasan/Surat Perintah Kepala Perangkat Daerah atau yang setara',
                        1 => 'tanpa surat penetapan',
                    ][$nilai->max()].'.');

            case 8: // Jejaring (BSKDN 2026): >=5 ★3, 3-4 ★2, 2 ★1 perangkat daerah (1 PD tidak dapat bintang)
                [$pd, $bukanPd] = $this->saringPerangkatDaerah($this->daftarUnik($fakta, 'perangkat_daerah_terlibat'));
                $bukanPd = array_values(array_unique(array_merge($bukanPd, $this->daftarUnik($fakta, 'bukan_perangkat_daerah'))));
                if ($bukanPd) {
                    $this->catat('bukan_perangkat_daerah', 'Pihak yang bukan perangkat daerah', 'peringatan',
                        'Tidak dihitung (PP 18/2016): '.implode(', ', array_slice($bukanPd, 0, 10)).(count($bukanPd) > 10 ? ', …' : '').'.');
                }
                $n = count($pd);
                if ($n === 0 && ! $bukanPd && ($angka = (int) $this->angkaMaks($fakta, ['jumlah_perangkat_daerah'])) > 0) {
                    $n = $angka;
                    $this->catat('jejaring_angka', 'Jumlah perangkat daerah', 'peringatan', 'Daftar perangkat daerah tidak terbaca; dipakai angka yang tertulis, mohon dicek.');
                }
                if ($n === 0) {
                    return $this->hasil(null, false, 'Daftar perangkat daerah yang terlibat tidak dapat dibaca.');
                }

                $b = $this->tingkatMin($n, $a);

                return $this->hasil($b, true, "Melibatkan {$n} perangkat daerah.".($b === null ? ' BSKDN 2026 mensyaratkan minimal 2 perangkat daerah.' : ''), ['jumlah' => $n, 'perangkat_daerah' => $pd]);

            case 9: // Sosialisasi (BSKDN 2026 hal. 42): media berita bukan milik pemda ★3; media sosial / pemberitaan pemda ★2; foto berlatar spanduk ★1
                $peta = ['media_berita_non_pemda' => 3, 'pemberitaan_pemda' => 2, 'media_sosial' => 2, 'foto_spanduk' => 1, 'media_berita' => 3];
                $beritaLama = false;
                $milikPemda = [];
                $nilai = $fakta->map(function ($f) use ($peta, &$beritaLama, &$milikPemda) {
                    $terlihat = strtolower((string) ($f['fi']['nama_inovasi_terlihat'] ?? '')) === 'ya' || $f['nama_ditemukan'] === true;
                    if (! $terlihat) {
                        return null;
                    }
                    $jenis = strtolower((string) ($f['fi']['jenis_media_sosialisasi'] ?? ''));
                    $media = strtolower((string) ($f['fi']['nama_media'] ?? ''));
                    // Situs .go.id adalah kanal pemerintah: dihitung pemberitaan pemda (★2).
                    if (in_array($jenis, ['media_berita_non_pemda', 'media_berita'], true) && str_contains($media, '.go.id')) {
                        $milikPemda[] = $f['fi']['nama_media'];

                        return 2;
                    }
                    if ($jenis === 'media_berita') {
                        $beritaLama = true;
                    }

                    return $peta[$jenis] ?? null;
                })->filter();
                if ($milikPemda) {
                    $this->catat('media_milik_pemda', 'Media berita bukan milik pemda', 'peringatan',
                        'Berita terbit di kanal pemerintah ('.implode(', ', array_unique($milikPemda)).'); dihitung sebagai pemberitaan pemda (bintang 2).');
                }
                if ($beritaLama && $nilai->max() === 3) {
                    $this->catat('media_milik_pemda', 'Media berita bukan milik pemda', 'peringatan',
                        'Hasil ekstraksi versi lama tidak membedakan pemilik media; pastikan media berita bukan milik pemerintah daerah.');
                }

                return $nilai->isEmpty()
                    ? $this->hasil(null, true, 'Tidak ada bukti sosialisasi yang menampilkan nama inovasi.')
                    : $this->hasil($nilai->max(), true, 'Sosialisasi tertinggi melalui '.[3 => 'media berita bukan milik pemda', 2 => 'media sosial atau pemberitaan pemda', 1 => 'foto berlatar spanduk'][$nilai->max()].'.');

            case 10: // Pedoman: buku dapat diakses online ★3, elektronik ★2, cetak ★1
                $hasil = $this->petaTertinggi($fakta, 'bentuk_pedoman', ['daring' => 3, 'elektronik' => 2, 'cetak' => 1], 'Pedoman teknis berbentuk');
                $tautan = $fakta->pluck('fi.tautan_akses')->first(fn ($t) => preg_match('~(https?://|www\.)\S+|\b[\w-]+(\.[\w-]+)*\.(go\.id|id|com|org|net)\b~i', (string) $t));
                if ($fakta->contains(fn ($f) => strtolower((string) ($f['fi']['bentuk_pedoman'] ?? '')) === 'video_tutorial')) {
                    $this->catat('pedoman_video', 'Pedoman berupa video tutorial', 'peringatan',
                        'Kick Off hlm 59 menyebut video tutorial, tetapi Lampiran II hanya menyebut buku pedoman; tidak dihitung otomatis, mohon dicek.');
                }
                // Tautan menaikkan ke bintang 3 hanya bila terbukti mengarah ke pedoman (fakta 7L); ekstraksi lama tetap seperti semula.
                $arah = $fakta->map(fn ($f) => strtolower((string) ($f['fi']['tautan_mengarah_ke_pedoman'] ?? '')))->filter();
                if ($tautan && ($hasil['bintang'] ?? 0) < 3 && $arah->isNotEmpty() && ! $arah->contains('ya')) {
                    $this->catat('tautan_pedoman', 'Pedoman dapat diakses online', 'peringatan', "Tertulis alamat {$tautan}, tetapi belum terbukti mengarah ke buku pedoman; tidak dinaikkan, mohon dicek tautannya.");

                    return $hasil;
                }
                if ($tautan && ($hasil['bintang'] ?? 0) < 3) {
                    $this->catat('tautan_pedoman', 'Pedoman dapat diakses online', 'peringatan', "Tertulis alamat akses {$tautan}; dianggap dapat diakses online, mohon dicek tautannya.");

                    return $this->hasil(3, true, "Pedoman teknis dapat diakses online melalui {$tautan}.", ['tautan' => $tautan]);
                }

                return $hasil;

            case 11: // Media informasi: >=3 ★3, 2 ★2, 1 ★1 dari 4 media
                $media = array_values(array_intersect($this->daftarUnik($fakta, 'media_informasi'), ['manual', 'hotline', 'media_sosial', 'aplikasi_web']));
                if (! $media) {
                    return $this->hasil(null, true, 'Tidak ada media informasi layanan yang terbukti.');
                }
                $berkasMedia = $fakta->filter(fn ($f) => array_intersect($this->daftarUnik(collect([$f]), 'media_informasi'), $media))->count();
                if (count($media) >= 2 && $berkasMedia === 1) {
                    $this->catat('metode_satu_berkas', 'Tangkapan layar per metode', 'peringatan',
                        'Semua metode berasal dari satu berkas; Lampiran II meminta tangkapan layar tiap metode dilampirkan terpisah.');
                }

                return $this->hasil($this->tingkatMin(count($media), $a), true, count($media).' dari 4 media terbukti: '.implode(', ', $media).'.', ['media' => $media]);

            case 12: // Kemudahan: 1 hari ★3, 2-5 hari ★2, >=6 hari ★1
                $hari = $this->angkaMin($fakta, ['durasi_layanan_hari']);
                if ($hari === null) {
                    return $this->hasil(null, false, 'Lama proses layanan tidak dapat dibaca dari SOP.');
                }
                $b = $hari <= $a['maks3'] ? 3 : ($hari <= $a['maks2'] ? 2 : 1);
                $sop = $fakta->map(fn ($f) => strtolower((string) ($f['fi']['sop_disahkan'] ?? '')))->filter();
                // Pengesahan yang ditempel sebagai gambar (tanda tangan/cap di samping label pengesahan)
                // dibaca sistem dari tata letak PDF; AI yang hanya menerima teks tidak dapat melihatnya.
                $sahGambar = $fakta->flatMap(fn ($f) => $f['sistem']['pengesahan_bergambar'] ?? [])->first();
                if ($sahGambar && $sop->isNotEmpty() && ! $sop->contains('ya')) {
                    $this->catat('sop_pengesahan_gambar', 'SOP disahkan pejabat', 'lulus',
                        "Pengesahan berupa gambar tanda tangan/cap di samping label \"{$sahGambar['label']}\" (hlm {$sahGambar['halaman']}); dibaca dari tata letak berkas, mohon dicek verifikator.");
                } elseif ($sop->isNotEmpty() && ! $sop->contains('ya')) {
                    $this->catat('sop_belum_disahkan', 'SOP disahkan pejabat', 'peringatan', 'SOP tidak tampak ditandatangani atau disahkan pejabat/pimpinan unit; Lampiran II meminta SOP yang disahkan.');
                }

                return $this->hasil($b, true, "Proses layanan {$hari} hari kalender.", ['hari' => $hari]);

            case 13: // Integrasi: antar unit ★3, satu unit ★2, mandiri ★1 (sub-indikator digital dan nondigital, Lampiran II hal. 45-46)
                $hasil = $this->petaTertinggi($fakta, 'cakupan_integrasi', ['antar_unit' => 3, 'satu_unit' => 2, 'mandiri' => 1], 'Layanan');
                $semuaBukti = $fakta->map(fn ($f) => strtolower((string) ($f['fi']['bukti_integrasi'] ?? '')))->filter();
                if (! $hasil['dapat_dinilai'] && $semuaBukti->isNotEmpty() && $semuaBukti->every(fn ($b) => $b === 'infografis_atau_pernyataan')) {
                    return $this->hasil(null, false, 'Bukti integrasi hanya berupa infografis/pernyataan, sehingga cakupan integrasi tidak dapat dipastikan. Lampiran II meminta dokumen atau foto kegiatan yang menggambarkan integrasi (nondigital) atau tangkapan layar layanan terintegrasi (digital). Mohon dinilai verifikator.');
                }
                $berbukti = $fakta->filter(fn ($f) => ($f['fi']['cakupan_integrasi'] ?? '') !== '');
                $bukti = $berbukti->map(fn ($f) => strtolower((string) ($f['fi']['bukti_integrasi'] ?? '')))->filter();
                if ($bukti->isNotEmpty() && $bukti->every(fn ($b) => $b === 'infografis_atau_pernyataan') && ($hasil['bintang'] ?? 0) >= 2) {
                    $this->catat('bukti_integrasi', 'Bukti integrasi layanan', 'peringatan',
                        'Bukti hanya berupa infografis/pernyataan tanpa dokumen kerja sama, foto kegiatan bersama, atau tangkapan layar layanan terintegrasi; mohon dicek.');
                }
                // Lampiran II no 30: sub-indikator dipilih sesuai jenis inovasi di profil (Tahap 8A).
                $jenis = $this->jenisInovasi($klaim);
                if ($jenis === 'Digital' && $bukti->isNotEmpty() && ! $bukti->contains('tangkapan_layar_aplikasi')) {
                    $this->catat('sub_indikator_integrasi', 'Sub-indikator digital', 'peringatan',
                        'Inovasi digital: Lampiran II meminta tangkapan layar web/aplikasi/superApps pada beranda dan bagian proses layanan yang terintegrasi; bukti yang ada bukan tangkapan layar aplikasi.');
                } elseif ($jenis === 'Non Digital' && $bukti->isNotEmpty() && $bukti->every(fn ($b) => $b === 'tangkapan_layar_aplikasi')) {
                    $this->catat('sub_indikator_integrasi', 'Sub-indikator nondigital', 'peringatan',
                        'Inovasi nondigital: Lampiran II meminta dokumen atau foto kegiatan yang menggambarkan integrasi layanan; bukti yang ada hanya tangkapan layar aplikasi.');
                } elseif ($jenis === null) {
                    $this->catatJenisKosong('sub-indikator Layanan Terintegrasi tidak dapat dicocokkan dengan jenis inovasi');
                }

                return $hasil;

            case 14: // Replikasi: 3 ★3, 2 ★2, 1 ★1 daerah berbeda (di luar pemda asal)
                $asal = $this->normalPemda(NamaPemda::asal($klaim->inovasi->pemda));
                // Lampiran II: surat pernyataan TELAH mereplikasi. Surat minat/rencana tidak dihitung.
                $bukanSudah = $fakta->filter(fn ($f) => in_array(strtolower((string) ($f['fi']['status_replikasi'] ?? '')), ['rencana', 'tidak_jelas'], true));
                if ($bukanSudah->isNotEmpty()) {
                    $this->catat('replikasi_belum', 'Surat belum menyatakan telah mereplikasi', 'peringatan',
                        'Tidak dihitung (minat/rencana atau tidak jelas): '.$bukanSudah->pluck('nama_berkas')->implode(', ').'.');
                }
                $pemilikLain = $fakta->filter(function ($f) use ($asal) {
                    $pemilik = $this->normalPemda((string) ($f['fi']['pemilik_inovasi_disebut'] ?? ''));

                    return $pemilik !== '' && $asal !== '' && ! str_contains($pemilik, $asal) && ! str_contains($asal, $pemilik);
                });
                if ($pemilikLain->isNotEmpty()) {
                    $this->catat('pemilik_inovasi', 'Pemilik inovasi di surat replikasi', 'peringatan',
                        'Surat menyebut pemilik inovasi selain pemda asal; mohon dicek: '.$pemilikLain->pluck('nama_berkas')->implode(', ').'.');
                }
                $fakta = $fakta->reject(fn ($f) => in_array(strtolower((string) ($f['fi']['status_replikasi'] ?? '')), ['rencana', 'tidak_jelas'], true));
                $pemda = collect($this->daftarUnik($fakta, 'pemda_replikasi'))
                    ->map(fn ($p) => $this->normalPemda($p))->filter(fn ($p) => $p !== '' && $p !== $asal)->unique()->values()->all();
                if (! $pemda) {
                    return $this->hasil(null, true, 'Tidak ada surat replikasi dari pemerintah daerah lain.');
                }

                return $this->hasil($this->tingkatMin(count($pemda), $a), true, count($pemda).' daerah berbeda mereplikasi: '.implode(', ', $pemda).'.', ['pemda' => $pemda]);

            case 15: // Alat kerja: daring ★3, elektronik ★2, manual ★1
                return $this->petaTertinggi($fakta, 'jenis_alat_kerja', ['daring' => 3, 'elektronik' => 2, 'manual' => 1], 'Alat kerja');

            case 16:
                return $this->aturanKemanfaatan($fakta, $klaim, $a);

            case 17: // Kecepatan: 1-4 bulan ★3, 5-8 ★2, >=9 ★1
                $bulan = $this->angkaMin($fakta, ['durasi_penciptaan_bulan']) ?? $this->bulanDariTanggal($fakta);
                if ($bulan === null) {
                    return $this->hasil(null, false, 'Durasi penciptaan inovasi tidak dapat dibaca.');
                }
                $bulan = max(1, (int) ceil($bulan));
                $b = $bulan <= $a['maks3'] ? 3 : ($bulan <= $a['maks2'] ? 2 : 1);

                return $this->hasil($b, true, "Inovasi diciptakan dalam {$bulan} bulan.", ['bulan' => $bulan]);

            case 18: // Pengaduan (BSKDN 2026): >=91% ★3, 51-90% ★2, <=50% atau tidak ada ★1
                $persen = $this->angkaMaks($fakta, ['persen_selesai']);
                $jumlah = $this->angkaMaks($fakta, ['jumlah_pengaduan']);
                $selesai = $this->angkaMaks($fakta, ['jumlah_selesai']);
                if ($persen === null && $jumlah) {
                    $persen = round(100 * ($selesai ?? 0) / $jumlah, 2);
                }
                if ($persen === null) {
                    return $this->hasil(1, true, 'Tidak ada data pengaduan yang terbaca (dokumen IID: tidak ada pengaduan = 1 bintang).');
                }
                $b = $persen >= $a['min3'] ? 3 : ($persen >= $a['min2'] ? 2 : 1);
                // Lampiran II hal. 44: definisi menulis "dalam tahun terakhir", panduan pengisian "dalam 2 (dua) tahun terakhir".
                $this->catat('patokan_pengaduan', 'Rentang data pengaduan', 'lulus',
                    'Dipakai 2 tahun terakhir sesuai panduan pengisian; definisi operasional Lampiran II menulis "dalam tahun terakhir".');

                return $this->hasil($b, true, "Pengaduan selesai {$persen}%.", ['persen' => $persen, 'jumlah' => $jumlah, 'selesai' => $selesai]);

            case 19: // Monev: hasil penelitian/kajian/analisis ★3, survei kepuasan ★2, monev internal ★1
                // Laporan yang isinya hanya perhitungan IKM/SKM tetap bintang 2 walaupun dibuat lembaga luar.
                $peta = ['eksternal' => 3, 'skm' => 2, 'internal' => 1];
                $ikmLuar = false;
                $nilai = $fakta->map(function ($f) use ($peta, &$ikmLuar) {
                    $isi = strtolower((string) ($f['fi']['isi_utama'] ?? ''));
                    $penelitian = strtolower((string) ($f['fi']['berbasis_penelitian'] ?? '')) === 'ya';
                    $survei = strtolower((string) ($f['fi']['survei_kepuasan'] ?? '')) === 'ya';
                    $jenis = $peta[strtolower((string) ($f['fi']['jenis_monev'] ?? ''))] ?? null;
                    if ($isi === 'perhitungan_ikm') {
                        $ikmLuar = $ikmLuar || $penelitian || $jenis === 3;

                        return 2;
                    }
                    if ($penelitian && in_array($isi, ['', 'kajian_analisis'], true)) {
                        return 3;
                    }
                    if ($survei) {
                        return max(2, $jenis ?? 0);
                    }

                    return $jenis;
                })->filter();
                if ($ikmLuar) {
                    $this->catat('monev_ikm', 'Laporan survei kepuasan', 'peringatan',
                        'Laporan berisi perhitungan IKM/SKM; dihitung sebagai Survei Kepuasan Masyarakat (bintang 2), bukan kajian/penelitian, walaupun dibuat pihak luar.');
                }
                if ($nilai->isEmpty()) {
                    return $this->hasil(null, false, 'Monitoring dan evaluasi: informasi tidak dapat dibaca dari bukti.');
                }

                return $this->hasil($nilai->max(), true, [
                    3 => 'Monitoring dan evaluasi berupa laporan hasil penelitian/kajian/analisis.',
                    2 => 'Monitoring dan evaluasi berupa hasil survei kepuasan masyarakat.',
                    1 => 'Monitoring dan evaluasi berupa laporan monev internal.',
                ][$nilai->max()]);
        }

        return $this->hasil(null, false, "Indikator {$nomor} belum memiliki aturan otomatis.");
    }

    protected function aturanKemanfaatan(Collection $fakta, KlaimIndikator $klaim, array $a): array
    {
        $varian = strtolower(trim((string) ($klaim->varian_dipilih ?: $klaim->parameter?->varian)));
        $definisi = config("screening_aturan.varian_kemanfaatan.{$varian}")
            ?? $fakta->pluck('fi.definisi_operasional')->filter()->first()
            ?? 'orang';

        if ($definisi === 'dampak') {
            // Lampiran II hal. 49: tren kinerja positif dalam 1/2/3 periode; hanya unit penerima manfaat, bukan data makro daerah.
            $makro = $fakta->contains(fn ($f) => strtolower((string) ($f['fi']['cakupan_data_dampak'] ?? '')) === 'makro_daerah');
            if ($makro) {
                return $this->hasil(null, false,
                    'Varian Dampak memakai data makro daerah; pedoman membatasi pada unit penerima manfaat inovasi. Mohon dinilai verifikator.',
                    ['definisi' => 'dampak', 'cakupan' => 'makro_daerah']);
            }
            $p = $this->angkaMaks($fakta, ['jumlah_periode_tren_positif']);
            if ($p === null || $p < 1) {
                return $this->hasil(null, false,
                    'Jumlah periode dengan tren kinerja positif tidak dapat dibaca dari bukti. Mohon dinilai verifikator.',
                    ['definisi' => 'dampak']);
            }
            $p = (int) floor($p);

            return $this->hasil(min(3, $p), true, "Dampak: tren kinerja positif dalam {$p} periode pengukuran.", ['definisi' => 'dampak', 'periode' => $p]);
        }

        if ($definisi === 'orang') {
            // Lampiran II no 33: "Teruntuk inovasi nondigital, evidence berupa rekapitulasi harus melampirkan
            // TTD". Jenis inovasi diambil dari profil (Tahap 8A); inovasi digital tidak diwajibkan.
            $jenis = $this->jenisInovasi($klaim);
            if ($jenis === 'Digital') {
                $n = $this->jumlahOrang($fakta, 'jumlah_orang_tertulis');
                if ($n['nilai'] === null) {
                    return $this->hasil(null, false, 'Jumlah penerima manfaat tidak dapat dibaca.', $n);
                }
                $t = $a['orang'];
                $tingkat = fn ($x) => $x >= $t['min3'] ? 3 : ($x >= $t['min2'] ? 2 : ($x >= $t['min1'] ? 1 : null));
                if ($beda = $this->bandingTertulisScan($n, $tingkat, 'penerima manfaat')) {
                    return $beda + ['fakta' => $n + ['definisi' => 'orang']];
                }

                return $this->hasil($tingkat($n['nilai']), true,
                    "Penerima manfaat {$n['nilai']} orang ({$n['sumber']}); inovasi digital, tanda tangan penerima tidak diwajibkan.",
                    $n + ['definisi' => 'orang', 'jenis_inovasi' => $jenis]);
            }
            if ($jenis === null) {
                $this->catatJenisKosong('aturan tanda tangan penerima untuk inovasi nondigital dipakai');
            }
            // Nondigital (atau jenis belum diisi): rekapitulasi wajib dilampiri tanda tangan penerima manfaat.
            // Tangkapan layar jumlah pengguna layanan daring tidak memerlukan tanda tangan.
            $ttd = fn ($f) => $this->statusTtdPenerima($f);
            $tanpaTtd = $fakta->filter(fn ($f) => $ttd($f) === 'tidak'
                && strtolower((string) ($f['fi']['bentuk_bukti_penerima'] ?? '')) !== 'tangkapan_layar_pengguna');
            if ($tanpaTtd->isNotEmpty()) {
                $this->catat('ttd_penerima', 'Tanda tangan penerima manfaat', 'peringatan',
                    'Rekap/daftar tanpa tanda tangan penerima tidak dihitung: '.$tanpaTtd->pluck('nama_berkas')->implode(', ').'.');
                $fakta = $fakta->reject(fn ($f) => $tanpaTtd->contains(fn ($t) => $t['id_dokumen'] === $f['id_dokumen']))->values();
                if ($fakta->isEmpty()) {
                    return $this->hasil(null, false, 'Bukti penerima manfaat tidak memuat tanda tangan penerima, padahal Lampiran II mewajibkannya untuk layanan luring. Mohon diperiksa verifikator.', ['definisi' => 'orang']);
                }
            }
            // Bila sistem menghitung tanda tangan, baris tanpa tanda tangan sudah dikurangi di jumlahOrang().
            if ($fakta->contains(fn ($f) => $ttd($f) === 'sebagian' && ! isset($f['sistem']['baris_bertanda_tangan']))) {
                $this->catat('ttd_sebagian', 'Tanda tangan penerima manfaat', 'peringatan', 'Sebagian baris daftar belum bertanda tangan; jumlah yang sah bisa lebih kecil, mohon dicek.');
            }
            $n = $this->jumlahOrang($fakta, 'jumlah_orang_tertulis', true);
            if ($n['nilai'] === null) {
                return $this->hasil(null, false, 'Jumlah penerima manfaat tidak dapat dibaca.', $n);
            }
            $t = $a['orang'];
            $tingkat = fn ($x) => $x >= $t['min3'] ? 3 : ($x >= $t['min2'] ? 2 : ($x >= $t['min1'] ? 1 : null));
            if (empty($n['ttd_terhitung']) && ($beda = $this->bandingTertulisScan($n, $tingkat, 'penerima manfaat'))) {
                return $beda + ['fakta' => $n + ['definisi' => 'orang']];
            }
            $b = $tingkat($n['nilai']);

            return $this->hasil($b, true, "Penerima manfaat {$n['nilai']} orang ({$n['sumber']}).", $n + ['definisi' => 'orang']);
        }

        $kunci = $definisi === 'produk' ? ['jumlah_produk'] : ['persen_tertulis'];
        $x = $this->angkaMaks($fakta, $kunci);
        if ($x === null) {
            return $this->hasil(null, false, "Angka kemanfaatan ({$definisi}) tidak dapat dibaca.", ['definisi' => $definisi]);
        }
        $t = $a[$definisi];
        $b = match ($definisi) {
            'unit' => $x > $t['lebih3'] ? 3 : ($x > $t['lebih2'] ? 2 : ($x >= $t['min1'] ? 1 : null)),
            'efisiensi' => $x > $t['lebih3'] ? 3 : ($x > $t['lebih2'] ? 2 : ($x > $t['lebih1'] ? 1 : null)),
            'pendapatan' => $x >= $t['min3'] ? 3 : ($x >= $t['min2'] ? 2 : ($x > $t['lebih1'] ? 1 : null)),
            'produk' => $x > $t['lebih3'] ? 3 : ($x >= $t['min2'] ? 2 : ($x >= $t['min1'] ? 1 : null)),
            default => null,
        };
        if ($definisi === 'efisiensi' && $x > $t['maks3']) {
            $this->catat('batas_kemanfaatan', 'Efisiensi di atas 30%', 'peringatan', 'Parameter BSKDN 2026 menulis 20,01–30%; nilai di atasnya dianggap 3 bintang, mohon dicek.');
        }
        if ($definisi === 'pendapatan' && $this->jendela['max']) {
            // Lampiran II hal. 48-49: kenaikan diukur T-1 dibanding T-2 (IID 2026: 2025 dibanding 2024).
            $t0 = (int) $this->jendela['max'];
            $adaT0 = $fakta->pluck('tahun')->filter()->contains($t0);
            $this->catat('periode_pendapatan', 'Periode perbandingan pendapatan', $adaT0 ? 'peringatan' : 'lulus',
                'Pedoman mengukur kenaikan '.($t0 - 1).' dibanding '.($t0 - 2).'.'
                .($adaT0 ? " Ada bukti bertahun {$t0}; bila membandingkan {$t0} dengan ".($t0 - 1).', lebih tepat dinilai sebagai varian Dampak.' : ''));
        }
        $satuan = $definisi === 'produk' ? ' produk' : '%';

        return $this->hasil($b, true, "Kemanfaatan ({$definisi}): {$x}{$satuan}.", ['definisi' => $definisi, 'nilai' => $x]);
    }

    /* ======================================================================
     | Aturan umum dan pembantu
     ====================================================================== */

    /**
     * Tahun mulai inovasi (K-17): dari dokumen kecepatan penciptaan (17), SK penetapan
     * inovasi (1), atau nomor registrasi BSKDN. Bila sumber berbeda, dipakai yang paling
     * awal dan dicatat untuk verifikator.
     */
    public function tahunMulaiInovasi(KlaimIndikator $klaim): array
    {
        $inovasi = $klaim->inovasi;
        $sumber = [];

        $klaimLain = KlaimIndikator::where('id_inovasi', $inovasi->id)
            ->whereHas('indikator', fn ($q) => $q->whereIn('nomor_urut', [1, 17]))
            ->with('indikator', 'dokumenEvidens.ekstraksiTerbaru')->get();
        foreach ($klaimLain as $k) {
            foreach ($k->dokumenEvidens as $d) {
                $f = $d->ekstraksiTerbaru?->berhasil() ? $d->ekstraksiTerbaru->fakta : null;
                if (! $f) {
                    continue;
                }
                if ((int) $k->indikator->nomor_urut === 17) {
                    foreach (['tanggal_penerapan', 'tanggal_mulai_inisiatif'] as $kunci) {
                        if ($th = $this->tahunDari($f['fakta_indikator'][$kunci] ?? null)) {
                            $sumber["dokumen kecepatan penciptaan ({$kunci})"] = $th;
                        }
                    }
                } elseif ((($f['nama_inovasi_ditemukan'] ?? null) === true
                        || strtolower((string) ($f['fakta_indikator']['nama_inovasi_disebut_dalam_regulasi'] ?? '')) === 'ya')
                    && ($th = (int) ($f['tahun_dokumen'] ?? 0))) {
                    // Hanya regulasi yang menetapkan inovasi ini; regulasi umum (mis. Perda Inovasi Daerah) diabaikan.
                    $sumber['SK penetapan inovasi'] = min($th, $sumber['SK penetapan inovasi'] ?? 9999);
                }
            }
        }

        $nomor = $inovasi->nomor_registrasi_bskdn
            ?: ImporLaporan::where('id_inovasi', $inovasi->id)->whereNotNull('nomor_registrasi_laporan')->latest('id')->value('nomor_registrasi_laporan');
        if ($nomor && preg_match('/-(\d{4})$/', (string) $nomor, $m)) {
            $sumber['nomor registrasi BSKDN'] = (int) $m[1];
        }

        if (! $sumber) {
            return [null, null];
        }
        $tahun = min($sumber);
        $catatan = count(array_unique($sumber)) > 1
            ? 'Tahun mulai inovasi tidak konsisten: '.collect($sumber)->map(fn ($t, $s) => "{$s} {$t}")->implode(', ').'; dipakai '.$tahun.'.'
            : null;

        return [$tahun, $catatan];
    }

    /**
     * Varian nama inovasi: nama di sistem, nama di laporan BSKDN, dan bagian pokoknya
     * (sebelum tanda kurung, mis. "Genting (Agen Anti-Bullying)" -> "Genting").
     */
    protected function varianNamaInovasi(KlaimIndikator $klaim): array
    {
        $nama = [$klaim->inovasi->nama_inovasi];
        $nama[] = ImporLaporan::where('id_inovasi', $klaim->id_inovasi)->whereNotNull('nama_inovasi_laporan')->latest('id')->value('nama_inovasi_laporan');

        $hasil = [];
        foreach (array_filter($nama) as $n) {
            $hasil[] = $this->normalTeks($n);
            $hasil[] = $this->normalTeks(preg_replace('/\s*[(\[].*$/u', '', $n));
            if (preg_match('/[(\[]([^)\]]+)[)\]]/u', $n, $m)) {
                $hasil[] = $this->normalTeks($m[1]);
            }
        }

        return array_values(array_unique(array_filter($hasil, fn ($v) => mb_strlen($v) >= 4)));
    }

    /** Pencarian nama inovasi oleh sistem di teks yang sudah diekstrak (tanpa AI). */
    protected function namaAdaDiTeks(mixed $halamanTeks): bool
    {
        if (! $this->varianNama || ! is_array($halamanTeks)) {
            return false;
        }
        $teks = ' '.$this->normalTeks(implode(' ', array_column($halamanTeks, 'teks'))).' ';
        foreach ($this->varianNama as $v) {
            if (str_contains($teks, ' '.$v.' ')) {
                return true;
            }
        }

        // Nama satu kata yang ditulis terpisah di dokumen (mis. "SIMAPAN" ditulis "SI MAPAN" atau
        // "SI-MAPAN"): gabungan 2-3 kata berurutan dibandingkan utuh, jadi batas kata tetap dijaga.
        $kata = explode(' ', trim($teks));
        $tunggal = array_filter($this->varianNama, fn ($v) => ! str_contains($v, ' ') && mb_strlen($v) >= 5);
        if ($tunggal) {
            for ($i = 0, $n = count($kata); $i < $n; $i++) {
                for ($j = 2; $j <= 3 && $i + $j <= $n; $j++) {
                    if (in_array(implode('', array_slice($kata, $i, $j)), $tunggal, true)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    protected function normalTeks(?string $s): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower((string) $s)));
    }

    protected function cekRentang(int $nomor, Collection $fakta, int $t0, ?int $tahunMulai, ?string $catatanMulai): void
    {
        $jenis = config("screening_aturan.rentang.{$nomor}");
        if ($catatanMulai) {
            $this->catat('tahun_mulai', 'Tahun mulai inovasi', 'peringatan', $catatanMulai);
        }
        if (! $jenis) {
            return;
        }

        // Dokumen boleh terbit T-0 bila pedoman mengizinkan (mis. SK peran SDM, dokumen aktor), maka batas atas T-0.
        [$min, $max] = match ($jenis) {
            'sejak_mulai' => [$tahunMulai ?? $t0 - 2, $t0],
            'tahun_terakhir' => [$t0 - 1, $t0],
            'dua_tahun_terakhir' => [$this->jendela['min'], $this->jendela['max']],
            'tiga_tahun' => [$t0 - 2, $t0],
            default => [null, null],
        };
        if ($min === null) {
            return;
        }
        if ($jenis === 'dua_tahun_terakhir') {
            $this->catat('patokan_tahun', 'Patokan "2 tahun terakhir"', 'lulus', $this->jendela['keterangan']);
        }
        if ($jenis === 'tiga_tahun') {
            [$min, $max] = [$t0 - 2, $t0];
        }

        $label = "Tahun bukti {$min}".($min === $max ? '' : "–{$max}");
        $tahun = $fakta->pluck('tahun')->filter()->unique()->values();
        if ($tahun->isEmpty()) {
            $this->catat('rentang_tahun', $label, 'tidak_dapat_diperiksa', 'Tahun dokumen tidak terbaca.');

            return;
        }
        $luar = $tahun->filter(fn ($t) => $t < $min || $t > $max)->values();
        $this->catat('rentang_tahun', $label, $luar->isEmpty() ? 'lulus' : 'peringatan',
            $luar->isEmpty() ? 'Tahun dokumen: '.$tahun->implode(', ') : 'Di luar rentang: '.$luar->implode(', ').'; mohon dicek.');

    }

    /** Rentang tahun yang sedang dipakai untuk "2 tahun terakhir". */
    protected array $jendela = ['min' => null, 'max' => null, 'keterangan' => ''];

    /** Peringatan syarat masuk IID (inovasi terlalu baru atau belum tahap Implementasi). */
    protected ?string $peringatanSyarat = null;

    /**
     * "Dua tahun terakhir" (BSKDN 2026) = T-2 dan T-1 dari tahun ukur, pola yang sama dengan
     * indikator SPD ("dua tahun terakhir (2024 dan 2025)" untuk IID 2026). Dokumen terbitan T-0
     * tetap diterima bila pedoman mengizinkan, sehingga batas atas pemeriksaan tahun dokumen = T-0.
     */
    public function jendelaDuaTahun(int $tahunUkur): array
    {
        return [
            'min' => $tahunUkur - 2,
            'max' => $tahunUkur,
            'keterangan' => "Tahun ukur {$tahunUkur}: kegiatan ".($tahunUkur - 2).'–'.($tahunUkur - 1).", dokumen boleh terbit {$tahunUkur}.",
        ];
    }

    /**
     * Syarat masuk IID (Lampiran I BSKDN 2026): inovasi diterapkan pada T-2..T-1 (atau dikembangkan pada kurun itu)
     * dan berada pada tahap penerapan. Tidak mengubah bintang; diserahkan ke verifikator sebagai peringatan.
     */
    public function cekSyaratIid(KlaimIndikator $klaim, int $tahunUkur, ?int $tahunMulai): ?string
    {
        $pesan = [];
        $tahapan = (string) $klaim->inovasi->tahapan;
        if ($tahapan !== '' && $tahapan !== 'Implementasi') {
            $pesan[] = "inovasi masih tahap {$tahapan}; hanya tahap penerapan yang dinilai IID {$tahunUkur}.";
        }
        if ($tahunMulai !== null && $tahunMulai > $tahunUkur - 1) {
            $pesan[] = "inovasi diterapkan tahun {$tahunMulai}, di luar kurun penerapan IID {$tahunUkur} (".($tahunUkur - 2).'–'.($tahunUkur - 1).').';
        }
        if (! $pesan) {
            return null;
        }
        $teks = 'Belum memenuhi syarat IID tahun ini: '.implode(' ', $pesan);
        $this->catat('syarat_iid', 'Syarat masuk IID', 'peringatan', $teks);

        return $teks;
    }

    /**
     * Indikator 3 (BSKDN 2026): T-2, T-1, T-0 semua ★3; dua tahun berturut-turut (T-1 dan T-0, atau T-1 dan T-2) ★2;
     * salah satu tahun T-2/T-1/T-0 ★1. T-0 dan T-2 tanpa T-1 bukan berturut-turut, jadi ★1.
     */
    public static function bintangAnggaran(array $tahun, int $t0): ?int
    {
        $ada = fn ($t) => in_array($t, $tahun, true);

        return match (true) {
            $ada($t0) && $ada($t0 - 1) && $ada($t0 - 2) => 3,
            ($ada($t0 - 1) && $ada($t0)) || ($ada($t0 - 1) && $ada($t0 - 2)) => 2,
            $ada($t0) || $ada($t0 - 1) || $ada($t0 - 2) => 1,
            default => null,
        };
    }

    /** Tahun suatu kegiatan: dari tanggal kegiatan, atau tahun dokumen. */
    protected function tahunKegiatan(array $f): ?int
    {
        if (preg_match('/(19|20)\d{2}/', (string) ($f['fi']['tanggal_kegiatan'] ?? ''), $m)) {
            return (int) $m[0];
        }

        return $f['tahun'] ?? null;
    }

    /** Ringkas fakta satu dokumen agar aturan mudah dibaca. */
    protected function faktaDokumen($dokumen): array
    {
        $e = $dokumen->ekstraksiTerbaru;
        $f = $e->fakta ?? [];
        // Prompt v4: nama yang hanya ada di tulisan tambahan penyusun berkas tidak dihitung.
        $namaResmi = strtolower(trim((string) ($f['nama_inovasi_di_isi_resmi'] ?? ''))) ?: null;
        $namaTerlihat = ($f['nama_inovasi_ditemukan'] ?? null) === true || $this->namaAdaDiTeks($e->halaman_teks);

        return [
            'id_dokumen' => $dokumen->id,
            'nama_berkas' => $dokumen->nama_berkas,
            'slot' => $dokumen->slot,
            'jalur' => $e->jalur,
            'jenis' => $f['jenis_dokumen'] ?? null,
            'tahun' => isset($f['tahun_dokumen']) ? (int) $f['tahun_dokumen'] ?: null : null,
            'tingkat' => $f['penetap_tingkat'] ?? null,
            'nama_ditemukan' => $namaTerlihat && $namaResmi !== 'tidak',
            'nama_hanya_tambahan' => $namaTerlihat && $namaResmi === 'tidak',
            'nama_resmi' => $namaResmi,
            'tambahan_penyusun' => strtolower(trim((string) ($f['ada_tambahan_penyusun'] ?? ''))) ?: null,
            'nama_oleh_ai' => $f['nama_inovasi_ditemukan'] ?? null,
            'fi' => array_map(fn ($v) => is_string($v) ? trim($v) : $v, $f['fakta_indikator'] ?? []),
            'sistem' => $f['sistem'] ?? [],
            'kutipan' => array_values(array_filter($f['kutipan'] ?? [], fn ($k) => ($k['terverifikasi'] ?? true) !== false)),
        ];
    }

    /**
     * Jumlah orang dari daftar nama (hitungan sistem) dan angka tertulis.
     * - PDF berteks: dipakai angka yang lebih kecil bila keduanya ada (aturan "angka bertentangan").
     * - Hasil scan: hitungan sistem hanya perkiraan; angka tertulis didahulukan, selisih dicatat.
     */
    protected function jumlahOrang(Collection $fakta, string $kunciTertulis, bool $hanyaBertandaTangan = false, bool $maksPerDokumen = false): array
    {
        $sistem = null;
        $dariScan = false;
        $ganda = 0;
        $belumTtd = 0;
        $ttdTerhitung = $hanyaBertandaTangan;
        // SDM (maks per dokumen): hitungan pasti dari tabel PDF berteks didahulukan atas perkiraan dari
        // garis tabel scan; scan hanya dipakai bila tidak ada sumber pasti (Tahap 7Q).
        $adaPasti = $maksPerDokumen && $fakta->contains(fn ($f) => isset($f['sistem']['baris_daftar_nama'])
            && ($f['sistem']['sumber_hitung_baris'] ?? '') !== 'garis_tabel_scan');
        $gandaTerpilih = 0;
        foreach ($fakta as $f) {
            if (isset($f['sistem']['baris_daftar_nama'])) {
                $scan = ($f['sistem']['sumber_hitung_baris'] ?? '') === 'garis_tabel_scan';
                if ($adaPasti && $scan) {
                    continue;
                }
                $baris = (int) $f['sistem']['baris_daftar_nama'];
                // Nama yang tertulis dua kali dalam satu daftar dihitung satu orang.
                $g = min($baris, (int) ($f['sistem']['baris_ganda'] ?? 0));
                $ganda += $g;
                $baris -= $g;
                // Kemanfaatan luring: baris tanpa tanda tangan/paraf tidak dihitung bila sistem dapat menghitungnya.
                if ($hanyaBertandaTangan && isset($f['sistem']['baris_bertanda_tangan'])) {
                    $ttd = min($baris, (int) $f['sistem']['baris_bertanda_tangan']);
                    $belumTtd += $baris - $ttd;
                    $baris = $ttd;
                } else {
                    $ttdTerhitung = false;
                }
                // SDM: SK tiap tahun memuat tim yang sama, jadi dipakai dokumen dengan jumlah terbanyak,
                // tidak dijumlahkan antardokumen. Daftar penerima manfaat per kelas/kelompok dijumlahkan.
                if ($maksPerDokumen) {
                    if ($sistem === null || $baris > $sistem) {
                        $sistem = $baris;
                        $gandaTerpilih = $g;
                        $dariScan = $scan;
                    }
                } else {
                    $sistem = ($sistem ?? 0) + $baris;
                    $dariScan = $dariScan || $scan;
                }
            }
        }
        if ($maksPerDokumen) {
            $ganda = $gandaTerpilih; // hanya dokumen yang dipakai
        }
        if ($ganda > 0) {
            $this->catat('baris_ganda', 'Nama tertulis berulang di daftar', 'peringatan',
                "{$ganda} baris daftar nama memuat nama yang sudah tertulis di baris lain; dihitung sekali.");
        }
        if ($belumTtd > 0) {
            $this->catat('baris_tanpa_ttd', 'Baris tanpa tanda tangan', 'peringatan',
                "{$belumTtd} baris daftar penerima tidak bertanda tangan/paraf; tidak dihitung.");
        }
        $tertulis = $this->angkaMaks($fakta, [$kunciTertulis]);
        $tertulis = $tertulis !== null ? (int) $tertulis : null;
        // Total di baris JUMLAH tabel rekap hasil scan (dibaca lokal, tanpa AI) juga angka tertulis.
        foreach ($fakta as $f) {
            if (! empty($f['sistem']['total_tertulis_tabel'])) {
                $tertulis = max($tertulis ?? 0, (int) $f['sistem']['total_tertulis_tabel']);
            }
        }

        if ($sistem !== null && $tertulis !== null && $sistem !== $tertulis) {
            $this->catat('selisih_jumlah', 'Angka tertulis vs hitungan baris', 'peringatan',
                "Tertulis {$tertulis}, hitungan baris sistem {$sistem}".($dariScan ? ' (perkiraan dari scan)' : '').'.');
        }

        // Lampiran II (Kemanfaatan nondigital): rekapitulasi wajib dilampiri tanda tangan penerima. Bila
        // sistem menghitung baris yang bertanda tangan, angka itulah yang terbukti; angka rekap tanpa
        // tanda tangan hanya dicatat.
        if ($ttdTerhitung && $sistem !== null) {
            if ($tertulis !== null && $tertulis > $sistem) {
                $this->catat('rekap_tanpa_ttd', 'Angka rekap tanpa tanda tangan', 'peringatan',
                    "Angka tertulis {$tertulis} tidak seluruhnya dilampiri tanda tangan penerima; dipakai {$sistem} baris yang bertanda tangan/paraf (Lampiran II).");
            }
            if ($dariScan) {
                $this->catat('perkiraan_scan', 'Jumlah dari scan', 'peringatan', 'Dihitung dari garis tabel dan kolom tanda tangan hasil scan; bisa kurang dari sebenarnya, mohon dicek.');
            }

            return ['nilai' => $sistem, 'sumber' => 'baris daftar yang bertanda tangan', 'tertulis' => $tertulis, 'hitung_sistem' => $sistem, 'ttd_terhitung' => true];
        }
        if ($tertulis !== null && ($sistem === null || $dariScan)) {
            return ['nilai' => $tertulis, 'sumber' => 'angka tertulis di dokumen', 'tertulis' => $tertulis, 'hitung_sistem' => $sistem, 'dari_scan' => $dariScan];
        }
        if ($sistem !== null && $tertulis !== null) {
            return ['nilai' => min($sistem, $tertulis), 'sumber' => 'angka terkecil dari tertulis dan hitungan baris', 'tertulis' => $tertulis, 'hitung_sistem' => $sistem];
        }
        if ($sistem !== null) {
            if ($dariScan) {
                $this->catat('perkiraan_scan', 'Jumlah dari scan', 'peringatan', 'Dihitung dari garis tabel hasil scan; bisa kurang dari sebenarnya, mohon dicek.');
            }

            return ['nilai' => $sistem, 'sumber' => $dariScan ? 'perkiraan hitungan baris dari scan' : 'hitungan baris tabel', 'tertulis' => null, 'hitung_sistem' => $sistem];
        }

        return ['nilai' => null, 'sumber' => null, 'tertulis' => null, 'hitung_sistem' => null];
    }

    /**
     * Bukti hasil scan: bila angka tertulis (mis. total di tabel rekap) dan jumlah baris terisi
     * daftar nama jatuh di tingkat bintang yang berbeda, sistem tidak memilih; verifikator yang memutuskan.
     */
    protected function bandingTertulisScan(array $n, callable $tingkat, string $satuan): ?array
    {
        if (empty($n['dari_scan']) || $n['tertulis'] === null || $n['hitung_sistem'] === null) {
            return null;
        }
        $bT = $tingkat($n['tertulis']);
        $bH = $tingkat($n['hitung_sistem']);
        if ($bT === $bH) {
            return null;
        }
        $this->catat('tertulis_vs_daftar', 'Angka tertulis vs daftar nama', 'tidak_dapat_diperiksa',
            "Tertulis {$n['tertulis']} ({$bT} bintang), daftar nama terhitung {$n['hitung_sistem']} (".($bH ?? 0).' bintang).');

        return $this->hasil(null, false,
            "Angka tertulis {$n['tertulis']} {$satuan} (".($bT ?? 0)." bintang) berbeda tingkat dengan daftar nama yang terlampir, terhitung {$n['hitung_sistem']} orang (".($bH ?? 0).' bintang). Mohon verifikator memutuskan angka yang dipakai.', $n);
    }

    /** Tahun-tahun yang dokumennya mencantumkan inovasi (indikator 3 dan 5). */
    protected function tahunTercantum(Collection $fakta, string $kunciTahun, string $kunciTercantum): array
    {
        $tahun = [];
        foreach ($fakta as $f) {
            $th = $this->tahunDari($f['fi'][$kunciTahun] ?? null) ?? $f['tahun'];
            $tercantum = strtolower((string) ($f['fi'][$kunciTercantum] ?? ''));
            if ($th && $tercantum === 'ya' && $f['nama_resmi'] === 'tidak') {
                $this->catat("tercantum_{$th}", "Dokumen tahun {$th}", 'peringatan',
                    'Inovasi hanya tertulis di judul/label tambahan penyusun berkas, bukan di isi dokumen; tidak dihitung.');
            } elseif ($th && $tercantum === 'ya') {
                $tahun[] = $th;
            } elseif ($th) {
                $this->catat("tercantum_{$th}", "Dokumen tahun {$th}", 'peringatan', 'Kegiatan/inovasi tidak terbaca di dokumen ini; tidak dihitung, mohon dicek.');
            }
        }
        $tahun = array_values(array_unique($tahun));
        sort($tahun);

        return $tahun;
    }

    /**
     * Lampiran II (indikator 18 dan 21): bagian yang memuat inovasi wajib di-highlight. Tanpa stabilo bukti tetap
     * dihitung, diberi peringatan; keputusan menolak ada pada verifikator.
     */
    protected function cekStabilo(Collection $fakta, string $kunciStabilo, string $kunciTercantum, string $bagian): void
    {
        $dihitung = $fakta->filter(fn ($f) => strtolower((string) ($f['fi'][$kunciTercantum] ?? '')) === 'ya' && $f['nama_resmi'] !== 'tidak');
        $status = fn ($f) => $this->statusStabilo($f, $kunciStabilo);
        $tanpa = $dihitung->filter(fn ($f) => $status($f) === 'tidak')->pluck('nama_berkas')->all();
        $gelap = $dihitung->filter(fn ($f) => $status($f) === 'tidak_terlihat')->pluck('nama_berkas')->all();
        if ($tanpa) {
            $this->catat('stabilo', 'Highlight pada '.$bagian.' inovasi', 'peringatan',
                'Lampiran II mewajibkan highlight/tanda pada '.$bagian.' inovasi; highlight berwarna belum ditemukan pada: '.implode(', ', $tanpa)
                .'. Bila ditandai dengan cara lain (lingkaran, kotak, garis bawah), mohon dicek.');
        }
        if ($gelap) {
            $this->catat('stabilo_tidak_terlihat', 'Highlight pada '.$bagian.' inovasi', 'tidak_dapat_diperiksa',
                'Warna tidak dapat diperiksa otomatis pada: '.implode(', ', $gelap).'; mohon dicek.');
        }
    }

    /**
     * Status tanda tangan penerima pada satu dokumen. Hitungan sistem dari kolom tanda tangan/paraf
     * hasil scan didahulukan; bila kolom itu tidak dikenali, dipakai fakta AI.
     */
    protected function statusTtdPenerima(array $f): string
    {
        $sistem = $f['sistem'] ?? [];
        if (isset($sistem['baris_bertanda_tangan'], $sistem['baris_daftar_nama']) && (int) $sistem['baris_daftar_nama'] > 0) {
            $ttd = (int) $sistem['baris_bertanda_tangan'];

            return $ttd === 0 ? 'tidak' : ($ttd < (int) $sistem['baris_daftar_nama'] ? 'sebagian' : 'ya');
        }

        return strtolower((string) ($f['fi']['ada_tanda_tangan_penerima'] ?? ''));
    }

    /**
     * Status highlight satu dokumen. Bacaan sistem (warna halaman) didahulukan, karena AI menerima
     * teks tanpa warna; fakta AI hanya dipakai untuk ekstraksi lama atau berkas yang dikirim utuh.
     */
    protected function statusStabilo(array $f, string $kunciStabilo): string
    {
        $sistem = $f['sistem'] ?? [];
        if (array_key_exists('stabilo_jumlah', $sistem)) {
            if ((int) $sistem['stabilo_jumlah'] > 0) {
                return 'ya';
            }

            return ! empty($sistem['stabilo_berwarna']) ? 'tidak' : 'tidak_terlihat';
        }

        return strtolower((string) ($f['fi'][$kunciStabilo] ?? ''));
    }

    /**
     * Halaman yang sama persis (atau hasil pindai ulang dari lembar yang sama) dipakai lebih dari
     * sekali dalam satu klaim, mis. daftar hadir yang sama dilampirkan untuk dua kegiatan.
     * Hanya peringatan; keputusan ada pada verifikator.
     */
    protected function cekHalamanKembar(Collection $fakta): void
    {
        // Sidik dari semua jenis bukti (kecuali video): teks halaman PDF, gambar halaman scan/foto,
        // area tabel pada scan, dan gambar yang tertanam di PDF berteks (tabel/foto yang ditempel).
        $halaman = [];
        foreach ($fakta as $f) {
            foreach ($f['sistem']['sidik'] ?? [] as $s) {
                $dasar = ['dok' => $f['id_dokumen'], 'berkas' => $f['nama_berkas'], 'hlm' => (int) ($s['halaman'] ?? 0)];
                if (! empty($s['teks'])) {
                    $halaman[] = $dasar + ['jenis' => 'teks', 'bagian' => 'teks', 'foto' => false, 'sidik' => (string) $s['teks']];
                } elseif (! empty($s['gambar']) && ($bit = base64_decode((string) $s['gambar'], true)) !== false) {
                    $halaman[] = $dasar + ['jenis' => 'gambar', 'bagian' => (string) ($s['bagian'] ?? 'halaman'),
                        'teks_halaman' => $s['teks_halaman'] ?? null, 'foto' => ! empty($s['foto']), 'sidik' => $bit];
                }
            }
        }
        // Sidik gambar yang hampir tanpa detail (strip kop/footer, garis, bidang polos) terlalu sedikit
        // isinya untuk menyatakan dua lembar sama; foto dinilai dengan ambangnya sendiri.
        $minBlok = (int) config('screening_aturan.halaman_kembar.min_blok_berisi', 48);
        $halaman = array_values(array_filter($halaman, fn ($h) => $h['jenis'] === 'teks' || $h['foto']
            || self::jumlahBlokBerisi($h['sidik']) >= $minBlok));
        if (count($halaman) < 2) {
            return;
        }
        $halaman = array_slice($halaman, 0, 200); // batas beban per klaim

        // Dua dokumen berbeda dengan nama berkas yang sama diberi nomor dokumen agar catatan tidak
        // terbaca "berkas hlm 2 = berkas hlm 2".
        $dokPerNama = [];
        foreach ($halaman as $h) {
            $dokPerNama[$h['berkas']][$h['dok']] = true;
        }
        foreach ($halaman as &$h) {
            if (count($dokPerNama[$h['berkas']] ?? []) > 1) {
                $h['berkas'] .= " (dokumen #{$h['dok']})";
            }
        }
        unset($h);

        $bitBlok = (int) config('screening_aturan.halaman_kembar.bit_blok', 12);
        $maksBlok = (int) config('screening_aturan.halaman_kembar.maks_blok', 3);
        $maksBlokFoto = (int) config('screening_aturan.halaman_kembar.maks_blok_foto', 60);
        $label = ['tabel' => 'tabel', 'gambar' => 'gambar tertanam'];
        $pasangan = [];
        $n = count($halaman);
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $a = $halaman[$i];
                $b = $halaman[$j];
                if ($a['jenis'] !== $b['jenis'] || ($a['dok'] === $b['dok'] && $a['hlm'] === $b['hlm'])) {
                    continue;
                }
                // Gambar tertanam yang berulang di dalam satu dokumen (logo, ornamen, ilustrasi yang
                // dipakai di beberapa langkah panduan) wajar; yang dicari adalah pemakaian ulang lintas bukti.
                if ($a['dok'] === $b['dok'] && ($a['bagian'] === 'gambar' || $b['bagian'] === 'gambar')) {
                    continue;
                }
                if ($a['jenis'] === 'teks') {
                    $sama = $a['sidik'] === $b['sidik'];
                } else {
                    $halA = $a['bagian'] === 'halaman';
                    $halB = $b['bagian'] === 'halaman';
                    // Halaman utuh dibandingkan dengan halaman utuh, dan teksnya juga harus sama (bila ada):
                    // sampul yang hanya beda tahun tidak dianggap kembar. Area tabel dan gambar tertanam
                    // dibandingkan satu sama lain tanpa syarat teks (kop/judul di luarnya boleh berbeda).
                    // Gambar utuh tanpa teks (foto) boleh dibandingkan dengan gambar tertanam.
                    if ($halA && $halB) {
                        $bolehBanding = ! ($a['teks_halaman'] && $b['teks_halaman'] && $a['teks_halaman'] !== $b['teks_halaman']);
                    } elseif ($halA || $halB) {
                        $hal = $halA ? $a : $b;
                        $lain = $halA ? $b : $a;
                        $bolehBanding = ! $hal['teks_halaman'] && $lain['bagian'] === 'gambar';
                    } else {
                        $bolehBanding = true;
                    }
                    $batas = $a['foto'] && $b['foto'] ? $maksBlokFoto : $maksBlok;
                    $sama = $bolehBanding && self::sidikGambarSama($a['sidik'], $b['sidik'], $bitBlok, $batas);
                }
                if ($sama) {
                    $kunci = "{$a['dok']}:{$a['hlm']}|{$b['dok']}:{$b['hlm']}";
                    $bagian = $a['foto'] && $b['foto'] ? 'foto' : ($label[$a['bagian']] ?? ($label[$b['bagian']] ?? null));
                    $pasangan[$kunci] ??= "{$a['berkas']} hlm {$a['hlm']} = {$b['berkas']} hlm {$b['hlm']}".($bagian ? " ({$bagian})" : '');
                }
            }
        }
        if ($pasangan) {
            $pasangan = array_values($pasangan);
            $lebih = count($pasangan) > 10 ? ' (dan '.(count($pasangan) - 10).' pasangan lain)' : '';
            $this->catat('halaman_kembar', 'Halaman atau gambar bukti yang sama dipakai berulang', 'peringatan',
                'Tampak sama: '.implode('; ', array_slice($pasangan, 0, 10)).$lebih.'. Mohon dicek apakah bukti berbeda kegiatan atau tahun memakai lembar/gambar yang sama.');
        }
    }

    /** Jenis inovasi dari profil (Digital / Non Digital), atau null bila belum diisi. */
    protected function jenisInovasi(KlaimIndikator $klaim): ?string
    {
        return \App\Models\Inovasi::normalJenis($klaim->inovasi?->jenis_inovasi);
    }

    protected function catatJenisKosong(string $akibat): void
    {
        $this->catat('jenis_inovasi', 'Jenis inovasi di profil', 'peringatan',
            "Jenis inovasi (Digital/Non Digital) belum diisi di profil inovasi; {$akibat}. Mohon dilengkapi inovator.");
    }

    /** Jumlah blok sidik (8 bait per blok) yang memuat gradasi; blok polos bernilai nol semua. */
    protected static function jumlahBlokBerisi(string $sidik): int
    {
        if ($sidik === '' || strlen($sidik) % 8 !== 0) {
            return 0;
        }
        $n = 0;
        foreach (str_split($sidik, 8) as $blok) {
            if ($blok !== "\0\0\0\0\0\0\0\0") {
                $n++;
            }
        }

        return $n;
    }

    /**
     * Dua sidik gambar (blok 8 bait) dianggap lembar yang sama bila blok yang berbeda lebih dari
     * $bitBlok bit jumlahnya paling banyak $maksBlok.
     */
    protected static function sidikGambarSama(string $a, string $b, int $bitBlok, int $maksBlok): bool
    {
        if (strlen($a) !== strlen($b) || strlen($a) === 0 || strlen($a) % 8 !== 0) {
            return false;
        }
        static $hitung = null;
        $hitung ??= array_map(fn ($x) => substr_count(decbin($x), '1'), range(0, 255));
        $x = $a ^ $b;
        // Penyaring cepat: tiap blok yang sama menyumbang paling banyak $bitBlok bit.
        $total = 0;
        foreach (count_chars($x, 1) as $bait => $jumlah) {
            $total += $hitung[$bait] * $jumlah;
        }
        $blok = intdiv(strlen($x), 8);
        if ($total > $maksBlok * 64 + ($blok - $maksBlok) * $bitBlok) {
            return false;
        }
        $berbeda = 0;
        for ($i = 0; $i < $blok; $i++) {
            $bit = 0;
            for ($k = $i * 8, $akhir = $k + 8; $k < $akhir; $k++) {
                $bit += $hitung[ord($x[$k])];
            }
            if ($bit > $bitBlok && ++$berbeda > $maksBlok) {
                return false;
            }
        }

        return true;
    }

    protected function petaTertinggi(Collection $fakta, string $kunci, array $peta, string $awalan): array
    {
        $nilai = $fakta->map(fn ($f) => $peta[strtolower((string) ($f['fi'][$kunci] ?? ''))] ?? null)->filter();
        if ($nilai->isEmpty()) {
            return $this->hasil(null, false, "{$awalan}: informasi tidak dapat dibaca dari bukti.");
        }
        $label = array_search($nilai->max(), $peta, true);

        return $this->hasil($nilai->max(), true, "{$awalan} ".str_replace('_', ' ', (string) $label).'.', [$kunci => $label]);
    }

    protected function tingkatMin(float|int $n, array $a): ?int
    {
        return match (true) {
            $n >= $a['min3'] => 3,
            $n >= $a['min2'] => 2,
            $n >= ($a['min1'] ?? 1) => 1,
            default => null,
        };
    }

    /**
     * Pisahkan perangkat daerah (PP 18/2016: Sekretariat Daerah, Sekretariat DPRD, Inspektorat, Dinas,
     * Badan, Kecamatan) dari pihak lain. Nama berawalan jenis perangkat daerah selalu dihitung;
     * nama yang memuat kata di screening_aturan.bukan_perangkat_daerah tidak dihitung; singkatan lain
     * (mis. nama dinas yang disingkat) tetap dihitung. Akhiran wilayah dibuang agar tidak ganda.
     */
    protected function saringPerangkatDaerah(array $nama): array
    {
        $kata = array_map(fn ($k) => preg_quote(trim($k), '~'), config('screening_aturan.bukan_perangkat_daerah', []));
        $pola = $kata ? '~\b('.implode('|', $kata).')\b~u' : null;
        $pd = [];
        $bukan = [];
        foreach ($nama as $n) {
            $bersih = trim(preg_replace('~\s+(kota|kabupaten|kab\.?|provinsi|prov\.?)(\s.*)?$~u', '', $n));
            if ($bersih === '') {
                continue;
            }
            $jenisPd = preg_match('~^(dinas|badan|inspektorat|sekretariat|kecamatan|satuan polisi|satpol)\b~u', $bersih);
            if (! $jenisPd && $pola && preg_match($pola, $bersih)) {
                $bukan[] = $n;
            } else {
                $pd[$bersih] = true;
            }
        }

        return [array_keys($pd), $bukan];
    }

    protected function daftarUnik(Collection $fakta, string $kunci): array
    {
        return $fakta->flatMap(fn ($f) => preg_split('/\s*[;,\n]\s*/u', (string) ($f['fi'][$kunci] ?? '')) ?: [])
            ->map(fn ($v) => trim(mb_strtolower($v)))->filter()->unique()->values()->all();
    }

    protected function angkaMaks(Collection $fakta, array $kunci): ?float
    {
        $nilai = $fakta->flatMap(fn ($f) => array_map(fn ($k) => $this->angka($f['fi'][$k] ?? null), $kunci))->filter(fn ($v) => $v !== null);

        return $nilai->isEmpty() ? null : (float) $nilai->max();
    }

    protected function angkaMin(Collection $fakta, array $kunci): ?float
    {
        $nilai = $fakta->flatMap(fn ($f) => array_map(fn ($k) => $this->angka($f['fi'][$k] ?? null), $kunci))->filter(fn ($v) => $v !== null && $v > 0);

        return $nilai->isEmpty() ? null : (float) $nilai->min();
    }

    /** "636 orang" -> 636; "1.250" -> 1250; "85,5%" -> 85.5 */
    protected function angka(mixed $teks): ?float
    {
        if (is_int($teks) || is_float($teks)) {
            return (float) $teks;
        }
        if (! preg_match('/-?\d[\d.,]*/', (string) $teks, $m)) {
            return null;
        }
        $s = $m[0];
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        }

        return (float) str_replace(',', '.', rtrim($s, '.,'));
    }

    protected function tahunDari(mixed $nilai): ?int
    {
        return preg_match('/(19|20)\d{2}/', (string) $nilai, $m) ? (int) $m[0] : null;
    }

    protected function bulanDariTanggal(Collection $fakta): ?float
    {
        foreach ($fakta as $f) {
            $a = $f['fi']['tanggal_mulai_inisiatif'] ?? null;
            $b = ($f['fi']['tanggal_penerapan'] ?? null) ?: ($f['fi']['tanggal_penetapan'] ?? null);
            if ($a && $b && strtotime($a) && strtotime($b) && strtotime($b) >= strtotime($a)) {
                return (strtotime($b) - strtotime($a)) / (30.44 * 86400);
            }
        }

        return null;
    }

    protected function normalPemda(string $nama): string
    {
        return NamaPemda::normal($nama);
    }

    protected function catat(string $kode, string $label, string $hasil, ?string $catatan = null): void
    {
        $this->aturan[] = ['kode' => $kode, 'label' => $label, 'hasil' => $hasil, 'catatan' => $catatan];
    }

    protected function hasil(?int $bintang, bool $dapatDinilai, string $alasan, array $fakta = []): array
    {
        return ['bintang' => $bintang, 'dapat_dinilai' => $dapatDinilai, 'alasan' => $alasan, 'fakta' => $fakta];
    }
}
