<?php

namespace Tests\Feature\Screening;

use App\Models\HasilEkstraksi;
use App\Models\KlaimIndikator;
use App\Services\EkstraksiDokumenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

/**
 * Tahap 3A: pemilahan gambar & scan menurut kelompok slot (K-12) dan pengolahan lokal.
 * Memakai gambar SINTETIS (tests/fixtures/eviden), tanpa data pribadi asli.
 * Tes yang butuh Tesseract dilewati bila Tesseract belum terpasang.
 */
class PindaianPrivasiTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    protected ?KlaimIndikator $klaim = null;

    protected static ?string $alasanTanpaOcr = null;

    protected static bool $sudahGenerate = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (! self::$sudahGenerate) {
            Process::run(['python', base_path('tests/fixtures/eviden/generate_eviden_sintetis.py')]);
            self::$sudahGenerate = true;
        }
        Storage::fake('local');
    }

    protected function butuhOcr(): void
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

    protected function dokumen(string $fixture, string $mime, ?string $slot)
    {
        $path = 'eviden_inovasi/'.$slot.'_'.$fixture;
        Storage::disk('local')->put($path, file_get_contents(base_path('tests/fixtures/eviden/'.$fixture)));

        if ($this->klaim === null) {
            $inovasi = $this->buatInovasiScreening();
            [$indikator, $param] = $this->buatIndikatorScreening(4, 'Bimtek Inovasi', 1);
            $this->klaim = $this->buatKlaimScreening($inovasi, $indikator, $param[3]);
        }

        return $this->buatDokumenScreening($this->klaim, $path, $mime, ['slot' => $slot]);
    }

    public function test_kelompok_slot_sesuai_k12(): void
    {
        $this->assertSame('A', EkstraksiDokumenService::kelompokSlot('bimtek_2_hadir'));
        $this->assertSame('A', EkstraksiDokumenService::kelompokSlot('kemanfaatan_penerima'));
        $this->assertSame('B', EkstraksiDokumenService::kelompokSlot('sos_spanduk'));
        $this->assertSame('C', EkstraksiDokumenService::kelompokSlot('sos_medsos'));
        $this->assertSame('D', EkstraksiDokumenService::kelompokSlot('regulasi'));
        $this->assertSame('D', EkstraksiDokumenService::kelompokSlot('bimtek_2_sk'));
        $this->assertSame('D', EkstraksiDokumenService::kelompokSlot(null));
        // Slot kosong (dokumen impor): kelompok dari nomor indikator
        $this->assertSame('C', EkstraksiDokumenService::kelompokSlot(null, 13));
        $this->assertSame('C', EkstraksiDokumenService::kelompokSlot('', 9));
        $this->assertSame('A', EkstraksiDokumenService::kelompokSlot(null, 16));
        $this->assertSame('D', EkstraksiDokumenService::kelompokSlot(null, 4));
        // Slot yang terisi tetap menang atas nomor indikator
        $this->assertSame('D', EkstraksiDokumenService::kelompokSlot('regulasi', 13));
    }

    public function test_daftar_hadir_scan_dihitung_lokal_dan_isi_tabel_tidak_dikirim(): void
    {
        $this->butuhOcr();
        $service = app(EkstraksiDokumenService::class);

        $hasil = $service->ekstrak($this->dokumen('daftar_hadir_scan_sintetis.png', 'image/png', 'bimtek_1_hadir'));

        $this->assertSame(HasilEkstraksi::JALUR_OCR, $hasil['jalur']);
        $this->assertSame('A', $hasil['kelompok']);
        $this->assertSame(27, EkstraksiDokumenService::barisDaftarNama($hasil['data']['tabel']));

        $teks = $service->teksUntukAi($hasil['data']);
        $this->assertStringContainsString('DAFTAR HADIR', $teks);
        $this->assertStringContainsString('27 baris terisi', $teks);
        $this->assertStringNotContainsString('Peserta Sintetis', $teks, 'nama peserta tidak boleh terbaca/terkirim');
        $this->assertStringNotContainsString('7371', $teks, 'NIK tidak boleh terbaca/terkirim');
    }

    public function test_daftar_penerima_pdf_scan_dua_halaman_dijumlahkan(): void
    {
        $this->butuhOcr();

        $hasil = app(EkstraksiDokumenService::class)
            ->ekstrak($this->dokumen('daftar_hadir_scan_sintetis.pdf', 'application/pdf', 'kemanfaatan_penerima'));

        $this->assertSame(HasilEkstraksi::JALUR_OCR, $hasil['jalur']);
        $this->assertSame(32, EkstraksiDokumenService::barisDaftarNama($hasil['data']['tabel']));
    }

    public function test_pemilihan_garis_sesuai_jumlah_garis_tabel_pada_scan_nyata(): void
    {
        // Angka calon garis dari diagnosa scan nyata (tanpa teks/gambar): teks cetak yang menyatu,
        // tanda tangan melintas, garis tipis putus-putus, dan halaman miring.
        $kode = <<<'PY'
import json, sys
sys.path.insert(0, sys.argv[1])
import olah_gambar as og
data = json.load(open(sys.argv[2]))
hasil = {}
for nama, k in data["kasus"].items():
    calon = [(y + h // 2, h, c) for y, h, c in k["calon"] if k["atas"] - 15 <= y <= k["bawah"] + 15]
    hasil[nama] = [len(og._pilih_garis(calon)), k["garis"]]
print(json.dumps(hasil))
PY;
        $proses = Process::run(['python', '-c', $kode, dirname(config('screening.skrip_olah_gambar')),
            base_path('tests/fixtures/eviden/calon_garis_scan_nyata.json')]);
        $this->assertTrue($proses->successful(), $proses->errorOutput());

        foreach (json_decode($proses->output(), true) as $nama => [$terdeteksi, $sebenarnya]) {
            $this->assertSame($sebenarnya, $terdeteksi, "jumlah garis {$nama}");
        }
    }

    public function test_scan_campuran_rekap_garis_tipis_miring_dan_baris_kosong_sesuai_kunci(): void
    {
        // Pola dari uji nyata: rekap ber-baris JUMLAH (636), foto, garis tipis putus-putus,
        // resolusi rendah, halaman miring, baris bernomor tapi kosong. Kunci daftar = 133 orang.
        $this->butuhOcr();

        $hasil = app(EkstraksiDokumenService::class)
            ->ekstrak($this->dokumen('kemanfaatan_scan_sintetis.pdf', 'application/pdf', 'kemanfaatan_penerima'));
        $tabel = $hasil['data']['tabel'];

        $this->assertSame(HasilEkstraksi::JALUR_OCR, $hasil['jalur']);
        $this->assertSame(133, EkstraksiDokumenService::barisDaftarNama($tabel));
        $this->assertSame(636, EkstraksiDokumenService::totalTertulisRekap($tabel));
        $teks = app(EkstraksiDokumenService::class)->teksUntukAi($hasil['data']);
        $this->assertStringContainsString('total tertulis di baris JUMLAH: 636', $teks);
        $this->assertStringNotContainsString('JUMLAH ANGGOTA', $teks, 'isi tabel rekap tidak boleh dikirim');
    }

    public function test_gambar_publik_berisi_tabel_penuh_diperlakukan_sebagai_daftar_nama(): void
    {
        $this->butuhOcr();

        $hasil = app(EkstraksiDokumenService::class)
            ->ekstrak($this->dokumen('daftar_hadir_scan_sintetis.png', 'image/png', 'sos_medsos'));

        $this->assertSame('A', $hasil['kelompok']);
        $this->assertSame(HasilEkstraksi::JALUR_OCR, $hasil['jalur']);
    }

    public function test_sk_hasil_scan_dibaca_ocr_lokal_dan_disamarkan(): void
    {
        $this->butuhOcr();
        $service = app(EkstraksiDokumenService::class);

        $hasil = $service->ekstrak($this->dokumen('sk_scan_sintetis.png', 'image/png', 'regulasi'));

        $this->assertSame(HasilEkstraksi::JALUR_OCR, $hasil['jalur']);
        $this->assertSame('D', $hasil['kelompok']);
        $teks = $service->teksUntukAi($hasil['data']);
        $this->assertStringContainsString('KEPUTUSAN WALI KOTA', $teks);
        $this->assertStringContainsString('[NIP]', $teks);
        $this->assertStringContainsString('[TELP]', $teks);
        $this->assertStringNotContainsString('19750505', $teks);
    }

    public function test_scan_panjang_halaman_dikirim_dipilih_menurut_kata_kunci(): void
    {
        $this->butuhOcr();
        $service = app(EkstraksiDokumenService::class);

        // 17 halaman; kegiatan inovasi hanya di halaman 17 (dulu yang dikirim hanya halaman 1-15).
        $hasil = $service->ekstrak($this->dokumen('arkas_scan_panjang_sintetis.pdf', 'application/pdf', 'anggaran_t0'), ['Genting']);

        $this->assertSame(HasilEkstraksi::JALUR_OCR, $hasil['jalur']);
        $this->assertContains(17, $hasil['data']['halaman_terpilih']);
        $this->assertLessThan(17, count($hasil['data']['halaman_terpilih']));
        $this->assertStringContainsString('Genting', $service->teksUntukAi($hasil['data']));
    }

    public function test_praolah_ocr_membuat_stabilo_terang_dan_memperbesar_gambar(): void
    {
        $this->butuhOcr();
        $env = array_filter(['PYTHON_USER_SITE' => config('screening.python_user_site')]);
        $kode = 'import sys, numpy as np; sys.path.insert(0, sys.argv[1]); import olah_gambar as o; '
            .'img = np.full((20, 40, 3), 255, np.uint8); img[:, :20] = (60, 230, 230); img[5:10, 25:30] = (20, 20, 20); '
            .'h = o.siapkan_ocr(img); print(h.shape[0], h.shape[1], int(h[10, 10]), int(h[11, 41]))';
        $hasil = Process::env($env)->run(['python', '-c', $kode, dirname(config('screening.skrip_olah_gambar'))]);

        [$tinggi, $lebar, $stabilo, $huruf] = array_map('intval', explode(' ', trim($hasil->output())));
        $this->assertSame([30, 60], [$tinggi, $lebar], 'diperbesar 1,5x');
        $this->assertGreaterThan(200, $stabilo, 'stabilo kuning menjadi latar terang');
        $this->assertLessThan(80, $huruf, 'huruf hitam tetap gelap');
    }

    public function test_pdf_scan_tak_terbaca_jadi_manual_kecuali_diizinkan_kirim_utuh(): void
    {
        $this->butuhOcr();
        $service = app(EkstraksiDokumenService::class);
        $dok = $this->dokumen('pindaian_sintetis.pdf', 'application/pdf', 'regulasi');

        $this->assertSame(HasilEkstraksi::JALUR_TIDAK, $service->ekstrak($dok)['jalur']);

        config(['screening.kirim_utuh_bila_ocr_gagal' => true]);
        $this->assertSame(HasilEkstraksi::JALUR_BERKAS, $service->ekstrak($dok)['jalur']);
    }

    public function test_foto_kegiatan_diblur_dulu_dan_konten_publik_dikirim_utuh(): void
    {
        $service = app(EkstraksiDokumenService::class);

        $foto = $service->ekstrak($this->dokumen('foto_kegiatan_sintetis.jpg', 'image/jpeg', 'sos_spanduk'));
        $this->assertSame('B', $foto['kelompok']);
        $this->assertSame(HasilEkstraksi::JALUR_BERKAS, $foto['jalur']);
        $this->assertStringContainsString('screening_tmp', $foto['path_berkas'], 'yang dikirim adalah salinan yang sudah di-blur');
        $this->assertFileExists($foto['path_berkas']);
        @unlink($foto['path_berkas']);

        $berita = $service->ekstrak($this->dokumen('foto_kegiatan_sintetis.jpg', 'image/jpeg', 'sos_berita'));
        $this->assertSame('C', $berita['kelompok']);
        $this->assertSame(HasilEkstraksi::JALUR_BERKAS, $berita['jalur']);
        $this->assertStringNotContainsString('screening_tmp', $berita['path_berkas']);
    }
}
