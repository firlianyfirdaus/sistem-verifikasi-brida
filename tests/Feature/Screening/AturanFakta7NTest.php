<?php

namespace Tests\Feature\Screening;

use App\Models\HasilEkstraksi;
use App\Models\HasilScreening;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Services\GeminiService;
use App\Services\PenilaianBintangService;
use App\Services\ScreeningDokumenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

/**
 * Tahap 7N: sidik untuk semua jenis bukti (kecuali video) dan perbaikan aturan dari uji nyata 7M.
 * Pola yang diuji (dengan data sintetis): tabel daftar hadir yang sama ditempel di bawah kop kegiatan
 * lain, sampul yang hanya beda tahun, foto yang dipakai ulang, SK antartahun pada SDM, rekap tanpa
 * tanda tangan pada Kemanfaatan, sertifikat di berkas gabungan, dan a.n. Kepala Daerah pada Pelaksana.
 */
class AturanFakta7NTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    private const INDIKATOR = [
        2 => ['Ketersediaan SDM', 2, true], 3 => ['Dukungan Anggaran', 2, false],
        4 => ['Bimtek Inovasi', 1, false], 7 => ['Pelaksana Inovasi', 1, false],
        9 => ['Sosialisasi Inovasi', 1, false], 12 => ['Kemudahan Proses', 2, false],
        13 => ['Layanan Terintegrasi', 2, false], 16 => ['Kemanfaatan Inovasi', 3, true],
    ];

    protected static ?string $alasanTanpaOcr = null;

    protected static bool $sudahGenerate = false;

    private ?Inovasi $inovasi = null;

    private array $indikator = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (! self::$sudahGenerate) {
            Process::run(['python', base_path('tests/fixtures/eviden/generate_eviden_sintetis.py')]);
            self::$sudahGenerate = true;
        }
        Storage::fake('local');
        Carbon::setTestNow('2026-12-01 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function butuhOcr(): void
    {
        if (self::$alasanTanpaOcr === null) {
            $env = array_filter(['TESSERACT_BIN' => config('screening.tesseract_bin'), 'PYTHON_USER_SITE' => config('screening.python_user_site')]);
            $hasil = Process::env($env)->run(['python', config('screening.skrip_olah_gambar'), 'ocr', base_path('tests/fixtures/eviden/sk_scan_sintetis.png')]);
            $json = json_decode($hasil->output(), true);
            self::$alasanTanpaOcr = ($json['ok'] ?? false) ? '' : ($json['galat'] ?? 'olah_gambar.py gagal dijalankan');
        }
        if (self::$alasanTanpaOcr !== '') {
            $this->markTestSkipped('OCR lokal belum siap: '.self::$alasanTanpaOcr);
        }
    }

    private function klaimKosong(int $nomor, ?int $bintang = null, ?string $varian = null): KlaimIndikator
    {
        [$nama, $bobot, $wajib] = self::INDIKATOR[$nomor];
        $this->indikator[$nomor] ??= $this->buatIndikatorScreening($nomor, $nama, $bobot, $wajib);
        [$indikator, $parameter] = $this->indikator[$nomor];
        $this->inovasi = $this->inovasi ? $this->buatInovasiScreening('Inovasi Contoh '.uniqid()) : $this->buatInovasiScreening('Inovasi Contoh Layanan');
        $klaim = $this->buatKlaimScreening($this->inovasi, $indikator, $bintang ? $parameter[$bintang] : null);
        if ($varian) {
            $klaim->update(['varian_dipilih' => $varian]);
        }

        return $klaim;
    }

    private function klaim(int $nomor, ?int $bintang, array $daftarFakta, ?string $varian = null): KlaimIndikator
    {
        $klaim = $this->klaimKosong($nomor, $bintang, $varian);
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

    private function fi(array $fakta, array $lain = []): array
    {
        return ['fakta_indikator' => $fakta] + $lain;
    }

    private function nilai(KlaimIndikator $klaim): HasilScreening
    {
        return app(PenilaianBintangService::class)->nilai($klaim->fresh());
    }

    private function aturan(HasilScreening $h, string $kode): ?array
    {
        return collect($h->aturan)->firstWhere('kode', $kode);
    }

    /** Proses berkas fixture lewat alur lengkap (ekstraksi lokal -> Gemini tiruan). */
    private function prosesBerkas(KlaimIndikator $klaim, array $berkas, array $faktaIndikator = []): void
    {
        config(['screening.aktif' => true, 'screening.gemini.api_key' => 'kunci-uji', 'screening.gemini.izinkan_berkas_utuh' => true]);
        RateLimiter::clear(GeminiService::KUNCI_LIMIT_MENIT);
        RateLimiter::clear(GeminiService::KUNCI_LIMIT_HARI);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(GeminiServiceTest::jawabanGemini([
            'jenis_dokumen' => 'lainnya',
            'tahun_dokumen' => 2025,
            'nama_inovasi_ditemukan' => true,
            'fakta_indikator' => $faktaIndikator,
            'kutipan' => [],
            'keyakinan' => 0.8,
        ]))]);
        foreach ($berkas as [$nama, $mime, $slot]) {
            $path = 'eviden_inovasi/'.uniqid().'_'.$nama;
            Storage::disk('local')->put($path, file_get_contents(base_path('tests/fixtures/eviden/'.$nama)));
            $dok = $this->buatDokumenScreening($klaim, $path, $mime, ['slot' => $slot, 'nama_berkas' => $nama]);
            $h = app(ScreeningDokumenService::class)->proses($dok);
            $this->assertNotEmpty($h->fakta['sistem']['sidik'] ?? null, "sidik {$nama}");
        }
    }

    /* ---------------- sidik untuk semua jenis bukti ---------------- */

    public function test_tabel_daftar_hadir_yang_sama_di_bawah_kop_kegiatan_lain_terdeteksi(): void
    {
        $this->butuhOcr();
        $klaim = $this->klaimKosong(4, 3);
        $this->prosesBerkas($klaim, [
            ['bimtek_tabel_sama_a_sintetis.pdf', 'application/pdf', null],
            ['bimtek_tabel_sama_b_sintetis.pdf', 'application/pdf', null],
            ['bimtek_tabel_lain_sintetis.pdf', 'application/pdf', null],
        ]);

        $catatan = $this->aturan($this->nilai($klaim), 'halaman_kembar')['catatan'] ?? '';
        $this->assertStringContainsString('bimtek_tabel_sama_a_sintetis.pdf hlm 2 = bimtek_tabel_sama_b_sintetis.pdf hlm 2 (gambar tertanam)', $catatan);
        $this->assertStringNotContainsString('bimtek_tabel_lain', $catatan, 'lembar isian lain dari formulir yang sama bukan kembar');
    }

    public function test_sampul_yang_hanya_beda_tahun_tidak_dianggap_kembar(): void
    {
        $this->butuhOcr();
        $klaim = $this->klaimKosong(3, 2);
        $this->prosesBerkas($klaim, [
            ['arkas_sampul_2024_sintetis.pdf', 'application/pdf', null],
            ['arkas_sampul_2025_sintetis.pdf', 'application/pdf', null],
        ]);

        $this->assertNull($this->aturan($this->nilai($klaim), 'halaman_kembar'));
    }

    public function test_foto_yang_dipakai_ulang_terdeteksi_walau_ukuran_dan_format_beda(): void
    {
        $this->butuhOcr();
        $klaim = $this->klaimKosong(9, 1);
        $this->prosesBerkas($klaim, [
            ['foto_kegiatan_sintetis.jpg', 'image/jpeg', 'sos_spanduk'],
            ['foto_kegiatan_salinan_sintetis.png', 'image/png', 'sos_medsos'],
        ]);

        $catatan = $this->aturan($this->nilai($klaim), 'halaman_kembar')['catatan'] ?? '';
        $this->assertStringContainsString('foto_kegiatan_sintetis.jpg hlm 1 = foto_kegiatan_salinan_sintetis.png hlm 1 (foto)', $catatan);
    }

    public function test_perbarui_data_sistem_tanpa_memanggil_gemini(): void
    {
        $this->butuhOcr();
        $klaim = $this->klaimKosong(4, 3);
        foreach (['bimtek_tabel_sama_a_sintetis.pdf', 'bimtek_tabel_sama_b_sintetis.pdf'] as $i => $nama) {
            $path = 'eviden_inovasi/'.uniqid().'_'.$nama;
            Storage::disk('local')->put($path, file_get_contents(base_path('tests/fixtures/eviden/'.$nama)));
            $dok = $this->buatDokumenScreening($klaim, $path, 'application/pdf', ['nama_berkas' => $nama]);
            // Hasil ekstraksi lama (sebelum 7N): fakta AI ada, sidik gambar belum ada.
            HasilEkstraksi::create([
                'id_dokumen' => $dok->id, 'jalur' => HasilEkstraksi::JALUR_TEKS, 'status' => HasilEkstraksi::STATUS_SELESAI,
                'versi_model' => 'gemini-uji', 'versi_prompt' => GeminiService::versiPrompt(4),
                'fakta' => ['jenis_dokumen' => 'lainnya', 'nama_inovasi_ditemukan' => true, 'kutipan' => [],
                    'fakta_indikator' => ['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => "202{$i}-05-05"], 'sistem' => ['kelompok_slot' => 'D']],
            ]);
        }
        Http::fake();
        $this->assertNull($this->aturan($this->nilai($klaim), 'halaman_kembar'));

        $this->artisan('screening:nilai', ['klaim' => $klaim->id, '--sistem-saja' => true])->assertSuccessful();

        Http::assertNothingSent();
        $klaim = $klaim->fresh();
        $e = $klaim->dokumenEvidens->first()->ekstraksiTerbaru;
        $this->assertSame('bimtek', $e->fakta['fakta_indikator']['jenis_kegiatan'], 'fakta AI dipertahankan');
        $this->assertSame(2, HasilEkstraksi::where('id_dokumen', $e->id_dokumen)->count(), 'riwayat lama tidak ditimpa');
        $this->assertStringContainsString('(gambar tertanam)', $this->aturan($this->nilai($klaim), 'halaman_kembar')['catatan'] ?? '');
        $this->artisan('screening:nilai', ['klaim' => $klaim->id, '--sistem-saja' => true, '--ulang' => true])->assertExitCode(2);
    }

    public function test_aturan_pembanding_halaman_gambar_dan_teks(): void
    {
        // Sidik identik di semua entri; yang membedakan hanya bagian dan teks halamannya.
        $g = base64_encode(str_repeat("\xA5", 2048));
        $h = $this->nilai($this->klaim(4, 2, [
            ['sistem' => ['sidik' => [['halaman' => 1, 'gambar' => $g, 'bagian' => 'halaman', 'teks_halaman' => 'aaaaaaaaaaaaaaaaaaaa']]]],
            ['sistem' => ['sidik' => [['halaman' => 1, 'gambar' => $g, 'bagian' => 'halaman', 'teks_halaman' => 'bbbbbbbbbbbbbbbbbbbb']]]],
        ]));
        $this->assertNull($this->aturan($h, 'halaman_kembar'), 'halaman utuh dengan teks berbeda bukan kembar');

        $h = $this->nilai($this->klaim(4, 2, [
            ['sistem' => ['sidik' => [['halaman' => 3, 'gambar' => $g, 'bagian' => 'tabel']]]],
            ['sistem' => ['sidik' => [['halaman' => 2, 'gambar' => $g, 'bagian' => 'gambar']]]],
        ]));
        $this->assertStringContainsString('4_0.pdf hlm 3 = 4_1.pdf hlm 2 (tabel)', $this->aturan($h, 'halaman_kembar')['catatan']);

        $h = $this->nilai($this->klaim(4, 2, [
            ['sistem' => ['sidik' => [['halaman' => 1, 'gambar' => $g, 'bagian' => 'halaman', 'teks_halaman' => 'aaaaaaaaaaaaaaaaaaaa']]]],
            ['sistem' => ['sidik' => [['halaman' => 2, 'gambar' => $g, 'bagian' => 'gambar']]]],
        ]));
        $this->assertNull($this->aturan($h, 'halaman_kembar'), 'halaman bertulisan tidak dibandingkan dengan gambar tertanam');
    }

    /* ---------------- 2. SDM ---------------- */

    public function test_sdm_memakai_dokumen_terbanyak_bukan_jumlah_sk_antartahun(): void
    {
        $h = $this->nilai($this->klaim(2, 3, [
            $this->fi(['jenis_penetapan' => 'sk', 'peran_tertulis' => 'ya'], ['sistem' => ['baris_daftar_nama' => 32, 'baris_ganda' => 1, 'sumber_hitung_baris' => 'tabel_pdf']]),
            $this->fi(['jenis_penetapan' => 'sk', 'peran_tertulis' => 'ya'], ['sistem' => ['baris_daftar_nama' => 15, 'sumber_hitung_baris' => 'garis_tabel_scan']]),
        ]));

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertStringContainsString('31 orang', $h->alasan);
        $this->assertNotNull($this->aturan($h, 'dekat_batas'));
    }

    /* ---------------- 16. Kemanfaatan ---------------- */

    public function test_baris_bertanda_tangan_didahulukan_atas_angka_rekap_tanpa_tanda_tangan(): void
    {
        $h = $this->nilai($this->klaim(16, 1, [
            $this->fi(['jumlah_orang_tertulis' => '636', 'bentuk_bukti_penerima' => 'daftar_penerima'],
                ['sistem' => ['baris_daftar_nama' => 133, 'baris_bertanda_tangan' => 131, 'total_tertulis_tabel' => 636, 'sumber_hitung_baris' => 'garis_tabel_scan']]),
        ], 'Jumlah Penerima Manfaat'));

        $this->assertSame(1, $h->bintang_sistem, $h->alasan);
        $this->assertSame(HasilScreening::COCOK, $h->status_screening);
        $this->assertStringContainsString('131', $this->aturan($h, 'rekap_tanpa_ttd')['catatan']);
        $this->assertNull($this->aturan($h, 'tertulis_vs_daftar'));
    }

    public function test_tanpa_hitungan_tanda_tangan_aturan_lama_tetap_berlaku(): void
    {
        $h = $this->nilai($this->klaim(16, 1, [
            $this->fi(['jumlah_orang_tertulis' => '636', 'bentuk_bukti_penerima' => 'daftar_penerima', 'ada_tanda_tangan_penerima' => 'ya'],
                ['sistem' => ['baris_daftar_nama' => 133, 'total_tertulis_tabel' => 636, 'sumber_hitung_baris' => 'garis_tabel_scan']]),
        ], 'Jumlah Penerima Manfaat'));

        $this->assertNull($h->bintang_sistem);
        $this->assertNotNull($this->aturan($h, 'tertulis_vs_daftar'));
    }

    /* ---------------- 4. Bimtek ---------------- */

    public function test_sertifikat_di_berkas_gabungan_tercatat(): void
    {
        $h = $this->nilai($this->klaim(4, 1, [
            $this->fi(['jenis_kegiatan' => 'bimtek', 'tanggal_kegiatan' => '2026-07-02', 'jenis_bukti' => 'undangan', 'memuat_sertifikat' => 'ya']),
        ]));

        $this->assertSame('lulus', $this->aturan($h, 'sertifikat_bimtek')['hasil']);
        $this->assertStringContainsString('sertifikat elektronik', config('screening_indikator.4.fakta.memuat_sertifikat'));
    }

    /* ---------------- 7. Pelaksana ---------------- */

    public function test_pelaksana_sk_kepala_pd_atas_nama_kepala_daerah_bintang_tiga(): void
    {
        $an = $this->nilai($this->klaim(7, 3, [
            $this->fi(['ada_pelaksana' => 'ya', 'jenis_penetapan_pelaksana' => 'kepala_perangkat_daerah', 'ditandatangani_atas_nama_kepala_daerah' => 'ya']),
        ]));
        $tanpa = $this->nilai($this->klaim(7, 3, [
            $this->fi(['ada_pelaksana' => 'ya', 'jenis_penetapan_pelaksana' => 'kepala_perangkat_daerah', 'ditandatangani_atas_nama_kepala_daerah' => 'tidak']),
        ]));

        $this->assertSame(3, $an->bintang_sistem);
        $this->assertSame(2, $tanpa->bintang_sistem);
        $this->assertStringContainsString('"an."', config('screening_indikator.7.fakta.ditandatangani_atas_nama_kepala_daerah'));
    }

    /* ---------------- 12. SOP dan 13. Integrasi ---------------- */

    public function test_penjelasan_sop_disahkan_menyebut_blok_pengesahan(): void
    {
        $teks = config('screening_indikator.12.fakta.sop_disahkan');

        $this->assertStringContainsString('Mengesahkan', $teks);
        $this->assertStringContainsString('Mengetahui', $teks);
        $this->assertSame('v4+f3', GeminiService::versiPrompt(12));
        $this->assertSame('v4+f3', GeminiService::versiPrompt(7));
    }

    public function test_integrasi_hanya_infografis_tanpa_cakupan_diserahkan_dengan_alasan_jelas(): void
    {
        $h = $this->nilai($this->klaim(13, 3, [
            $this->fi(['bukti_integrasi' => 'infografis_atau_pernyataan']),
        ]));

        $this->assertNull($h->bintang_sistem);
        $this->assertSame(HasilScreening::PERLU_TINJAU_MANUAL, $h->status_screening);
        $this->assertStringContainsString('hanya berupa infografis', $h->alasan);
    }

    /* ---------------- Tahap 7O: ornamen, strip kop/footer, nama berkas sama ---------------- */

    public function test_kop_footer_dan_ilustrasi_berulang_tidak_dianggap_kembar(): void
    {
        $this->butuhOcr();
        $klaim = $this->klaimKosong(4, 3);
        $this->prosesBerkas($klaim, [
            ['pedoman_ornamen_berulang_sintetis.pdf', 'application/pdf', null],
            ['surat_kop_sama_sintetis.pdf', 'application/pdf', null],
        ]);

        // Strip kop/footer tidak diberi sidik gambar; ilustrasi panduan tetap disidik (hanya tidak
        // dibandingkan di dalam dokumen yang sama).
        $sidik = $klaim->fresh()->dokumenEvidens->mapWithKeys(fn ($d) => [$d->nama_berkas => collect($d->ekstraksiTerbaru->fakta['sistem']['sidik'] ?? [])]);
        $this->assertSame(2, $sidik['pedoman_ornamen_berulang_sintetis.pdf']->where('bagian', 'gambar')->count());
        $this->assertSame(0, $sidik['surat_kop_sama_sintetis.pdf']->where('bagian', 'gambar')->count());
        $this->assertNull($this->aturan($this->nilai($klaim), 'halaman_kembar'));
    }

    public function test_pembanding_gambar_mengabaikan_sidik_minim_dan_ornamen_satu_dokumen(): void
    {
        $penuh = base64_encode(str_repeat("\xA5", 2048));
        $minim = base64_encode(str_repeat("\xA5", 8 * 30).str_repeat("\0", 8 * 226)); // 30 dari 256 blok

        $h = $this->nilai($this->klaim(3, 2, [
            ['sistem' => ['sidik' => [['halaman' => 1, 'gambar' => $minim, 'bagian' => 'gambar']]]],
            ['sistem' => ['sidik' => [['halaman' => 4, 'gambar' => $minim, 'bagian' => 'gambar']]]],
        ]));
        $this->assertNull($this->aturan($h, 'halaman_kembar'), 'strip/bidang polos terlalu sedikit detail');

        $h = $this->nilai($this->klaim(9, 2, [
            ['sistem' => ['sidik' => [['halaman' => 1, 'gambar' => $minim, 'bagian' => 'halaman', 'foto' => true]]]],
            ['sistem' => ['sidik' => [['halaman' => 1, 'gambar' => $minim, 'bagian' => 'halaman', 'foto' => true]]]],
        ]));
        $this->assertNotNull($this->aturan($h, 'halaman_kembar'), 'foto tetap dibandingkan');

        $h = $this->nilai($this->klaim(4, 2, [
            ['sistem' => ['sidik' => [['halaman' => 5, 'gambar' => $penuh, 'bagian' => 'gambar'], ['halaman' => 6, 'gambar' => $penuh, 'bagian' => 'gambar']]]],
        ]));
        $this->assertNull($this->aturan($h, 'halaman_kembar'), 'ilustrasi berulang dalam satu dokumen wajar');

        $h = $this->nilai($this->klaim(16, 2, [
            ['sistem' => ['sidik' => [['halaman' => 2, 'gambar' => $penuh, 'bagian' => 'halaman'], ['halaman' => 3, 'gambar' => $penuh, 'bagian' => 'halaman']]]],
        ]));
        $this->assertStringContainsString('16_0.pdf hlm 2 = 16_0.pdf hlm 3', $this->aturan($h, 'halaman_kembar')['catatan'] ?? '',
            'lembar pindaian yang digandakan di dalam satu dokumen tetap ditandai');
    }

    public function test_dokumen_berbeda_dengan_nama_berkas_sama_diberi_nomor_dokumen(): void
    {
        $g = base64_encode(str_repeat("\xA5", 2048));
        $klaim = $this->klaimKosong(4, 2);
        $id = [];
        foreach ([2, 3] as $hlm) {
            $dok = $this->buatDokumenScreening($klaim, 'eviden/'.uniqid().'.pdf', 'application/pdf', ['nama_berkas' => 'daftar_hadir.pdf']);
            HasilEkstraksi::create([
                'id_dokumen' => $dok->id,
                'jalur' => HasilEkstraksi::JALUR_TEKS,
                'status' => HasilEkstraksi::STATUS_SELESAI,
                'versi_model' => 'gemini-uji',
                'fakta' => ['jenis_dokumen' => 'lainnya', 'nama_inovasi_ditemukan' => true, 'fakta_indikator' => [],
                    'kutipan' => [], 'sistem' => ['sidik' => [['halaman' => $hlm, 'gambar' => $g, 'bagian' => 'gambar']]]],
            ]);
            $id[] = $dok->id;
        }

        $catatan = $this->aturan($this->nilai($klaim), 'halaman_kembar')['catatan'] ?? '';
        $this->assertStringContainsString("daftar_hadir.pdf (dokumen #{$id[0]}) hlm 2 = daftar_hadir.pdf (dokumen #{$id[1]}) hlm 3", $catatan);
    }

    /* ---------------- Tahap 7P: pengesahan berupa gambar ---------------- */

    public function test_pengesahan_sop_berupa_gambar_dibaca_sistem_walau_ai_menjawab_tidak(): void
    {
        $this->butuhOcr();
        $fi = [['kunci' => 'durasi_layanan_hari', 'nilai' => '1'], ['kunci' => 'sop_disahkan', 'nilai' => 'tidak']];

        $klaim = $this->klaimKosong(12, 3);
        $this->prosesBerkas($klaim, [['sop_pengesahan_gambar_sintetis.pdf', 'application/pdf', null]], $fi);
        $e = $klaim->fresh()->dokumenEvidens->first()->ekstraksiTerbaru;
        $this->assertSame([['halaman' => 1, 'label' => 'Disahkan Oleh']], $e->fakta['sistem']['pengesahan_bergambar'] ?? null);
        $this->assertStringContainsString('gambar tanda tangan/cap', collect($e->halaman_teks)->pluck('teks')->implode(' '),
            'AI diberi tahu bahwa ada pengesahan bergambar');
        $h = $this->nilai($klaim);
        $this->assertSame(3, $h->bintang_sistem);
        $this->assertNull($this->aturan($h, 'sop_belum_disahkan'));
        $this->assertSame('lulus', $this->aturan($h, 'sop_pengesahan_gambar')['hasil'] ?? null);

        $klaim = $this->klaimKosong(12, 3);
        $this->prosesBerkas($klaim, [['sop_tanpa_pengesahan_sintetis.pdf', 'application/pdf', null]], $fi);
        $this->assertArrayNotHasKey('pengesahan_bergambar', $klaim->fresh()->dokumenEvidens->first()->ekstraksiTerbaru->fakta['sistem']);
        $this->assertNotNull($this->aturan($this->nilai($klaim), 'sop_belum_disahkan'), 'kolom pengesahan kosong tetap diberi peringatan');
    }

    /* ---------------- Tahap 7Q: hitungan daftar nama yang lebih akurat ---------------- */

    public function test_tabel_bernomor_dengan_sel_gabungan_dihitung_per_nomor_dan_nama_bergeser_tetap_dibaca(): void
    {
        $this->butuhOcr();
        $klaim = $this->klaimKosong(2, 1);
        $this->prosesBerkas($klaim, [['sk_sel_gabungan_sintetis.pdf', 'application/pdf', null]],
            [['kunci' => 'jenis_penetapan', 'nilai' => 'sk'], ['kunci' => 'peran_tertulis', 'nilai' => 'ya']]);

        $sistem = $klaim->fresh()->dokumenEvidens->first()->ekstraksiTerbaru->fakta['sistem'];
        $this->assertSame(12, $sistem['baris_daftar_nama'], 'baris lanjutan tanpa nomor bukan orang baru');
        $this->assertSame(2, $sistem['baris_ganda'], 'nama di sel yang bergeser tetap dibandingkan; gelar terpotong bukan nama');
        $this->assertStringContainsString('10 orang', $this->nilai($klaim)->alasan);
    }

    public function test_sdm_mendahulukan_hitungan_pdf_berteks_atas_perkiraan_scan(): void
    {
        $h = $this->nilai($this->klaim(2, 3, [
            $this->fi(['jenis_penetapan' => 'sk', 'peran_tertulis' => 'ya'], ['sistem' => ['baris_daftar_nama' => 33, 'baris_ganda' => 2, 'sumber_hitung_baris' => 'tabel_pdf']]),
            $this->fi(['jenis_penetapan' => 'sk', 'peran_tertulis' => 'ya'], ['sistem' => ['baris_daftar_nama' => 35, 'sumber_hitung_baris' => 'garis_tabel_scan']]),
        ]));

        $this->assertSame(3, $h->bintang_sistem);
        $this->assertStringContainsString('31 orang', $h->alasan);
        $this->assertStringNotContainsString('scan', $h->alasan);
        $this->assertNull($this->aturan($h, 'perkiraan_scan'));
        $this->assertStringContainsString('2 baris', $this->aturan($h, 'baris_ganda')['catatan'] ?? '');

        $h = $this->nilai($this->klaim(2, 3, [
            $this->fi(['jenis_penetapan' => 'sk', 'peran_tertulis' => 'ya'], ['sistem' => ['baris_daftar_nama' => 35, 'sumber_hitung_baris' => 'garis_tabel_scan']]),
        ]));
        $this->assertStringContainsString('perkiraan hitungan baris dari scan', $h->alasan, 'tanpa sumber pasti, scan tetap dipakai sebagai perkiraan');
    }
}
