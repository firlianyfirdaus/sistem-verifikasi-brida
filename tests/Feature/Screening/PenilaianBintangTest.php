<?php

namespace Tests\Feature\Screening;

use App\Models\HasilEkstraksi;
use App\Models\HasilScreening;
use App\Models\ImporBaris;
use App\Models\ImporLaporan;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Services\GeminiService;
use App\Services\PenilaianBintangService;
use App\Services\ScreeningDokumenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

class PenilaianBintangTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    /** Bobot dan sifat wajib sesuai dokumen IID 2026. */
    private const INDIKATOR = [
        1 => ['Regulasi Inovasi Daerah', 3, true], 2 => ['Ketersediaan SDM', 1, false], 3 => ['Dukungan Anggaran', 2, true],
        4 => ['Bimtek Inovasi', 2, false], 5 => ['Integrasi RKPD', 2, false], 6 => ['Keterlibatan Aktor', 1, false],
        7 => ['Pelaksana Inovasi', 1, false], 8 => ['Jejaring Inovasi', 2, true], 9 => ['Sosialisasi', 1, false],
        10 => ['Pedoman Teknis', 1, false], 11 => ['Kemudahan Informasi', 1, false], 12 => ['Kemudahan Proses', 1, false],
        13 => ['Layanan Terintegrasi', 1, false], 14 => ['Replikasi', 2, false], 15 => ['Alat Kerja', 1, false],
        16 => ['Kemanfaatan Inovasi', 4, true], 17 => ['Kecepatan Penciptaan', 1, false], 18 => ['Penyelesaian Pengaduan', 2, false],
        19 => ['Monitoring dan Evaluasi', 1, false], 20 => ['Kualitas Inovasi', 5, true],
    ];

    private Inovasi $inovasi;

    protected function setUp(): void
    {
        parent::setUp();
        // "2 tahun terakhir" bergantung tanggal; dibekukan agar tes tidak berubah seiring waktu.
        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->inovasi = $this->buatInovasiScreening();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Hubungkan klaim dengan impor laporan bertanggal tertentu. */
    private function imporPada(KlaimIndikator $klaim, string $tanggal): void
    {
        $impor = ImporLaporan::create([
            'id_inovasi' => $klaim->id_inovasi, 'id_pengguna' => $this->inovasi->id_pengguna,
            'nama_berkas' => 'laporan.pdf', 'status' => 'selesai', 'path_privat' => 'x.pdf', 'hash_sha256' => md5($tanggal),
        ]);
        $impor->forceFill(['created_at' => $tanggal])->save();
        ImporBaris::create([
            'id_impor' => $impor->id, 'nomor_baris' => 1, 'id_indikator_terpetakan' => $klaim->id_indikator,
            'dikonfirmasi' => true, 'nama_indikator_laporan' => 'Bimtek', 'status_pemetaan' => 'otomatis', 'id_klaim' => $klaim->id,
        ]);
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
            if ($fakta === null) {
                HasilEkstraksi::create(['id_dokumen' => $dokumen->id, 'jalur' => HasilEkstraksi::JALUR_TEKS, 'status' => HasilEkstraksi::STATUS_GAGAL_AI]);

                continue;
            }
            HasilEkstraksi::create([
                'id_dokumen' => $dokumen->id,
                'jalur' => HasilEkstraksi::JALUR_TEKS,
                'status' => HasilEkstraksi::STATUS_SELESAI,
                'versi_model' => 'gemini-3.1-flash-lite',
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

    /* ---------------- status umum ---------------- */

    public function test_cocok_dan_poin_dihitung_dari_bobot(): void
    {
        $h = $this->nilai($this->klaim(1, 2, [$this->fi(['jenis_regulasi' => 'perkada'], ['tahun_dokumen' => 2025])]));

        $this->assertSame(HasilScreening::COCOK, $h->status_screening);
        $this->assertSame(2, $h->bintang_sistem);
        $this->assertSame(6.0, $h->poin_sistem);
        $this->assertSame(6.0, $h->poin_klaim);
        $this->assertSame('BSKDN-2026', $h->versi_aturan);
    }

    public function test_tidak_cocok_mengusulkan_bintang(): void
    {
        $h = $this->nilai($this->klaim(1, 3, [$this->fi(['jenis_regulasi' => 'sk_kepala_perangkat_daerah'])]));

        $this->assertSame(HasilScreening::TIDAK_COCOK, $h->status_screening);
        $this->assertSame(1, $h->bintang_sistem);
        $this->assertStringContainsString('Klaim 3 bintang, sistem mengusulkan 1 bintang', $h->alasan);
    }

    public function test_indikator_wajib_tanpa_bukti_sah_tidak_sesuai_ketentuan(): void
    {
        $h = $this->nilai($this->klaim(1, 3, [$this->fi(['jenis_regulasi' => 'lainnya'])]));
        $this->assertSame(HasilScreening::TIDAK_SESUAI_KETENTUAN, $h->status_screening);
        $this->assertNull($h->poin_sistem);
    }

    public function test_indikator_tidak_wajib_tanpa_bukti_sah_tidak_sesuai(): void
    {
        $h = $this->nilai($this->klaim(9, 2, [$this->fi(['jenis_media_sosialisasi' => 'media_sosial', 'nama_inovasi_terlihat' => 'tidak'], ['nama_inovasi_ditemukan' => false])]));
        $this->assertSame(HasilScreening::TIDAK_SESUAI, $h->status_screening);
    }

    public function test_nama_inovasi_tidak_ditemukan_menggagalkan_indikator_dokumen(): void
    {
        $h = $this->nilai($this->klaim(8, 3, [$this->fi(['jumlah_perangkat_daerah' => '6'], ['nama_inovasi_ditemukan' => false])]));

        $this->assertSame(HasilScreening::TIDAK_SESUAI_KETENTUAN, $h->status_screening);
        $this->assertSame('gagal', collect($h->aturan)->firstWhere('kode', 'nama_inovasi')['hasil']);
    }

    public function test_nama_inovasi_tidak_terlihat_hanya_peringatan_untuk_tangkapan_layar(): void
    {
        $h = $this->nilai($this->klaim(15, 3, [$this->fi(['jenis_alat_kerja' => 'daring'], ['nama_inovasi_ditemukan' => false])]));

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertSame('peringatan', collect($h->aturan)->firstWhere('kode', 'nama_inovasi')['hasil']);
    }

    public function test_nama_ditemukan_sistem_di_teks_walau_ai_menjawab_tidak(): void
    {
        // Kasus nyata: lampiran SK memuat "Nama Inovasi : Genting (Agen Anti-Bullying)",
        // tetapi hasil AI lama menandai nama_inovasi_ditemukan = false.
        $klaim = $this->klaim(6, 3, [$this->fi(['jumlah_unsur_aktor' => '6'], ['nama_inovasi_ditemukan' => false])]);
        $klaim->dokumenEvidens->first()->ekstraksiTerbaru->update([
            'halaman_teks' => [['halaman' => 2, 'teks' => 'Nama Inovasi : Genting (Agen Anti-Bullying)']],
        ]);

        $h = $this->nilai($klaim->fresh());

        $this->assertSame(3, $h->bintang_sistem);
        $nama = collect($h->aturan)->firstWhere('kode', 'nama_inovasi');
        $this->assertSame('lulus', $nama['hasil']);
        $this->assertStringContainsString('pencarian teks sistem', $nama['catatan']);
    }

    public function test_nama_pokok_tidak_cocok_dengan_kata_yang_lebih_panjang(): void
    {
        // "Genting" tidak boleh cocok dengan "Gentingan" (pencarian per kata utuh).
        $klaim = $this->klaim(6, 3, [$this->fi(['jumlah_unsur_aktor' => '6'], ['nama_inovasi_ditemukan' => false])]);
        $klaim->dokumenEvidens->first()->ekstraksiTerbaru->update([
            'halaman_teks' => [['halaman' => 1, 'teks' => 'Kelurahan Gentingan, kegiatan rutin']],
        ]);

        $this->assertSame(HasilScreening::TIDAK_SESUAI, $this->nilai($klaim->fresh())->status_screening);
    }

    public function test_nama_satu_kata_yang_ditulis_terpisah_tetap_ditemukan(): void
    {
        // Kasus SIMAPAN (Prov. Riau): SK penetapan menulis "SI MAPAN" dengan spasi.
        $this->inovasi->update(['nama_inovasi' => 'SIMAPAN']);
        $klaim = $this->klaim(6, 3, [$this->fi(['jumlah_unsur_aktor' => '6'], ['nama_inovasi_ditemukan' => false])]);
        $klaim->dokumenEvidens->first()->ekstraksiTerbaru->update([
            'halaman_teks' => [['halaman' => 3, 'teks' => '1. Sistem Informasi Manajemen Pajak Air Permukaan (SI MAPAN) - penerapan']],
        ]);

        $this->assertSame('lulus', collect($this->nilai($klaim->fresh())->aturan)->firstWhere('kode', 'nama_inovasi')['hasil']);
    }

    public function test_nama_terpisah_tidak_cocok_dengan_gabungan_kata_lain(): void
    {
        $this->inovasi->update(['nama_inovasi' => 'SIMAPAN']);
        $klaim = $this->klaim(6, 3, [$this->fi(['jumlah_unsur_aktor' => '6'], ['nama_inovasi_ditemukan' => false])]);
        $klaim->dokumenEvidens->first()->ekstraksiTerbaru->update([
            'halaman_teks' => [['halaman' => 1, 'teks' => 'Kasi Mapanggil dan pemeriksaan pajak air']],
        ]);

        $this->assertSame(HasilScreening::TIDAK_SESUAI, $this->nilai($klaim->fresh())->status_screening);
    }

    public function test_nama_tidak_terdeteksi_pada_scan_atau_foto_perlu_tinjau_dengan_usulan(): void
    {
        $klaim = $this->klaim(7, 3, [$this->fi(['jenis_penetapan_pelaksana' => 'sk_kepala_perangkat_daerah'], ['nama_inovasi_ditemukan' => false])]);
        $klaim->dokumenEvidens->first()->ekstraksiTerbaru->update(['jalur' => HasilEkstraksi::JALUR_OCR]);

        $h = $this->nilai($klaim->fresh());

        $this->assertSame(HasilScreening::PERLU_TINJAU_MANUAL, $h->status_screening);
        $this->assertNull($h->bintang_sistem);
        $this->assertStringContainsString('sistem mengusulkan 2 bintang', $h->alasan);
    }

    /* ---------------- bimtek: nama tidak wajib, "2 tahun terakhir" ikut tanggal impor ---------------- */

    public function test_bimtek_tanpa_nama_inovasi_tetap_dinilai_dengan_peringatan(): void
    {
        $h = $this->nilai($this->klaim(4, 3, [
            $this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2025-09-10'], ['nama_inovasi_ditemukan' => false]),
            $this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2026-07-20'], ['nama_inovasi_ditemukan' => false]),
        ]));

        $this->assertSame(2, $h->bintang_sistem);
        $this->assertSame(HasilScreening::TIDAK_COCOK, $h->status_screening);
        $nama = collect($h->aturan)->firstWhere('kode', 'nama_inovasi');
        $this->assertSame('peringatan', $nama['hasil']);
        $this->assertStringContainsString('tidak mensyaratkan nama inovasi', $nama['catatan']);
    }

    public function test_bimtek_dihitung_tiga_tahun_dari_tahun_ukur_tanpa_peduli_tanggal_impor(): void
    {
        // BSKDN 2026 hal. 40: "Dalam 3 tahun (T-2,T-1,T-0)"; tahun ukur 2026 -> 2024-2026.
        $klaim = $this->klaim(4, 3, [
            $this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2024-12-05']),
            $this->fi(['jenis_kegiatan' => 'training', 'tanggal_kegiatan' => '2025-09-10']),
            $this->fi(['jenis_kegiatan' => 'tot', 'tanggal_kegiatan' => '2026-03-02']),
        ]);
        foreach (['2026-04-15 09:00:00', '2026-08-28 09:00:00'] as $tanggal) {
            $this->imporPada($klaim, $tanggal);
            $h = $this->nilai($klaim->fresh());
            $this->assertSame(3, $h->bintang_sistem, "Impor {$tanggal}");
            $this->assertSame(HasilScreening::COCOK, $h->status_screening);
        }
    }

    public function test_bimtek_di_luar_tiga_tahun_tidak_dihitung(): void
    {
        $h = $this->nilai($this->klaim(4, 3, [
            $this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2023-11-20']),
            $this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2024-02-01']),
            $this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2025-05-05']),
        ]));

        $this->assertSame(2, $h->bintang_sistem);
        $luar = collect($h->aturan)->firstWhere('kode', 'kegiatan_luar_rentang');
        $this->assertSame('peringatan', $luar['hasil']);
        $this->assertStringContainsString('2023', $luar['catatan']);
    }

    public function test_dua_tahun_terakhir_mengikuti_tahun_ukur(): void
    {
        // Aktor (hal. 41) "(T-1 dan/atau T-2)", dokumen boleh terbit T-0: tahun ukur 2026 -> kegiatan 2024-2025.
        $h = $this->nilai($this->klaim(6, 3, [$this->fi(['jumlah_unsur_aktor' => '5'], ['tahun_dokumen' => 2026])]));

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertStringContainsString('kegiatan 2024–2025', collect($h->aturan)->firstWhere('kode', 'patokan_tahun')['catatan']);
        $this->assertSame('lulus', collect($h->aturan)->firstWhere('kode', 'rentang_tahun')['hasil']);
    }

    public function test_pedoman_elektronik_dengan_tautan_akses_dianggap_daring(): void
    {
        $h = $this->nilai($this->klaim(10, 3, [$this->fi(['bentuk_pedoman' => 'elektronik', 'tautan_akses' => 'https://genting.makassarkota.go.id/panduan'])]));

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertSame('peringatan', collect($h->aturan)->firstWhere('kode', 'tautan_pedoman')['hasil']);
    }

    public function test_pedoman_elektronik_tanpa_tautan_tetap_dua(): void
    {
        $h = $this->nilai($this->klaim(10, 3, [$this->fi(['bentuk_pedoman' => 'elektronik', 'tautan_akses' => ''])]));
        $this->assertSame(2, $h->bintang_sistem);
    }

    public static function monev(): array
    {
        return [
            'hasil penelitian -> 3' => [['jenis_monev' => 'skm', 'berbasis_penelitian' => 'ya', 'survei_kepuasan' => 'ya'], 3],
            'survei kepuasan -> 2' => [['jenis_monev' => 'internal', 'berbasis_penelitian' => 'tidak', 'survei_kepuasan' => 'ya'], 2],
            'internal -> 1' => [['jenis_monev' => 'internal', 'berbasis_penelitian' => 'tidak', 'survei_kepuasan' => 'tidak'], 1],
        ];
    }

    #[DataProvider('monev')]
    public function test_monev_sesuai_teks_iid(array $fakta, int $harapan): void
    {
        $h = $this->nilai($this->klaim(19, 3, [$this->fi($fakta)]));
        $this->assertSame($harapan, $h->bintang_sistem, $h->alasan);
    }

    public function test_perda_landasan_inovasi_daerah_dengan_sk_yang_memuat_nama_bintang_tiga(): void
    {
        // Lampiran II catatan b (kasus Genting): Perda tentang Inovasi Daerah tanpa nama inovasi
        // + SK Kepala PD a.n. Kepala Daerah yang memuat nama inovasi = Perda (bintang 3).
        $h = $this->nilai($this->klaim(1, 3, [
            $this->fi(['jenis_regulasi' => 'sk_kepala_perangkat_daerah', 'nama_inovasi_disebut_dalam_regulasi' => 'ya'], ['tahun_dokumen' => 2025]),
            $this->fi(['jenis_regulasi' => 'perda', 'nama_inovasi_disebut_dalam_regulasi' => 'tidak', 'perda_tentang_inovasi_daerah' => 'ya'], ['tahun_dokumen' => 2022, 'nama_inovasi_ditemukan' => false]),
        ]));

        $this->assertSame(3, $h->bintang_sistem, $h->alasan);
        $this->assertSame(HasilScreening::COCOK, $h->status_screening);
        $landasan = collect($h->aturan)->firstWhere('kode', 'perda_landasan');
        $this->assertSame('peringatan', $landasan['hasil']);
        $this->assertStringContainsString('juncto', $landasan['catatan']);
        $this->assertNull(collect($h->aturan)->firstWhere('kode', 'regulasi_umum'));
    }

    public function test_perda_bukan_tentang_inovasi_daerah_tidak_dihitung(): void
    {
        $h = $this->nilai($this->klaim(1, 3, [
            $this->fi(['jenis_regulasi' => 'sk_kepala_perangkat_daerah', 'nama_inovasi_disebut_dalam_regulasi' => 'ya']),
            $this->fi(['jenis_regulasi' => 'perda', 'nama_inovasi_disebut_dalam_regulasi' => 'tidak', 'perda_tentang_inovasi_daerah' => 'tidak'], ['nama_inovasi_ditemukan' => false]),
        ]));

        $this->assertSame(1, $h->bintang_sistem);
        $this->assertSame(HasilScreening::TIDAK_COCOK, $h->status_screening);
        $this->assertSame('peringatan', collect($h->aturan)->firstWhere('kode', 'regulasi_umum')['hasil']);
    }

    public function test_perda_landasan_fakta_lama_dan_tahun_berjalan_diberi_catatan(): void
    {
        $h = $this->nilai($this->klaim(1, 3, [
            $this->fi(['jenis_regulasi' => 'sk_kepala_daerah', 'nama_inovasi_disebut_dalam_regulasi' => 'ya']),
            $this->fi(['jenis_regulasi' => 'perda', 'nama_inovasi_disebut_dalam_regulasi' => 'tidak'], ['tahun_dokumen' => 2026, 'nama_inovasi_ditemukan' => false]),
        ]));

        $this->assertSame(3, $h->bintang_sistem);
        $catatan = collect($h->aturan)->firstWhere('kode', 'perda_landasan')['catatan'];
        $this->assertStringContainsString('memang tentang inovasi daerah', $catatan);
        $this->assertStringContainsString('sebelum 2026', $catatan);
    }

    public function test_perda_yang_menyebut_nama_inovasi_bintang_tiga(): void
    {
        $h = $this->nilai($this->klaim(1, 3, [$this->fi(['jenis_regulasi' => 'perda', 'nama_inovasi_disebut_dalam_regulasi' => 'ya'])]));
        $this->assertSame(3, $h->bintang_sistem);
    }

    public function test_hanya_regulasi_umum_tidak_sesuai_ketentuan(): void
    {
        $klaim = $this->klaim(1, 3, [
            $this->fi(['jenis_regulasi' => 'perda'], ['nama_inovasi_ditemukan' => false]),
            $this->fi(['jenis_kegiatan' => 'lainnya'], ['nama_inovasi_ditemukan' => true, 'jenis_dokumen' => 'laporan_kegiatan']),
        ]);
        $h = $this->nilai($klaim);
        $this->assertSame(HasilScreening::TIDAK_SESUAI_KETENTUAN, $h->status_screening);
    }

    public function test_indikator_20_selalu_manual(): void
    {
        $h = $this->nilai($this->klaim(20, 3, [$this->fi([])]));
        $this->assertSame(HasilScreening::PERLU_TINJAU_MANUAL, $h->status_screening);
        $this->assertNull($h->bintang_sistem);
    }

    public function test_semua_dokumen_gagal_perlu_tinjau_manual(): void
    {
        $h = $this->nilai($this->klaim(2, 2, [null, null]));

        $this->assertSame(HasilScreening::PERLU_TINJAU_MANUAL, $h->status_screening);
        $this->assertSame(2, $h->dokumen_gagal);
    }

    public function test_sebagian_dokumen_gagal_dicatat_di_alasan(): void
    {
        $h = $this->nilai($this->klaim(7, 2, [$this->fi(['jenis_penetapan_pelaksana' => 'sk_kepala_perangkat_daerah']), null]));

        $this->assertSame(2, $h->bintang_sistem);
        $this->assertSame(1, $h->dokumen_gagal);
        $this->assertStringContainsString('1 dari 2 dokumen tidak dapat diperiksa', $h->alasan);
    }

    public function test_angka_tidak_terbaca_perlu_tinjau_manual(): void
    {
        $h = $this->nilai($this->klaim(12, 3, [$this->fi(['durasi_layanan_hari' => 'tidak disebutkan'])]));
        $this->assertSame(HasilScreening::PERLU_TINJAU_MANUAL, $h->status_screening);
    }

    /* ---------------- batas angka per indikator ---------------- */

    public static function batasAngka(): array
    {
        return [
            'SDM 30 -> 2' => [2, ['jumlah_orang_tertulis' => '30 orang'], 2],
            'SDM 31 -> 3' => [2, ['jumlah_orang_tertulis' => '31'], 3],
            'SDM 10 -> 1' => [2, ['jumlah_orang_tertulis' => '10'], 1],
            'SDM 11 -> 2' => [2, ['jumlah_orang_tertulis' => '11'], 2],
            'Aktor 3 -> 1' => [6, ['jumlah_unsur_aktor' => '3'], 1],
            'Aktor 4 -> 2' => [6, ['jumlah_unsur_aktor' => '4'], 2],
            'Aktor 5 -> 3' => [6, ['jumlah_unsur_aktor' => '5'], 3],
            'Aktor 6 -> 3' => [6, ['jumlah_unsur_aktor' => '6'], 3],
            'Aktor 2 -> gagal' => [6, ['jumlah_unsur_aktor' => '2'], null],
            'Jejaring 1 -> gagal' => [8, ['jumlah_perangkat_daerah' => '1'], null],
            'Jejaring 2 -> 1' => [8, ['jumlah_perangkat_daerah' => '2'], 1],
            'Jejaring 3 -> 2' => [8, ['jumlah_perangkat_daerah' => '3'], 2],
            'Jejaring 4 -> 2' => [8, ['jumlah_perangkat_daerah' => '4'], 2],
            'Jejaring 5 -> 3' => [8, ['jumlah_perangkat_daerah' => '5'], 3],
            'Proses 1 hari -> 3' => [12, ['durasi_layanan_hari' => '1 hari'], 3],
            'Proses 2 hari -> 2' => [12, ['durasi_layanan_hari' => '2'], 2],
            'Proses 5 hari -> 2' => [12, ['durasi_layanan_hari' => '5'], 2],
            'Proses 6 hari -> 1' => [12, ['durasi_layanan_hari' => '6'], 1],
            'Kecepatan 4 bln -> 3' => [17, ['durasi_penciptaan_bulan' => '4'], 3],
            'Kecepatan 5 bln -> 2' => [17, ['durasi_penciptaan_bulan' => '5'], 2],
            'Kecepatan 8 bln -> 2' => [17, ['durasi_penciptaan_bulan' => '8'], 2],
            'Kecepatan 9 bln -> 1' => [17, ['durasi_penciptaan_bulan' => '9'], 1],
            'Kecepatan dari tanggal' => [17, ['tanggal_mulai_inisiatif' => '2025-01-01', 'tanggal_penerapan' => '2025-03-15'], 3],
            'Pengaduan 91% -> 3' => [18, ['persen_selesai' => '91%'], 3],
            'Pengaduan 90% -> 2' => [18, ['persen_selesai' => '90'], 2],
            'Pengaduan 86% -> 2' => [18, ['persen_selesai' => '86'], 2],
            'Pengaduan 51% -> 2' => [18, ['persen_selesai' => '51'], 2],
            'Pengaduan 50% -> 1' => [18, ['persen_selesai' => '50'], 1],
            'Pengaduan dari jumlah' => [18, ['jumlah_pengaduan' => '5', 'jumlah_selesai' => '5'], 3],
            'Pengaduan tidak ada -> 1' => [18, [], 1],
        ];
    }

    #[DataProvider('batasAngka')]
    public function test_batas_angka(int $nomor, array $fakta, ?int $harapan): void
    {
        $h = $this->nilai($this->klaim($nomor, 1, [$this->fi($fakta, ['tahun_dokumen' => 2026])]));
        $this->assertSame($harapan, $h->bintang_sistem, $h->alasan);
    }

    public static function kemanfaatan(): array
    {
        return [
            'orang 200 -> 1' => ['Jumlah Penerima Manfaat', ['jumlah_orang_tertulis' => '200'], 1],
            'orang 201 -> 2' => ['Jumlah Penerima Manfaat', ['jumlah_orang_tertulis' => '201'], 2],
            'orang 500 -> 2' => ['Jumlah Penerima Manfaat', ['jumlah_orang_tertulis' => '500'], 2],
            'orang 501 -> 3' => ['Jumlah Penerima Manfaat', ['jumlah_orang_tertulis' => '501'], 3],
            'orang ribuan bertitik' => ['Jumlah Penerima Manfaat', ['jumlah_orang_tertulis' => '1.250 orang'], 3],
            'unit 4.9% -> gagal' => ['% Peningkatan Jumlah Unit', ['persen_tertulis' => '4,9%'], null],
            'unit 5% -> 1' => ['% Peningkatan Jumlah Unit', ['persen_tertulis' => '5%'], 1],
            'unit 20% -> 1' => ['% Peningkatan Jumlah Unit', ['persen_tertulis' => '20'], 1],
            'unit 20.1% -> 2' => ['% Peningkatan Jumlah Unit', ['persen_tertulis' => '20,1'], 2],
            'unit 50% -> 2' => ['% Peningkatan Jumlah Unit', ['persen_tertulis' => '50'], 2],
            'unit 51% -> 3' => ['% Peningkatan Jumlah Unit', ['persen_tertulis' => '51'], 3],
            'efisiensi 10 -> 1' => ['Efisiensi Belanja', ['persen_tertulis' => '10'], 1],
            'efisiensi 10.1 -> 2' => ['Efisiensi Belanja', ['persen_tertulis' => '10.1'], 2],
            'efisiensi 20 -> 2' => ['Efisiensi Belanja', ['persen_tertulis' => '20'], 2],
            'efisiensi 21 -> 3' => ['Efisiensi Belanja', ['persen_tertulis' => '21'], 3],
            'pendapatan 9.99 -> 1' => ['Peningkatan Pendapatan', ['persen_tertulis' => '9,99'], 1],
            'pendapatan 10 -> 2' => ['Peningkatan Pendapatan', ['persen_tertulis' => '10'], 2],
            'pendapatan 19.99 -> 2' => ['Peningkatan Pendapatan', ['persen_tertulis' => '19,99'], 2],
            'pendapatan 20 -> 3' => ['Peningkatan Pendapatan', ['persen_tertulis' => '20'], 3],
            'produk 100 -> 1' => ['Jumlah Produk', ['jumlah_produk' => '100'], 1],
            'produk 200 -> 2' => ['Jumlah Produk', ['jumlah_produk' => '200'], 2],
            'produk 201 -> 3' => ['Jumlah Produk', ['jumlah_produk' => '201'], 3],
        ];
    }

    public function test_kemanfaatan_varian_dampak_dinilai_verifikator(): void
    {
        $h = $this->nilai($this->klaim(16, 1, [$this->fi(['persen_tertulis' => '2,64%'])], 'Dampak'));

        $this->assertSame(HasilScreening::PERLU_TINJAU_MANUAL, $h->status_screening);
        $this->assertNull($h->bintang_sistem, 'Angka persen tidak boleh dibaca sebagai varian lain');
        $this->assertStringContainsString('periode dengan tren kinerja positif', $h->alasan);
    }

    public static function dampak(): array
    {
        return [
            '1 periode -> 1' => [['jumlah_periode_tren_positif' => '1', 'cakupan_data_dampak' => 'unit_penerima'], 1],
            '2 periode -> 2' => [['jumlah_periode_tren_positif' => '2 semester'], 2],
            '4 periode -> 3' => [['jumlah_periode_tren_positif' => '4', 'cakupan_data_dampak' => 'unit_penerima'], 3],
        ];
    }

    #[DataProvider('dampak')]
    public function test_kemanfaatan_dampak_per_periode(array $fakta, int $harapan): void
    {
        $h = $this->nilai($this->klaim(16, 1, [$this->fi($fakta)], 'Dampak'));
        $this->assertSame($harapan, $h->bintang_sistem, $h->alasan);
        $this->assertStringContainsString('tren kinerja positif', $h->alasan);
    }

    public function test_kemanfaatan_dampak_data_makro_daerah_ditinjau_manual(): void
    {
        $h = $this->nilai($this->klaim(16, 1, [$this->fi(['jumlah_periode_tren_positif' => '3', 'cakupan_data_dampak' => 'makro_daerah'])], 'Dampak'));

        $this->assertSame(HasilScreening::PERLU_TINJAU_MANUAL, $h->status_screening);
        $this->assertStringContainsString('data makro daerah', $h->alasan);
    }

    public function test_pendapatan_dengan_bukti_tahun_berjalan_diberi_catatan_periode(): void
    {
        $h = $this->nilai($this->klaim(16, 3, [$this->fi(['persen_tertulis' => '25'], ['tahun_dokumen' => 2026])], 'Peningkatan Pendapatan'));

        $this->assertSame(3, $h->bintang_sistem);
        $catatan = collect($h->aturan)->firstWhere('kode', 'periode_pendapatan');
        $this->assertSame('peringatan', $catatan['hasil']);
        $this->assertStringContainsString('2025 dibanding 2024', $catatan['catatan']);
    }

    public function test_pengaduan_mencatat_rentang_dua_tahun(): void
    {
        $h = $this->nilai($this->klaim(18, 2, [$this->fi(['persen_selesai' => '75'], ['tahun_dokumen' => 2025])]));

        $this->assertSame(2, $h->bintang_sistem);
        $this->assertStringContainsString('dalam tahun terakhir', collect($h->aturan)->firstWhere('kode', 'patokan_pengaduan')['catatan']);
    }

    public function test_sosialisasi_berita_di_situs_pemerintah_dihitung_pemberitaan_pemda(): void
    {
        $h = $this->nilai($this->klaim(9, 3, [$this->fi(['jenis_media_sosialisasi' => 'media_berita_non_pemda', 'nama_media' => 'makassarkota.go.id', 'nama_inovasi_terlihat' => 'ya'])]));

        $this->assertSame(2, $h->bintang_sistem);
        $this->assertSame('peringatan', collect($h->aturan)->firstWhere('kode', 'media_milik_pemda')['hasil']);
    }

    public function test_sosialisasi_ekstraksi_lama_media_berita_diberi_peringatan(): void
    {
        $h = $this->nilai($this->klaim(9, 3, [$this->fi(['jenis_media_sosialisasi' => 'media_berita', 'nama_inovasi_terlihat' => 'ya'])]));

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertStringContainsString('bukan milik pemerintah daerah', collect($h->aturan)->firstWhere('kode', 'media_milik_pemda')['catatan']);
    }

    public function test_bimtek_tanpa_sertifikat_diberi_peringatan(): void
    {
        $tanpa = $this->nilai($this->klaim(4, 1, [$this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2025-05-05', 'jenis_bukti' => 'undangan'])]));
        $this->assertSame(1, $tanpa->bintang_sistem);
        $this->assertSame('peringatan', collect($tanpa->aturan)->firstWhere('kode', 'sertifikat_bimtek')['hasil']);
    }

    public function test_bimtek_dengan_sertifikat_lulus(): void
    {
        $ada = $this->nilai($this->klaim(4, 1, [
            $this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2025-05-05', 'jenis_bukti' => 'undangan']),
            $this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2025-05-05', 'jenis_bukti' => 'sertifikat']),
        ]));
        $this->assertSame('lulus', collect($ada->aturan)->firstWhere('kode', 'sertifikat_bimtek')['hasil']);
    }

    public function test_versi_prompt_per_indikator_hanya_mengulang_indikator_yang_faktanya_berubah(): void
    {
        config(['screening.gemini.versi_prompt' => 'v3']);
        $this->assertSame('v3+f3', GeminiService::versiPrompt(7)); // naik di 7N (fakta a.n. Kepala Daerah)
        $this->assertSame('v3', GeminiService::versiPrompt(15)); // indikator yang faktanya belum pernah berubah

        $pelaksana = $this->klaim(7, 2, [$this->fi(['jenis_penetapan_pelaksana' => 'sk_kepala_perangkat_daerah'])]);
        $pelaksana->dokumenEvidens->first()->ekstraksiTerbaru->update(['versi_prompt' => 'v3']);
        $aktor = $this->klaim(15, 2, [$this->fi(['jenis_alat_kerja' => 'elektronik'])]);
        $aktor->dokumenEvidens->first()->ekstraksiTerbaru->update(['versi_prompt' => 'v3']);

        $diproses = [];
        $this->mock(ScreeningDokumenService::class, function ($m) use (&$diproses) {
            $m->shouldReceive('proses')->andReturnUsing(function ($d) use (&$diproses) {
                $diproses[] = $d->id;

                return new HasilEkstraksi;
            });
        });

        $this->artisan('screening:nilai', ['--inovasi' => $this->inovasi->id, '--ulang' => true])->assertSuccessful();

        $this->assertSame([$pelaksana->dokumenEvidens->first()->id], $diproses);
    }

    #[DataProvider('kemanfaatan')]
    public function test_kemanfaatan_per_varian(string $varian, array $fakta, ?int $harapan): void
    {
        $h = $this->nilai($this->klaim(16, 1, [$this->fi($fakta)], $varian));
        $this->assertSame($harapan, $h->bintang_sistem, $h->alasan);
    }

    /* ---------------- kategori ---------------- */

    public static function kategori(): array
    {
        return [
            'regulasi perda' => [1, [['jenis_regulasi' => 'perda']], 3],
            'regulasi perkada mengalahkan SK' => [1, [['jenis_regulasi' => 'sk_kepala_daerah'], ['jenis_regulasi' => 'perkada']], 2],
            'regulasi SK kepala daerah' => [1, [['jenis_regulasi' => 'sk_kepala_daerah']], 1],
            'pelaksana SK kepala daerah' => [7, [['jenis_penetapan_pelaksana' => 'sk_kepala_daerah']], 3],
            'pelaksana tanpa SK' => [7, [['ada_pelaksana' => 'ya', 'jenis_penetapan_pelaksana' => 'tanpa_sk']], 1],
            'pelaksana kepala daerah (f2)' => [7, [['jenis_penetapan_pelaksana' => 'kepala_daerah']], 3],
            'pelaksana SK Kepala PD a.n. Kepala Daerah' => [7, [['jenis_penetapan_pelaksana' => 'kepala_pd_atas_nama_kepala_daerah']], 3],
            'pelaksana surat penugasan Kepala PD' => [7, [['jenis_penetapan_pelaksana' => 'kepala_perangkat_daerah']], 2],
            'pelaksana surat tugas kepala puskesmas' => [7, [['jenis_penetapan_pelaksana' => 'pimpinan_unit']], 2],
            'pelaksana tanpa penetapan' => [7, [['ada_pelaksana' => 'ya', 'jenis_penetapan_pelaksana' => 'tanpa_penetapan']], 1],
            'sosialisasi berita non pemda' => [9, [['jenis_media_sosialisasi' => 'media_berita_non_pemda', 'nama_media' => 'Tribun Timur', 'nama_inovasi_terlihat' => 'ya']], 3],
            'sosialisasi pemberitaan pemda' => [9, [['jenis_media_sosialisasi' => 'pemberitaan_pemda', 'nama_inovasi_terlihat' => 'ya']], 2],
            'sosialisasi media sosial' => [9, [['jenis_media_sosialisasi' => 'media_sosial', 'nama_inovasi_terlihat' => 'ya']], 2],
            'sosialisasi berita' => [9, [['jenis_media_sosialisasi' => 'media_berita', 'nama_inovasi_terlihat' => 'ya']], 3],
            'sosialisasi spanduk' => [9, [['jenis_media_sosialisasi' => 'foto_spanduk', 'nama_inovasi_terlihat' => 'ya']], 1],
            'pedoman daring' => [10, [['bentuk_pedoman' => 'daring']], 3],
            'pedoman cetak' => [10, [['bentuk_pedoman' => 'cetak']], 1],
            'media 1' => [11, [['media_informasi' => 'hotline']], 1],
            'media gabungan 3' => [11, [['media_informasi' => 'hotline'], ['media_informasi' => 'media_sosial, aplikasi_web']], 3],
            'integrasi antar unit' => [13, [['cakupan_integrasi' => 'antar_unit']], 3],
            'integrasi mandiri' => [13, [['cakupan_integrasi' => 'mandiri']], 1],
            'alat kerja elektronik' => [15, [['jenis_alat_kerja' => 'elektronik']], 2],
            'monev eksternal' => [19, [['jenis_monev' => 'eksternal']], 3],
            'monev skm' => [19, [['jenis_monev' => 'skm']], 2],
        ];
    }

    #[DataProvider('kategori')]
    public function test_kategori(int $nomor, array $daftar, int $harapan): void
    {
        $h = $this->nilai($this->klaim($nomor, 1, array_map(fn ($f) => $this->fi($f), $daftar)));
        $this->assertSame($harapan, $h->bintang_sistem, $h->alasan);
    }

    /* ---------------- tahun T-0/T-1/T-2 (tahun ukur 2026) ---------------- */

    public static function tahunAnggaran(): array
    {
        return [
            // Lampiran II hal. 38: dua tahun berturut-turut = T-1 dan T-0, atau T-1 dan T-2.
            'T0,T1,T2 -> 3' => [[2026, 2025, 2024], 3],
            'T1,T0 -> 2' => [[2025, 2026], 2],
            'T1,T2 -> 2' => [[2024, 2025], 2],
            'T0,T2 tanpa T1 -> 1' => [[2024, 2026], 1],
            'T1 saja -> 1' => [[2025], 1],
            'T2 saja -> 1' => [[2024], 1],
            'T0 saja -> 1' => [[2026], 1],
            'lama saja -> gagal' => [[2023], null],
        ];
    }

    #[DataProvider('tahunAnggaran')]
    public function test_anggaran_per_tahun(array $tahun, ?int $harapan): void
    {
        $daftar = array_map(fn ($t) => $this->fi(['tahun_anggaran' => (string) $t, 'kegiatan_inovasi_tercantum' => 'ya']), $tahun);
        $h = $this->nilai($this->klaim(3, 1, $daftar));
        $this->assertSame($harapan, $h->bintang_sistem, $h->alasan);
    }

    public function test_anggaran_tanpa_kegiatan_tidak_dihitung(): void
    {
        $h = $this->nilai($this->klaim(3, 2, [$this->fi(['tahun_anggaran' => '2025', 'kegiatan_inovasi_tercantum' => 'tidak'])]));

        $this->assertSame(HasilScreening::TIDAK_SESUAI_KETENTUAN, $h->status_screening);
        $this->assertNotNull(collect($h->aturan)->firstWhere('kode', 'tercantum_2025'));
    }

    public static function tahunRkpd(): array
    {
        return [
            'T1,T2,T0 -> 3' => [[2025, 2024, 2026], 3],
            'T1,T2 -> 2' => [[2025, 2024], 2],
            'T1 -> 1' => [[2025], 1],
            'T0 saja -> gagal' => [[2026], null],
        ];
    }

    #[DataProvider('tahunRkpd')]
    public function test_rkpd_per_tahun(array $tahun, ?int $harapan): void
    {
        $daftar = array_map(fn ($t) => $this->fi(['tahun_rkpd' => (string) $t, 'inovasi_tercantum_di_rkpd' => 'ya']), $tahun);
        $h = $this->nilai($this->klaim(5, 1, $daftar));
        $this->assertSame($harapan, $h->bintang_sistem, $h->alasan);
    }

    /* ---------------- bimtek, replikasi, jumlah orang ---------------- */

    public function test_bimtek_dihitung_per_tanggal_unik(): void
    {
        $dua = $this->nilai($this->klaim(4, 2, [
            $this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2025-08-01']),
            $this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2025-08-01']),
            $this->fi(['jenis_kegiatan' => 'training', 'tanggal_kegiatan' => '2025-09-10']),
        ]));
        $this->assertSame(2, $dua->bintang_sistem);
    }

    public function test_bimtek_fgd_atau_sharing_tidak_dihitung(): void
    {
        $h = $this->nilai($this->klaim(4, 1, [
            $this->fi(['jenis_kegiatan' => 'fgd', 'tanggal_kegiatan' => '2025-08-01']),
            $this->fi(['jenis_kegiatan' => 'sharing', 'tanggal_kegiatan' => '2025-09-01']),
        ]));
        $this->assertNull($h->bintang_sistem);
        $this->assertSame('peringatan', collect($h->aturan)->firstWhere('kode', 'bukan_bimtek')['hasil']);
    }

    public function test_bimtek_satu_kali_bersama_fgd_bintang_satu(): void
    {
        $satu = $this->nilai($this->klaim(4, 1, [
            $this->fi(['jenis_kegiatan' => 'fgd', 'tanggal_kegiatan' => '2025-08-01']),
            $this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2025-10-01']),
        ]));
        $this->assertSame(1, $satu->bintang_sistem);
    }

    public function test_inovasi_terlalu_baru_atau_belum_implementasi_diberi_peringatan_syarat(): void
    {
        // Lampiran I: IID 2026 menilai inovasi yang diterapkan 2024-2025 pada tahap penerapan.
        $klaim = $this->klaim(4, 1, [$this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2026-02-01'])]);
        $klaim->inovasi->update(['nomor_registrasi_bskdn' => '73.71-111111-2027', 'tahapan' => 'Uji Coba']);

        $h = $this->nilai($klaim->fresh());

        $syarat = collect($h->aturan)->firstWhere('kode', 'syarat_iid');
        $this->assertSame('peringatan', $syarat['hasil']);
        $this->assertStringContainsString('tahap Uji Coba', $syarat['catatan']);
        $this->assertStringContainsString('2027', $syarat['catatan']);
        $this->assertStringStartsWith('Perhatian: Belum memenuhi syarat IID', $h->alasan);
        $this->assertSame(1, $h->bintang_sistem, 'Bintang tidak diubah; keputusan di verifikator.');
    }

    public function test_tahun_ukur_tanpa_aturan_dinilai_dengan_aturan_terakhir_dan_diberi_peringatan(): void
    {
        $klaim = $this->klaim(6, 3, [$this->fi(['jumlah_unsur_aktor' => '5'], ['tahun_dokumen' => 2027])]);
        $klaim->inovasi->update(['tahun_ukur' => 2028]);

        $h = $this->nilai($klaim->fresh());

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertStringContainsString('IID 2028 belum ditetapkan', collect($h->aturan)->firstWhere('kode', 'versi_aturan')['catatan']);
        $this->assertNull(collect($h->aturan)->firstWhere('kode', 'syarat_iid'));
    }

    public function test_replikasi_mengabaikan_pemda_asal_dan_duplikat(): void
    {
        config(['screening_aturan.pemda_asal' => 'Kota Makassar']);
        $h = $this->nilai($this->klaim(14, 3, [
            $this->fi(['pemda_replikasi' => 'Kabupaten Tojo Una-Una']),
            $this->fi(['pemda_replikasi' => 'Pemerintah Kabupaten Tojo Una-Una']),
            $this->fi(['pemda_replikasi' => 'Kota Makassar']),
            $this->fi(['pemda_replikasi' => 'Kabupaten Gowa']),
        ]));

        $this->assertSame(2, $h->bintang_sistem);
        $this->assertSame(HasilScreening::TIDAK_COCOK, $h->status_screening);
    }

    public function test_replikasi_memakai_pemda_inovasi_dari_laporan(): void
    {
        // Inovasi Provinsi Riau yang diimpor ke aplikasi Makassar: Riau tidak dihitung, Makassar dihitung.
        config(['screening_aturan.pemda_asal' => 'Kota Makassar']);
        $klaim = $this->klaim(14, 2, [
            $this->fi(['pemda_replikasi' => 'Pemerintah Provinsi Riau']),
            $this->fi(['pemda_replikasi' => 'Kota Makassar']),
        ]);
        $klaim->inovasi->update(['pemda' => 'Provinsi Riau']);

        $h = $this->nilai($klaim->fresh());

        $this->assertSame(1, $h->bintang_sistem);
        $this->assertSame(['makassar'], $h->fakta_gabungan['pemda']);
    }

    public function test_jumlah_orang_pdf_teks_pakai_angka_terkecil(): void
    {
        $h = $this->nilai($this->klaim(2, 3, [$this->fi(['jumlah_orang_tertulis' => '45'], ['sistem' => ['baris_daftar_nama' => 28, 'sumber_hitung_baris' => 'tabel_pdf']])]));

        $this->assertSame(2, $h->bintang_sistem);
        $this->assertSame(28, $h->fakta_gabungan['nilai']);
        $this->assertSame('peringatan', collect($h->aturan)->firstWhere('kode', 'selisih_jumlah')['hasil']);
    }

    public function test_scan_tertulis_dan_daftar_beda_tingkat_diserahkan_ke_verifikator(): void
    {
        // Kasus nyata dok 41: rekap tertulis 636 (bintang 3), daftar nama terlampir 133 (bintang 2).
        $h = $this->nilai($this->klaim(16, 3, [$this->fi([], ['sistem' => ['baris_daftar_nama' => 133, 'total_tertulis_tabel' => 636, 'sumber_hitung_baris' => 'garis_tabel_scan']])], 'Jumlah Penerima Manfaat'));

        $this->assertSame(HasilScreening::PERLU_TINJAU_MANUAL, $h->status_screening);
        $this->assertNull($h->bintang_sistem);
        $this->assertStringContainsString('636', $h->alasan);
        $this->assertStringContainsString('133', $h->alasan);
        $this->assertSame('tidak_dapat_diperiksa', collect($h->aturan)->firstWhere('kode', 'tertulis_vs_daftar')['hasil']);
    }

    public function test_scan_tertulis_dan_daftar_satu_tingkat_memakai_angka_tertulis(): void
    {
        $h = $this->nilai($this->klaim(16, 3, [$this->fi(['jumlah_orang_tertulis' => '600'], ['sistem' => ['baris_daftar_nama' => 560, 'sumber_hitung_baris' => 'garis_tabel_scan']])], 'Jumlah Penerima Manfaat'));

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertSame(HasilScreening::COCOK, $h->status_screening);
        $this->assertStringContainsString('perkiraan dari scan', collect($h->aturan)->firstWhere('kode', 'selisih_jumlah')['catatan']);
    }

    public function test_total_rekap_dari_sistem_dipakai_sebagai_angka_tertulis(): void
    {
        $h = $this->nilai($this->klaim(16, 3, [$this->fi([], ['sistem' => ['total_tertulis_tabel' => 636, 'sumber_hitung_baris' => 'garis_tabel_scan']])], 'Jumlah Penerima Manfaat'));

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertSame(636, $h->fakta_gabungan['tertulis']);
    }

    public function test_jumlah_orang_hanya_dari_scan_diberi_peringatan(): void
    {
        $h = $this->nilai($this->klaim(2, 2, [$this->fi([], ['sistem' => ['baris_daftar_nama' => 15, 'sumber_hitung_baris' => 'garis_tabel_scan']])]));

        $this->assertSame(2, $h->bintang_sistem);
        $this->assertNotNull(collect($h->aturan)->firstWhere('kode', 'perkiraan_scan'));
    }

    /* ---------------- rentang tahun (K-17) ---------------- */

    public function test_tahun_mulai_dari_nomor_registrasi(): void
    {
        $this->inovasi->update(['nomor_registrasi_bskdn' => '73.71-229597-2025']);
        [$tahun, $catatan] = app(PenilaianBintangService::class)->tahunMulaiInovasi($this->klaim(2, 1, []));
        $this->assertSame(2025, $tahun);
        $this->assertNull($catatan);
    }

    public function test_tahun_mulai_tidak_konsisten_pakai_paling_awal(): void
    {
        $this->inovasi->update(['nomor_registrasi_bskdn' => '73.71-229597-2025']);
        $this->klaim(1, 2, [$this->fi(['jenis_regulasi' => 'sk_kepala_daerah'], ['tahun_dokumen' => 2024])]);
        [$tahun, $catatan] = app(PenilaianBintangService::class)->tahunMulaiInovasi($this->klaim(2, 1, []));

        $this->assertSame(2024, $tahun);
        $this->assertStringContainsString('tidak konsisten', $catatan);
    }

    public function test_tahun_mulai_mengabaikan_regulasi_umum_tanpa_nama_inovasi(): void
    {
        $this->inovasi->update(['nomor_registrasi_bskdn' => '73.71-229597-2025']);
        $this->klaim(1, 3, [
            $this->fi(['jenis_regulasi' => 'sk_kepala_perangkat_daerah', 'nama_inovasi_disebut_dalam_regulasi' => 'ya'], ['tahun_dokumen' => 2025]),
            $this->fi(['jenis_regulasi' => 'perda', 'nama_inovasi_disebut_dalam_regulasi' => 'tidak'], ['tahun_dokumen' => 2023, 'nama_inovasi_ditemukan' => false]),
        ]);
        [$tahun, $catatan] = app(PenilaianBintangService::class)->tahunMulaiInovasi($this->klaim(2, 1, []));

        $this->assertSame(2025, $tahun);
        $this->assertNull($catatan);
    }

    public function test_dokumen_di_luar_rentang_hanya_peringatan(): void
    {
        $h = $this->nilai($this->klaim(8, 3, [$this->fi(['jumlah_perangkat_daerah' => '5'], ['tahun_dokumen' => 2022])]));

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertSame(HasilScreening::COCOK, $h->status_screening);
        $rentang = collect($h->aturan)->firstWhere('kode', 'rentang_tahun');
        $this->assertSame('peringatan', $rentang['hasil']);
        $this->assertStringContainsString('2022', $rentang['catatan']);
    }

    public function test_dokumen_dalam_rentang_lulus(): void
    {
        $h = $this->nilai($this->klaim(18, 3, [$this->fi(['persen_selesai' => '100'], ['tahun_dokumen' => 2025])]));
        $this->assertSame('lulus', collect($h->aturan)->firstWhere('kode', 'rentang_tahun')['hasil']);
    }

    /* ---------------- perintah ---------------- */

    public function test_perintah_ulang_memproses_hasil_prompt_lama_dan_yang_belum_diekstrak(): void
    {
        config(['screening.gemini.versi_prompt' => 'v2']);
        $lama = $this->klaim(18, 3, [$this->fi(['persen_selesai' => '100'])]);
        $lama->dokumenEvidens->first()->ekstraksiTerbaru->update(['versi_prompt' => 'v1']);
        $baru = $this->klaim(15, 2, [$this->fi(['jenis_alat_kerja' => 'elektronik'])]);
        $baru->dokumenEvidens->first()->ekstraksiTerbaru->update(['versi_prompt' => 'v2']);
        $belum = $this->buatDokumenScreening($baru, 'eviden/belum.pdf');

        $diproses = [];
        $this->mock(ScreeningDokumenService::class, function ($m) use (&$diproses) {
            $m->shouldReceive('proses')->andReturnUsing(function ($d) use (&$diproses) {
                $diproses[] = $d->id;

                return new HasilEkstraksi;
            });
        });

        $this->artisan('screening:nilai', ['--inovasi' => $this->inovasi->id, '--ulang' => true])->assertSuccessful();

        sort($diproses);
        $this->assertSame([$lama->dokumenEvidens->first()->id, $belum->id], $diproses);
    }

    public function test_perintah_ekstrak_tidak_mengulang_hasil_prompt_lama(): void
    {
        $klaim = $this->klaim(18, 3, [$this->fi(['persen_selesai' => '100'])]);
        $klaim->dokumenEvidens->first()->ekstraksiTerbaru->update(['versi_prompt' => 'v1']);
        $this->mock(ScreeningDokumenService::class, fn ($m) => $m->shouldNotReceive('proses'));

        $this->artisan('screening:nilai', ['klaim' => $klaim->id, '--ekstrak' => true])->assertSuccessful();
    }

    public function test_perintah_nilai_per_inovasi(): void
    {
        $this->klaim(1, 2, [$this->fi(['jenis_regulasi' => 'sk_kepala_daerah'])]);
        $this->klaim(18, 3, [$this->fi(['persen_selesai' => '100'])]);

        $this->artisan('screening:nilai', ['--inovasi' => $this->inovasi->id])
            ->expectsOutputToContain('Total poin klaim: 12')
            ->assertSuccessful();

        $this->assertSame(2, HasilScreening::count());
    }
}
