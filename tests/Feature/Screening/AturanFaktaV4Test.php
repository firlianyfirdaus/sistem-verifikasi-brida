<?php

namespace Tests\Feature\Screening;

use App\Models\HasilEkstraksi;
use App\Models\HasilScreening;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Services\GeminiService;
use App\Services\PenilaianBintangService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

/**
 * Tahap 7J: prompt v4 dan fakta baru indikator 1, 3, 5, 13, 14, 16, 19 (Lampiran II BSKDN 2026).
 * Kasus uji sengaja memakai berbagai jenis inovasi (sekolah, puskesmas, desa, layanan daring),
 * supaya aturan tidak condong ke satu inovasi.
 */
class AturanFaktaV4Test extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    private const INDIKATOR = [
        1 => ['Regulasi Inovasi Daerah', 3, true], 3 => ['Dukungan Anggaran', 2, false],
        5 => ['Integrasi RKPD', 2, false], 13 => ['Layanan Terintegrasi', 2, false],
        14 => ['Replikasi', 3, false], 16 => ['Kemanfaatan Inovasi', 3, true],
        19 => ['Monitoring dan Evaluasi', 2, false],
    ];

    private Inovasi $inovasi;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->inovasi = $this->buatInovasiScreening();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function klaim(int $nomor, ?int $bintangKlaim, array $daftarFakta, ?string $varian = null): KlaimIndikator
    {
        [$nama, $bobot, $wajib] = self::INDIKATOR[$nomor];
        [$indikator, $parameter] = $this->buatIndikatorScreening($nomor, $nama, $bobot, $wajib);
        $klaim = $this->buatKlaimScreening($this->inovasi, $indikator, $bintangKlaim ? $parameter[$bintangKlaim] : null);
        if ($varian) {
            $klaim->update(['varian_dipilih' => $varian]);
        }
        foreach ($daftarFakta as $i => $fakta) {
            $dokumen = $this->buatDokumenScreening($klaim, "eviden/{$nomor}_{$i}.pdf");
            HasilEkstraksi::create([
                'id_dokumen' => $dokumen->id,
                'jalur' => HasilEkstraksi::JALUR_TEKS,
                'status' => HasilEkstraksi::STATUS_SELESAI,
                'versi_model' => 'gemini-uji',
                'fakta' => $fakta + [
                    'jenis_dokumen' => 'lainnya',
                    'nama_inovasi_ditemukan' => true,
                    'fakta_indikator' => [],
                    'kutipan' => [['fakta' => 'contoh', 'teks' => 'kutipan', 'halaman' => 1, 'terverifikasi' => true]],
                ],
            ]);
        }

        return $klaim->fresh();
    }

    private function nilai(KlaimIndikator $klaim): HasilScreening
    {
        return app(PenilaianBintangService::class)->nilai($klaim);
    }

    private function fi(array $fakta, array $lain = []): array
    {
        return ['fakta_indikator' => $fakta] + $lain;
    }

    private function aturan(HasilScreening $h, string $kode): ?array
    {
        return collect($h->aturan)->firstWhere('kode', $kode);
    }

    /* ---------------- prompt v4 ---------------- */

    public function test_prompt_v4_memuat_aturan_tulisan_tambahan_dan_letak_nama(): void
    {
        $prompt = app(GeminiService::class)->susunPrompt([
            'nama_inovasi' => 'Sehat Cepat', 'nama_lain' => null, 'opd' => 'Dinas Kesehatan', 'tahun_ukur' => 2026,
            'nomor_indikator' => 5, 'nama_indikator' => 'Integrasi RKPD', 'slot' => null,
        ], 'ISI');

        $this->assertSame('v4', config('screening.gemini.versi_prompt'));
        $this->assertStringContainsString('Tulisan tambahan penyusun berkas bukan isi dokumen', $prompt);
        $this->assertStringContainsString('"nama_inovasi_di_isi_resmi"', $prompt);
        $this->assertStringContainsString('JANGAN memilih nilai yang paling mendekati', $prompt);
        $this->assertStringContainsString('- jenis_dokumen_perencanaan:', $prompt);
        $this->assertArrayHasKey('ada_tambahan_penyusun', GeminiService::skema()['properties']);
        $this->assertArrayHasKey('nama_inovasi_di_isi_resmi', GeminiService::skema()['properties']);
    }

    public function test_fakta_pilihan_7j_semuanya_berpenjelasan(): void
    {
        $kunci = [
            1 => ['ditandatangani_atas_nama_kepala_daerah'],
            3 => ['kegiatan_inovasi_tercantum', 'item_inovasi_distabilo'],
            5 => ['jenis_dokumen_perencanaan', 'inovasi_tercantum_di_rkpd', 'program_distabilo'],
            13 => ['mode_layanan', 'cakupan_integrasi', 'bukti_integrasi'],
            14 => ['jenis_dokumen_replikasi', 'status_replikasi'],
            16 => ['bentuk_bukti_penerima', 'ada_tanda_tangan_penerima'],
            19 => ['berbasis_penelitian', 'isi_utama'],
        ];
        foreach ($kunci as $nomor => $daftar) {
            foreach ($daftar as $k) {
                $teks = config("screening_indikator.{$nomor}.fakta.{$k}");
                $this->assertNotNull($teks, "{$nomor}.{$k}");
                foreach (explode(' | ', $teks) as $pilihan) {
                    $this->assertStringContainsString('(', $pilihan, "Pilihan tanpa penjelasan: {$nomor}.{$k} -> {$pilihan}");
                }
            }
        }
    }

    public function test_versi_fakta_7j_naik_sehingga_dokumen_diekstrak_ulang(): void
    {
        $this->assertSame('v4+f4', GeminiService::versiPrompt(1)); // naik lagi di 7L (SK payung)
        $this->assertSame('v4+f2', GeminiService::versiPrompt(5));
        $this->assertSame('v4+f3', GeminiService::versiPrompt(16));
        $this->assertSame('v4+f2', GeminiService::versiPrompt(19));
    }

    /* ---------------- nama di tulisan tambahan penyusun ---------------- */

    public function test_nama_hanya_di_tulisan_tambahan_tidak_dihitung(): void
    {
        $h = $this->nilai($this->klaim(5, 1, [
            $this->fi(['tahun_rkpd' => '2025', 'inovasi_tercantum_di_rkpd' => 'ya'], ['nama_inovasi_di_isi_resmi' => 'tidak', 'ada_tambahan_penyusun' => 'ya']),
        ]));

        $this->assertNull($h->bintang_sistem);
        $this->assertNotNull($this->aturan($h, 'nama_tambahan_penyusun'));
    }

    /* ---------------- 1. Regulasi ---------------- */

    public function test_sk_kepala_pd_tanpa_atas_nama_tidak_dihitung(): void
    {
        $h = $this->nilai($this->klaim(1, 1, [
            $this->fi(['jenis_regulasi' => 'sk_kepala_perangkat_daerah', 'nama_inovasi_disebut_dalam_regulasi' => 'ya', 'ditandatangani_atas_nama_kepala_daerah' => 'tidak']),
        ]));

        $this->assertNull($h->bintang_sistem);
        $this->assertSame(HasilScreening::TIDAK_SESUAI_KETENTUAN, $h->status_screening);
        $this->assertStringContainsString('tanpa a.n. Kepala Daerah', $h->alasan);
        $this->assertNotNull($this->aturan($h, 'sk_tanpa_atas_nama'));
    }

    public function test_sk_kepala_pd_atas_nama_kepala_daerah_bintang_satu_tanpa_peringatan_lama(): void
    {
        $h = $this->nilai($this->klaim(1, 1, [
            $this->fi(['jenis_regulasi' => 'sk_kepala_perangkat_daerah', 'nama_inovasi_disebut_dalam_regulasi' => 'ya', 'ditandatangani_atas_nama_kepala_daerah' => 'ya']),
        ]));

        $this->assertSame(1, $h->bintang_sistem);
        $this->assertNull($this->aturan($h, 'sk_atas_nama'));
    }

    public function test_perda_landasan_tanpa_rujukan_di_sk_tidak_dihitung(): void
    {
        $h = $this->nilai($this->klaim(1, 3, [
            $this->fi(['jenis_regulasi' => 'sk_kepala_daerah', 'nama_inovasi_disebut_dalam_regulasi' => 'ya', 'ditandatangani_atas_nama_kepala_daerah' => 'tidak']),
            $this->fi(['jenis_regulasi' => 'perda', 'perda_tentang_inovasi_daerah' => 'ya'], ['nama_inovasi_ditemukan' => false, 'tahun_dokumen' => 2022]),
        ]));

        $this->assertSame(1, $h->bintang_sistem, $h->alasan);
        $this->assertStringContainsString('tidak merujuk', $this->aturan($h, 'perda_landasan')['catatan']);
    }

    public function test_perkada_yang_merujuk_perda_landasan_bintang_tiga(): void
    {
        // Kasus umum catatan b: Perkada (bukan SK) memuat daftar inovasi dan juncto Perda inovasi daerah.
        $h = $this->nilai($this->klaim(1, 3, [
            $this->fi(['jenis_regulasi' => 'perkada', 'nama_inovasi_disebut_dalam_regulasi' => 'ya', 'ditandatangani_atas_nama_kepala_daerah' => 'tidak', 'merujuk_perda' => '4/2021']),
            $this->fi(['jenis_regulasi' => 'perda', 'perda_tentang_inovasi_daerah' => 'ya'], ['nama_inovasi_ditemukan' => false, 'tahun_dokumen' => 2021]),
        ]));

        $this->assertSame(3, $h->bintang_sistem, $h->alasan);
        $this->assertStringContainsString('4/2021', $this->aturan($h, 'perda_landasan')['catatan']);
    }

    public function test_catatan_d_sk_beda_tahun_penerapan_hanya_peringatan(): void
    {
        $this->inovasi->update(['nomor_registrasi_bskdn' => '12.34-100001-2024']);
        $h = $this->nilai($this->klaim(1, 1, [
            $this->fi(['jenis_regulasi' => 'sk_kepala_daerah', 'nama_inovasi_disebut_dalam_regulasi' => 'ya', 'tanggal_penetapan' => '2026-02-10'], ['tahun_dokumen' => 2026]),
        ]));

        $this->assertSame(1, $h->bintang_sistem);
        $this->assertStringContainsString('2026', $this->aturan($h, 'catatan_d')['catatan']);
    }

    /* ---------------- 3. Anggaran dan 5. RKPD ---------------- */

    public function test_anggaran_tanpa_stabilo_tetap_dihitung_dengan_peringatan(): void
    {
        $h = $this->nilai($this->klaim(3, 2, [
            $this->fi(['tahun_anggaran' => '2025', 'kegiatan_inovasi_tercantum' => 'ya', 'item_inovasi_distabilo' => 'ya']),
            $this->fi(['tahun_anggaran' => '2026', 'kegiatan_inovasi_tercantum' => 'ya', 'item_inovasi_distabilo' => 'tidak']),
        ]));

        $this->assertSame(2, $h->bintang_sistem);
        $this->assertStringContainsString('3_1.pdf', $this->aturan($h, 'stabilo')['catatan']);
    }

    public function test_anggaran_yang_hanya_di_judul_tambahan_tidak_dihitung(): void
    {
        $h = $this->nilai($this->klaim(3, 3, [
            $this->fi(['tahun_anggaran' => '2024', 'kegiatan_inovasi_tercantum' => 'ya']),
            $this->fi(['tahun_anggaran' => '2025', 'kegiatan_inovasi_tercantum' => 'ya']),
            $this->fi(['tahun_anggaran' => '2026', 'kegiatan_inovasi_tercantum' => 'ya'], ['nama_inovasi_di_isi_resmi' => 'tidak']),
        ]));

        $this->assertSame(2, $h->bintang_sistem);
        $this->assertStringContainsString('tambahan penyusun', $this->aturan($h, 'tercantum_2026')['catatan']);
    }

    public function test_rkpd_judul_tambahan_penyusun_tidak_dihitung(): void
    {
        $h = $this->nilai($this->klaim(5, 2, [
            $this->fi(['tahun_rkpd' => '2025', 'inovasi_tercantum_di_rkpd' => 'ya'], ['nama_inovasi_di_isi_resmi' => 'tidak', 'ada_tambahan_penyusun' => 'ya']),
            $this->fi(['tahun_rkpd' => '2024', 'inovasi_tercantum_di_rkpd' => 'tidak'], ['nama_inovasi_di_isi_resmi' => 'tidak', 'ada_tambahan_penyusun' => 'ya']),
        ]));

        $this->assertNull($h->bintang_sistem);
    }

    public function test_rkpd_memakai_ruk_puskesmas_sebagai_dokumen_setara(): void
    {
        $h = $this->nilai($this->klaim(5, 2, [
            $this->fi(['tahun_rkpd' => '2025', 'jenis_dokumen_perencanaan' => 'ruk_rpk', 'inovasi_tercantum_di_rkpd' => 'ya', 'program_distabilo' => 'ya']),
            $this->fi(['tahun_rkpd' => '2024', 'jenis_dokumen_perencanaan' => 'ruk_rpk', 'inovasi_tercantum_di_rkpd' => 'ya', 'program_distabilo' => 'tidak_terlihat']),
        ]));

        $this->assertSame(2, $h->bintang_sistem);
        $this->assertSame(['ruk_rpk'], $h->fakta_gabungan['jenis_dokumen']);
        $this->assertSame('tidak_dapat_diperiksa', $this->aturan($h, 'stabilo_tidak_terlihat')['hasil']);
    }

    /* ---------------- 13. Layanan terintegrasi ---------------- */

    public function test_integrasi_hanya_infografis_diberi_peringatan(): void
    {
        $h = $this->nilai($this->klaim(13, 3, [
            $this->fi(['mode_layanan' => 'luring', 'cakupan_integrasi' => 'antar_unit', 'bukti_integrasi' => 'infografis_atau_pernyataan']),
        ]));

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertNotNull($this->aturan($h, 'bukti_integrasi'));
    }

    public function test_integrasi_aplikasi_daring_dengan_tangkapan_layar_tanpa_peringatan(): void
    {
        $h = $this->nilai($this->klaim(13, 3, [
            $this->fi(['mode_layanan' => 'daring', 'cakupan_integrasi' => 'antar_unit', 'bukti_integrasi' => 'tangkapan_layar_aplikasi']),
        ]));

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertNull($this->aturan($h, 'bukti_integrasi'));
    }

    /* ---------------- 14. Replikasi ---------------- */

    public function test_replikasi_surat_minat_tidak_dihitung(): void
    {
        config(['screening_aturan.pemda_asal' => 'Kabupaten Contoh']);
        $h = $this->nilai($this->klaim(14, 2, [
            $this->fi(['pemda_replikasi' => 'Kabupaten Satu', 'status_replikasi' => 'sudah']),
            $this->fi(['pemda_replikasi' => 'Kota Dua', 'status_replikasi' => 'sudah']),
            $this->fi(['pemda_replikasi' => 'Kabupaten Tiga', 'status_replikasi' => 'rencana']),
            $this->fi(['pemda_replikasi' => 'Kabupaten Empat', 'status_replikasi' => 'tidak_jelas']),
        ]));

        $this->assertSame(2, $h->bintang_sistem, $h->alasan);
        $this->assertStringContainsString('14_2.pdf', $this->aturan($h, 'replikasi_belum')['catatan']);
    }

    public function test_replikasi_pemilik_inovasi_lain_diberi_peringatan(): void
    {
        config(['screening_aturan.pemda_asal' => 'Kabupaten Contoh']);
        $h = $this->nilai($this->klaim(14, 1, [
            $this->fi(['pemda_replikasi' => 'Kabupaten Satu', 'status_replikasi' => 'sudah', 'pemilik_inovasi_disebut' => 'Kabupaten Satu']),
            $this->fi(['pemda_replikasi' => 'Kota Dua', 'status_replikasi' => 'sudah', 'pemilik_inovasi_disebut' => 'Pemerintah Kabupaten Contoh']),
        ]));

        $this->assertSame(2, $h->bintang_sistem);
        $catatan = $this->aturan($h, 'pemilik_inovasi')['catatan'];
        $this->assertStringContainsString('14_0.pdf', $catatan);
        $this->assertStringNotContainsString('14_1.pdf', $catatan);
    }

    /* ---------------- 16. Kemanfaatan ---------------- */

    public function test_rekap_tanpa_tanda_tangan_tidak_dipakai_daftar_bertanda_tangan_dipakai(): void
    {
        $h = $this->nilai($this->klaim(16, 3, [
            $this->fi(['jumlah_orang_tertulis' => '900', 'bentuk_bukti_penerima' => 'rekap_angka', 'ada_tanda_tangan_penerima' => 'tidak']),
            $this->fi(['bentuk_bukti_penerima' => 'daftar_penerima', 'ada_tanda_tangan_penerima' => 'ya'], ['sistem' => ['baris_daftar_nama' => 150, 'sumber_hitung_baris' => 'tabel_pdf']]),
        ], 'Jumlah Penerima Manfaat'));

        $this->assertSame(1, $h->bintang_sistem, $h->alasan);
        $this->assertStringContainsString('16_0.pdf', $this->aturan($h, 'ttd_penerima')['catatan']);
    }

    public function test_hanya_rekap_tanpa_tanda_tangan_diserahkan_ke_verifikator(): void
    {
        $h = $this->nilai($this->klaim(16, 3, [
            $this->fi(['jumlah_orang_tertulis' => '900', 'bentuk_bukti_penerima' => 'rekap_angka', 'ada_tanda_tangan_penerima' => 'tidak']),
        ], 'Jumlah Penerima Manfaat'));

        $this->assertNull($h->bintang_sistem);
        $this->assertSame(HasilScreening::PERLU_TINJAU_MANUAL, $h->status_screening);
    }

    public function test_layanan_daring_tangkapan_layar_jumlah_pengguna_tidak_perlu_tanda_tangan(): void
    {
        $h = $this->nilai($this->klaim(16, 3, [
            $this->fi(['jumlah_orang_tertulis' => '1.200', 'bentuk_bukti_penerima' => 'tangkapan_layar_pengguna', 'ada_tanda_tangan_penerima' => 'tidak']),
        ], 'Jumlah Penerima Manfaat'));

        $this->assertSame(3, $h->bintang_sistem, $h->alasan);
        $this->assertNull($this->aturan($h, 'ttd_penerima'));
    }

    public function test_daftar_sebagian_bertanda_tangan_diberi_peringatan(): void
    {
        $h = $this->nilai($this->klaim(16, 2, [
            $this->fi(['jumlah_orang_tertulis' => '250', 'bentuk_bukti_penerima' => 'daftar_penerima', 'ada_tanda_tangan_penerima' => 'sebagian']),
        ], 'Jumlah Penerima Manfaat'));

        $this->assertSame(2, $h->bintang_sistem);
        $this->assertNotNull($this->aturan($h, 'ttd_sebagian'));
    }

    /* ---------------- 19. Monev ---------------- */

    public function test_laporan_ikm_buatan_lembaga_luar_tetap_bintang_dua(): void
    {
        $h = $this->nilai($this->klaim(19, 3, [
            $this->fi(['jenis_monev' => 'eksternal', 'berbasis_penelitian' => 'ya', 'survei_kepuasan' => 'ya', 'isi_utama' => 'perhitungan_ikm']),
        ]));

        $this->assertSame(2, $h->bintang_sistem, $h->alasan);
        $this->assertNotNull($this->aturan($h, 'monev_ikm'));
    }

    public function test_kajian_keberhasilan_inovasi_bintang_tiga(): void
    {
        $h = $this->nilai($this->klaim(19, 3, [
            $this->fi(['jenis_monev' => 'eksternal', 'berbasis_penelitian' => 'ya', 'isi_utama' => 'kajian_analisis']),
        ]));

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertNull($this->aturan($h, 'monev_ikm'));
    }

    public function test_testimoni_pengguna_bintang_satu(): void
    {
        $h = $this->nilai($this->klaim(19, 1, [
            $this->fi(['jenis_monev' => 'internal', 'berbasis_penelitian' => 'tidak', 'survei_kepuasan' => 'tidak', 'isi_utama' => 'testimoni']),
        ]));

        $this->assertSame(1, $h->bintang_sistem);
    }
}
