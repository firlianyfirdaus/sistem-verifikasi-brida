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
 * Tahap 2: ekstraksi lokal sebelum data keluar ke Gemini.
 * Memakai PDF SINTETIS (tests/fixtures/eviden), tanpa data pribadi asli.
 */
class EkstraksiDokumenTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Process::run(['python', base_path('tests/fixtures/eviden/generate_eviden_sintetis.py')]);
        Storage::fake('local');
    }

    protected function simpan(string $fixture): string
    {
        $path = 'eviden_inovasi/'.$fixture;
        Storage::disk('local')->put($path, file_get_contents(base_path('tests/fixtures/eviden/'.$fixture)));

        return $path;
    }

    protected ?KlaimIndikator $klaim = null;

    protected function dokumen(string $path, string $mime = 'application/pdf')
    {
        if ($this->klaim === null) {
            $inovasi = $this->buatInovasiScreening();
            [$indikator, $param] = $this->buatIndikatorScreening(2, 'Ketersediaan SDM', 2);
            $this->klaim = $this->buatKlaimScreening($inovasi, $indikator, $param[3]);
        }

        return $this->buatDokumenScreening($this->klaim, $path, $mime);
    }

    public function test_sk_tim_dihitung_45_baris_lintas_halaman_dan_data_pribadi_disamarkan(): void
    {
        $dok = $this->dokumen($this->simpan('sk_tim_sintetis.pdf'));

        $hasil = app(EkstraksiDokumenService::class)->ekstrak($dok, ['Inovasi Sintetis Anti-Bullying']);

        $this->assertSame(HasilEkstraksi::JALUR_TEKS, $hasil['jalur']);
        $data = $hasil['data'];
        $this->assertFalse($data['terpindai']);
        $this->assertSame(45, EkstraksiDokumenService::barisDaftarNama($data['tabel']));
        $this->assertSame(2, $data['tabel'][0]['halaman_awal']);
        $this->assertSame(3, $data['tabel'][0]['halaman_akhir']);

        $teks = app(EkstraksiDokumenService::class)->teksUntukAi($data);

        // Data pribadi tidak keluar
        $this->assertStringNotContainsString('0812-3456-7890', $teks);
        $this->assertStringNotContainsString('budi.contoh@gmail.com', $teks);
        $this->assertStringNotContainsString('19800101 200501 1 001', $teks);
        $this->assertStringNotContainsString('Anggota Sintetis 7', $teks, 'isi tabel daftar nama tidak boleh dikirim');
        $this->assertStringContainsString('[TELP]', $teks);
        $this->assertStringContainsString('[EMAIL]', $teks);
        $this->assertStringContainsString('[NIP]', $teks);
        // Kanal layanan resmi tetap ada
        $this->assertStringContainsString('disdik@contohkota.go.id', $teks);
        $this->assertStringContainsString('(0411) 123456', $teks);
        // Fakta dokumen tetap ada
        $this->assertStringContainsString('KEPUTUSAN KEPALA DINAS PENDIDIKAN', $teks);
        $this->assertStringContainsString('45 baris terisi', $teks);
        $this->assertStringContainsString('=== HALAMAN 1 ===', $teks);
    }

    public function test_lanjutan_daftar_nama_tanpa_judul_ikut_disembunyikan(): void
    {
        // Pola SK tim nyata: tabel nama hal. 2, tabel kecil lain sesudahnya, lalu lanjutan
        // tanpa judul di hal. 3 dengan jumlah kolom berbeda (nomor 15 melanjutkan 14).
        $dok = $this->dokumen($this->simpan('sk_tim_lanjutan_sintetis.pdf'));

        $hasil = app(EkstraksiDokumenService::class)->ekstrak($dok, ['Lanjutan Sintetis']);
        $data = $hasil['data'];
        $teks = app(EkstraksiDokumenService::class)->teksUntukAi($data);

        $this->assertSame(33, EkstraksiDokumenService::barisDaftarNama($data['tabel']));
        $this->assertStringNotContainsString('Pelaksana Lanjutan 3', $teks);
        $this->assertStringNotContainsString('Pelaksana Lanjutan 20', $teks, 'lanjutan daftar nama di hal. 3 tidak boleh dikirim');
        $this->assertStringContainsString('Pembina Kepala Bidang', $teks, 'tabel lain yang bukan daftar nama tetap dikirim');
        $this->assertStringContainsString('33 baris terisi', $teks);
    }

    public function test_dokumen_panjang_hanya_mengirim_halaman_relevan(): void
    {
        $dok = $this->dokumen($this->simpan('rkpd_panjang_sintetis.pdf'));

        $hasil = app(EkstraksiDokumenService::class)->ekstrak($dok, ['Inovasi Sintetis Anti-Bullying', 'Dinas Pendidikan']);

        $this->assertSame([1, 14], $hasil['data']['halaman_terpilih']);
        $teks = app(EkstraksiDokumenService::class)->teksUntukAi($hasil['data']);
        $this->assertStringContainsString('=== HALAMAN 14 ===', $teks);
        $this->assertStringNotContainsString('=== HALAMAN 2 ===', $teks);
    }

    public function test_pdf_hasil_pindai_tidak_lagi_dikirim_utuh_secara_otomatis(): void
    {
        // Sejak K-12/K-14: scan diolah lokal; scan tak terbaca -> Perlu Ditinjau Manual.
        $dok = $this->dokumen($this->simpan('pindaian_sintetis.pdf'));

        $hasil = app(EkstraksiDokumenService::class)->ekstrak($dok);

        $this->assertNotSame(HasilEkstraksi::JALUR_BERKAS, $hasil['jalur']);
    }

    public function test_video_atau_tautan_tidak_diproses(): void
    {
        $service = app(EkstraksiDokumenService::class);

        $this->assertSame(HasilEkstraksi::JALUR_TIDAK, $service->ekstrak($this->dokumen('eviden_inovasi/video.mp4', 'video/mp4'))['jalur']);
        $this->assertSame(HasilEkstraksi::JALUR_TIDAK, $service->ekstrak($this->dokumen('https://youtu.be/abc', 'link'))['jalur']);
    }

    public function test_baris_daftar_nama_menjumlahkan_semua_tabel_daftar_nama(): void
    {
        $tabel = [
            ['baris_terisi' => 15, 'daftar_nama' => true],
            ['baris_terisi' => 4, 'daftar_nama' => false],
            ['baris_terisi' => 23, 'daftar_nama' => true],
            ['baris_terisi' => 22, 'daftar_nama' => true],
        ];

        $this->assertSame(60, EkstraksiDokumenService::barisDaftarNama($tabel));
        $this->assertNull(EkstraksiDokumenService::barisDaftarNama([['baris_terisi' => 4, 'daftar_nama' => false]]));
        $this->assertNull(EkstraksiDokumenService::barisDaftarNama(null));
    }

    public function test_berkas_hilang_tidak_melempar_galat(): void
    {
        $hasil = app(EkstraksiDokumenService::class)->ekstrak($this->dokumen('eviden_inovasi/tidak_ada.pdf'));

        $this->assertSame(HasilEkstraksi::JALUR_TIDAK, $hasil['jalur']);
        $this->assertStringContainsString('tidak ditemukan', $hasil['galat']);
    }
}
