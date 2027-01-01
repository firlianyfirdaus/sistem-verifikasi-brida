<?php

namespace Tests\Feature\Screening;

use App\Models\HasilEkstraksi;
use App\Models\HasilScreening;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Services\EkstraksiDokumenService;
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
 * Tahap 7K: pemrosesan lokal tanpa AI — highlight/stabilo, halaman kembar, baris bertanda tangan,
 * dan nama berulang di daftar. Semua fixture sintetis dan berlaku umum (tidak terikat satu inovasi).
 */
class PemrosesanLokalTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    private const INDIKATOR = [
        3 => ['Dukungan Anggaran', 2, false], 4 => ['Bimtek Inovasi', 2, false],
        5 => ['Integrasi RKPD', 2, false], 16 => ['Kemanfaatan Inovasi', 3, true],
    ];

    protected static ?string $alasanTanpaOcr = null;

    protected static bool $sudahGenerate = false;

    private ?Inovasi $inovasi = null;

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
            $hasil = Process::env($env)->run([
                'python', config('screening.skrip_olah_gambar'), 'ocr',
                base_path('tests/fixtures/eviden/sk_scan_sintetis.png'),
            ]);
            $json = json_decode($hasil->output(), true);
            self::$alasanTanpaOcr = ($json['ok'] ?? false) ? '' : ($json['galat'] ?? 'olah_gambar.py gagal dijalankan');
        }
        if (self::$alasanTanpaOcr !== '') {
            $this->markTestSkipped('OCR lokal belum siap: '.self::$alasanTanpaOcr);
        }
    }

    private function inovasi(): Inovasi
    {
        return $this->inovasi ??= $this->buatInovasiScreening('Inovasi Contoh Layanan');
    }

    private function klaimKosong(int $nomor, ?int $bintang = null, ?string $varian = null): KlaimIndikator
    {
        [$nama, $bobot, $wajib] = self::INDIKATOR[$nomor];
        [$indikator, $parameter] = $this->buatIndikatorScreening($nomor, $nama, $bobot, $wajib);
        $klaim = $this->buatKlaimScreening($this->inovasi(), $indikator, $bintang ? $parameter[$bintang] : null);
        if ($varian) {
            $klaim->update(['varian_dipilih' => $varian]);
        }

        return $klaim;
    }

    /** Klaim dengan fakta ekstraksi yang sudah jadi (tanpa skrip/AI). */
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

    private function dokumen(KlaimIndikator $klaim, string $fixture, string $mime, ?string $slot)
    {
        $path = 'eviden_inovasi/'.uniqid().'_'.$fixture;
        Storage::disk('local')->put($path, file_get_contents(base_path('tests/fixtures/eviden/'.$fixture)));

        return $this->buatDokumenScreening($klaim, $path, $mime, ['slot' => $slot, 'nama_berkas' => $fixture]);
    }

    private function nilai(KlaimIndikator $klaim): HasilScreening
    {
        return app(PenilaianBintangService::class)->nilai($klaim->fresh());
    }

    private function aturan(HasilScreening $h, string $kode): ?array
    {
        return collect($h->aturan)->firstWhere('kode', $kode);
    }

    /* ---------------- pemrosesan lokal: skrip Python ---------------- */

    public function test_tanda_tangan_daftar_hadir_scan_dihitung_tanpa_membaca_nama(): void
    {
        $this->butuhOcr();
        $service = app(EkstraksiDokumenService::class);
        $hasil = $service->ekstrak($this->dokumen($this->klaimKosong(4), 'daftar_hadir_scan_sintetis.png', 'image/png', 'bimtek_1_hadir'));

        $this->assertSame(27, EkstraksiDokumenService::barisDaftarNama($hasil['data']['tabel']));
        $this->assertSame(27, EkstraksiDokumenService::barisBertandaTangan($hasil['data']['tabel']));
        $teks = $service->teksUntukAi($hasil['data']);
        $this->assertStringContainsString('27 baris bertanda tangan/paraf', $teks);
        $this->assertStringNotContainsString('Peserta Sintetis', $teks);
        $this->assertArrayNotHasKey('stabilo', $hasil['data'], 'daftar nama tidak diperiksa stabilonya');
    }

    public function test_tanda_tangan_scan_campuran_sesuai_kunci(): void
    {
        // Kunci fixture: 133 baris terisi, satu baris tanpa tanda tangan; tabel rekap tidak dihitung.
        $this->butuhOcr();
        $hasil = app(EkstraksiDokumenService::class)
            ->ekstrak($this->dokumen($this->klaimKosong(16), 'kemanfaatan_scan_sintetis.pdf', 'application/pdf', 'kemanfaatan_penerima'));

        $this->assertSame(133, EkstraksiDokumenService::barisDaftarNama($hasil['data']['tabel']));
        $this->assertSame(132, EkstraksiDokumenService::barisBertandaTangan($hasil['data']['tabel']));
    }

    public function test_judul_kolom_ttd_yang_salah_terbaca_ocr_tetap_dikenali(): void
    {
        // Versi Tesseract berbeda membaca "TTD" pendek secara berbeda; hasil tidak boleh bergantung padanya.
        $kode = 'import sys; sys.path.insert(0, sys.argv[1]); import olah_gambar as o; '
            .'ya = ["TTD", "TID", "T1D", "TTO", "7TD", "ttd.", "Tanda Tangan", "Paraf"]; '
            .'tidak = ["No", "Nama", "Kelas", "NIK", "TIDAK", "Jabatan", "m0", "Total"]; '
            .'print(all(o._judul_ttd(t) for t in ya) and not any(o._judul_ttd(t) for t in tidak))';
        $env = array_filter(['PYTHON_USER_SITE' => config('screening.python_user_site')]);
        $hasil = Process::env($env)->run(['python', '-c', $kode, dirname(config('screening.skrip_olah_gambar'))]);

        $this->assertSame('True', trim($hasil->output()), $hasil->errorOutput());
    }

    public function test_kolom_ttd_dari_halaman_belakang_berlaku_mundur_dan_tanpa_judul_tidak_menebak(): void
    {
        $this->butuhOcr();
        // Skenario 1: judul TTD pertama yang terbaca dibuat gagal (seperti OCR di mesin lain) -> tetap 132.
        // Skenario 2: semua judul TTD gagal -> null (tidak menebak kolom).
        $kode = <<<'PY'
import sys, io, json, contextlib
sys.path.insert(0, sys.argv[1]); import olah_gambar as o
asli = o._ocr_pita
def jalan(batas):
    n = {"n": 0}
    def palsu(pyt, img):
        t = asli(pyt, img)
        if o._judul_ttd(t) and (batas is None or n["n"] < batas):
            n["n"] += 1
            return "m0"
        return t
    o._ocr_pita = palsu
    buf = io.StringIO()
    with contextlib.redirect_stdout(buf):
        r = o.perintah_ocr(sys.argv[2], "daftar", 30)
    d = r if isinstance(r, dict) else json.loads(buf.getvalue())
    return [t.get("baris_bertanda_tangan") for t in d["tabel"] if t["daftar_nama"]]
print(json.dumps([jalan(1), jalan(None)]))
PY;
        $env = array_filter(['TESSERACT_BIN' => config('screening.tesseract_bin'), 'PYTHON_USER_SITE' => config('screening.python_user_site')]);
        $hasil = Process::env($env)->timeout(300)->run(['python', '-c', $kode, dirname(config('screening.skrip_olah_gambar')),
            base_path('tests/fixtures/eviden/kemanfaatan_scan_sintetis.pdf')]);

        $this->assertSame([[132], [null]], json_decode(trim($hasil->output()), true), $hasil->errorOutput());
    }

    public function test_stabilo_scan_berwarna_dibaca_dan_warna_kepala_tabel_diabaikan(): void
    {
        $this->butuhOcr();
        $service = app(EkstraksiDokumenService::class);
        $hasil = $service->ekstrak($this->dokumen($this->klaimKosong(3), 'stabilo_scan_sintetis.png', 'image/png', null));

        $stabilo = collect($hasil['data']['stabilo'])->pluck('teks')->implode(' | ');
        $this->assertTrue($hasil['data']['stabilo_berwarna']);
        $this->assertCount(2, $hasil['data']['stabilo'], $stabilo);
        $this->assertStringContainsString('Inovasi Contoh', $stabilo);
        $this->assertStringContainsString('Narasumber', $stabilo);
        $this->assertStringNotContainsString('URAIAN', $stabilo, 'latar biru kepala tabel bukan stabilo');
        $this->assertStringContainsString('TEKS YANG DISTABILO', $service->teksUntukAi($hasil['data']));
    }

    public function test_scan_hitam_putih_stabilo_tidak_dapat_diperiksa(): void
    {
        $this->butuhOcr();
        $service = app(EkstraksiDokumenService::class);
        $hasil = $service->ekstrak($this->dokumen($this->klaimKosong(3), 'sk_scan_sintetis.png', 'image/png', null));

        $this->assertSame([], $hasil['data']['stabilo']);
        $this->assertFalse($hasil['data']['stabilo_berwarna']);
        $this->assertStringContainsString('hitam-putih', $service->teksUntukAi($hasil['data']));
    }

    public function test_stabilo_pdf_berteks_dibaca_dari_warna_latar(): void
    {
        $hasil = app(EkstraksiDokumenService::class)
            ->ekstrak($this->dokumen($this->klaimKosong(5), 'stabilo_teks_sintetis.pdf', 'application/pdf', null));

        $this->assertSame(['Pengembangan Layanan Inovasi Contoh'], collect($hasil['data']['stabilo'])->pluck('teks')->all());
        $this->assertTrue($hasil['data']['stabilo_berwarna']);
    }

    public function test_nama_berulang_di_daftar_pdf_dihitung_tanpa_menyimpan_nama(): void
    {
        $hasil = app(EkstraksiDokumenService::class)
            ->ekstrak($this->dokumen($this->klaimKosong(16), 'daftar_ganda_sintetis.pdf', 'application/pdf', 'kemanfaatan_penerima'));

        $this->assertSame(12, EkstraksiDokumenService::barisDaftarNama($hasil['data']['tabel']));
        $this->assertSame(2, EkstraksiDokumenService::barisGandaDaftarNama($hasil['data']['tabel']));
        $this->assertStringNotContainsString('Penerima Sintetis', json_encode($hasil['data']));
    }

    public function test_salinan_daftar_hadir_terdeteksi_kembar_tetapi_lembar_lain_tidak(): void
    {
        $this->butuhOcr();
        config(['screening.aktif' => true, 'screening.gemini.api_key' => 'kunci-uji']);
        RateLimiter::clear(GeminiService::KUNCI_LIMIT_MENIT);
        RateLimiter::clear(GeminiService::KUNCI_LIMIT_HARI);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(GeminiServiceTest::jawabanGemini([
            'jenis_dokumen' => 'daftar_hadir',
            'tahun_dokumen' => 2025,
            'nama_inovasi_ditemukan' => true,
            'fakta_indikator' => [['kunci' => 'jenis_kegiatan', 'nilai' => 'bimtek']],
            'kutipan' => [['fakta' => 'jenis_kegiatan', 'teks' => 'DAFTAR HADIR', 'halaman' => 1]],
            'keyakinan' => 0.8,
        ]))]);

        $klaim = $this->klaimKosong(4, 3);
        foreach ([['daftar_hadir_lembar_a_sintetis.png', 'image/png', 'bimtek_1_hadir'],
            ['daftar_hadir_lembar_b_sintetis.png', 'image/png', 'bimtek_2_hadir'],
            ['daftar_hadir_lembar_a_pindai_ulang_sintetis.jpg', 'image/jpeg', 'bimtek_3_hadir']] as [$berkas, $mime, $slot]) {
            $h = app(ScreeningDokumenService::class)->proses($this->dokumen($klaim, $berkas, $mime, $slot));
            $this->assertNotEmpty($h->fakta['sistem']['sidik'] ?? null, $berkas);
        }

        $catatan = $this->aturan($this->nilai($klaim), 'halaman_kembar')['catatan'] ?? '';
        $this->assertStringContainsString('daftar_hadir_lembar_a_sintetis.png hlm 1 = daftar_hadir_lembar_a_pindai_ulang_sintetis.jpg hlm 1', $catatan);
        $this->assertStringNotContainsString('lembar_b', $catatan, 'lembar isian lain dari formulir yang sama bukan kembar');
    }

    /* ---------------- aturan bintang memakai bacaan sistem ---------------- */

    public function test_stabilo_memakai_bacaan_sistem_bukan_tebakan_ai(): void
    {
        $fi = fn ($th, $ai) => ['tahun_anggaran' => $th, 'kegiatan_inovasi_tercantum' => 'ya', 'item_inovasi_distabilo' => $ai];
        $h = $this->nilai($this->klaim(3, 2, [
            ['fakta_indikator' => $fi('2025', 'ya'), 'sistem' => ['stabilo_jumlah' => 0, 'stabilo_berwarna' => true]],
            ['fakta_indikator' => $fi('2026', 'tidak'), 'sistem' => ['stabilo_jumlah' => 2, 'stabilo_berwarna' => true]],
        ]));

        $this->assertSame(2, $h->bintang_sistem, 'stabilo hanya peringatan, bintang tidak berubah');
        $catatan = $this->aturan($h, 'stabilo')['catatan'];
        $this->assertStringContainsString('3_0.pdf', $catatan);
        $this->assertStringNotContainsString('3_1.pdf', $catatan);
    }

    public function test_dokumen_hitam_putih_stabilo_tidak_dapat_diperiksa(): void
    {
        $h = $this->nilai($this->klaim(5, 1, [
            ['fakta_indikator' => ['tahun_rkpd' => '2026', 'inovasi_tercantum_di_rkpd' => 'ya', 'program_distabilo' => 'ya'],
                'sistem' => ['stabilo_jumlah' => 0, 'stabilo_berwarna' => false]],
        ]));

        $this->assertNotNull($this->aturan($h, 'stabilo_tidak_terlihat'));
        $this->assertNull($this->aturan($h, 'stabilo'));
    }

    public function test_nama_berulang_dihitung_sekali(): void
    {
        $h = $this->nilai($this->klaim(16, 2, [
            ['fakta_indikator' => ['bentuk_bukti_penerima' => 'daftar_penerima', 'ada_tanda_tangan_penerima' => 'ya'],
                'sistem' => ['baris_daftar_nama' => 205, 'baris_ganda' => 10, 'sumber_hitung_baris' => 'tabel_pdf']],
        ], 'Jumlah Penerima Manfaat'));

        $this->assertSame(1, $h->bintang_sistem, $h->alasan);
        $this->assertStringContainsString('195', $h->alasan);
        $this->assertNotNull($this->aturan($h, 'baris_ganda'));
    }

    public function test_baris_tanpa_tanda_tangan_hasil_hitung_scan_tidak_dihitung(): void
    {
        $h = $this->nilai($this->klaim(16, 3, [
            ['fakta_indikator' => ['bentuk_bukti_penerima' => 'daftar_penerima', 'ada_tanda_tangan_penerima' => 'ya'],
                'sistem' => ['baris_daftar_nama' => 600, 'baris_bertanda_tangan' => 450, 'sumber_hitung_baris' => 'garis_tabel_scan']],
        ], 'Jumlah Penerima Manfaat'));

        $this->assertSame(2, $h->bintang_sistem, $h->alasan);
        $this->assertStringContainsString('150 baris', $this->aturan($h, 'baris_tanpa_ttd')['catatan']);
        $this->assertNull($this->aturan($h, 'ttd_sebagian'), 'sudah dikurangi, tidak perlu peringatan ganda');
    }

    public function test_daftar_tanpa_satu_pun_tanda_tangan_menurut_sistem_tidak_dihitung(): void
    {
        $h = $this->nilai($this->klaim(16, 3, [
            ['fakta_indikator' => ['bentuk_bukti_penerima' => 'daftar_penerima', 'ada_tanda_tangan_penerima' => 'ya'],
                'sistem' => ['baris_daftar_nama' => 600, 'baris_bertanda_tangan' => 0, 'sumber_hitung_baris' => 'garis_tabel_scan']],
        ], 'Jumlah Penerima Manfaat'));

        $this->assertNull($h->bintang_sistem);
        $this->assertSame(HasilScreening::PERLU_TINJAU_MANUAL, $h->status_screening);
        $this->assertNotNull($this->aturan($h, 'ttd_penerima'));
    }

    public function test_halaman_pdf_berteks_yang_sama_di_dua_dokumen_diberi_peringatan(): void
    {
        $h = $this->nilai($this->klaim(4, 2, [
            ['sistem' => ['sidik' => [['halaman' => 2, 'teks' => 'abc123abc123abc123ab'], ['halaman' => 3, 'teks' => 'ffff0000ffff0000ffff']]]],
            ['sistem' => ['sidik' => [['halaman' => 1, 'teks' => 'abc123abc123abc123ab']]]],
            ['sistem' => ['sidik' => [['halaman' => 1, 'teks' => '0123456789abcdef0123']]]],
        ]));

        $catatan = $this->aturan($h, 'halaman_kembar')['catatan'];
        $this->assertStringContainsString('4_0.pdf hlm 2 = 4_1.pdf hlm 1', $catatan);
        $this->assertStringNotContainsString('4_2.pdf', $catatan);
    }

    public function test_tanpa_halaman_kembar_tidak_ada_peringatan(): void
    {
        $h = $this->nilai($this->klaim(4, 2, [
            ['sistem' => ['sidik' => [['halaman' => 1, 'teks' => 'abc123abc123abc123ab']]]],
            ['sistem' => ['sidik' => [['halaman' => 1, 'teks' => '0123456789abcdef0123']]]],
        ]));

        $this->assertNull($this->aturan($h, 'halaman_kembar'));
    }

    public function test_prompt_v4_menjelaskan_bagian_stabilo_dari_sistem(): void
    {
        $prompt = file_get_contents(resource_path('prompts/screening/v4.txt'));

        $this->assertStringContainsString('TEKS YANG DISTABILO (dibaca sistem)', $prompt);
        $this->assertStringContainsString('_distabilo', $prompt);
    }
}
