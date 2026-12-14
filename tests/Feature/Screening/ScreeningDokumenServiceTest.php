<?php

namespace Tests\Feature\Screening;

use App\Exceptions\GeminiSementaraException;
use App\Models\HasilEkstraksi;
use App\Models\KlaimIndikator;
use App\Models\LogAudit;
use App\Services\GeminiService;
use App\Services\ScreeningDokumenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

/**
 * Tahap 3B: alur satu dokumen (ekstraksi lokal -> Gemini tiruan -> hasil_ekstraksis),
 * terutama memastikan data pribadi tidak ikut terkirim.
 */
class ScreeningDokumenServiceTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    protected static bool $sudahGenerate = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (! self::$sudahGenerate) {
            Process::run(['python', base_path('tests/fixtures/eviden/generate_eviden_sintetis.py')]);
            self::$sudahGenerate = true;
        }
        Storage::fake('local');
        foreach (glob(storage_path('app/private/screening_tmp/*')) ?: [] as $sisa) {
            @unlink($sisa);
        }
        config(['screening.aktif' => true, 'screening.gemini.api_key' => 'kunci-uji', 'screening.gemini.izinkan_berkas_utuh' => true]);
        RateLimiter::clear(GeminiService::KUNCI_LIMIT_MENIT);
        RateLimiter::clear(GeminiService::KUNCI_LIMIT_HARI);
    }

    protected function klaim(int $nomor = 2, string $nama = 'Ketersediaan SDM'): KlaimIndikator
    {
        $inovasi = $this->buatInovasiScreening('Inovasi Sintetis Anti-Bullying');
        [$indikator, $param] = $this->buatIndikatorScreening($nomor, $nama, 2);

        return $this->buatKlaimScreening($inovasi, $indikator, $param[3]);
    }

    protected function dok(KlaimIndikator $klaim, string $fixture, string $mime, ?string $slot, array $lain = [])
    {
        $path = 'eviden_inovasi/'.uniqid().'_'.$fixture;
        Storage::disk('local')->put($path, file_get_contents(base_path('tests/fixtures/eviden/'.$fixture)));

        return $this->buatDokumenScreening($klaim, $path, $mime, ['slot' => $slot] + $lain);
    }

    protected function fakeGemini(?array $fakta = null): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(GeminiServiceTest::jawabanGemini($fakta ?? [
            'jenis_dokumen' => 'sk_kepala_perangkat_daerah',
            'tahun_dokumen' => 2025,
            'penetap_tingkat' => 'kepala_perangkat_daerah',
            'nama_inovasi_ditemukan' => true,
            'fakta_indikator' => [['kunci' => 'jenis_penetapan', 'nilai' => 'sk']],
            'kutipan' => [
                ['fakta' => 'jenis_penetapan', 'teks' => 'KEPUTUSAN KEPALA DINAS PENDIDIKAN KOTA CONTOH', 'halaman' => 1],
                ['fakta' => 'karangan', 'teks' => 'kalimat yang tidak ada di dokumen', 'halaman' => 1],
            ],
            'keyakinan' => 0.85,
        ]))]);
    }

    protected function isiTerkirim(): string
    {
        $isi = '';
        foreach (Http::recorded() as [$request]) {
            $isi .= json_encode($request->data(), JSON_UNESCAPED_UNICODE);
        }

        return $isi;
    }

    public function test_pdf_teks_disimpan_dengan_hitungan_sistem_dan_data_pribadi_tidak_terkirim(): void
    {
        $this->fakeGemini();
        $dok = $this->dok($this->klaim(), 'sk_tim_sintetis.pdf', 'application/pdf', 'sk_sdm');

        $h = app(ScreeningDokumenService::class)->proses($dok);

        $this->assertSame(HasilEkstraksi::STATUS_SELESAI, $h->status);
        $this->assertSame(HasilEkstraksi::JALUR_TEKS, $h->jalur);
        $this->assertSame(45, $h->fakta['sistem']['baris_daftar_nama']);
        $this->assertSame('sk', $h->fakta['fakta_indikator']['jenis_penetapan']);
        $this->assertTrue($h->fakta['kutipan'][0]['terverifikasi']);
        $this->assertFalse($h->fakta['kutipan'][1]['terverifikasi'], 'kutipan karangan harus ketahuan');
        $this->assertFalse($h->dikirim_tanpa_samaran);
        $this->assertSame('Selesai', $dok->fresh()->status_proses);

        $terkirim = $this->isiTerkirim();
        $this->assertStringNotContainsString('Anggota Sintetis', $terkirim);
        $this->assertStringNotContainsString('0812-3456-7890', $terkirim);
        $this->assertStringNotContainsString('budi.contoh@gmail.com', $terkirim);
        $this->assertStringNotContainsString('inline_data', $terkirim);
        $this->assertStringContainsString('45 baris terisi', $terkirim);
    }

    public function test_konten_publik_dikirim_utuh_dan_dicatat_di_log_audit(): void
    {
        $this->fakeGemini();
        $dok = $this->dok($this->klaim(9, 'Sosialisasi Inovasi Daerah'), 'foto_kegiatan_sintetis.jpg', 'image/jpeg', 'sos_berita');

        $h = app(ScreeningDokumenService::class)->proses($dok);

        $this->assertSame(HasilEkstraksi::JALUR_BERKAS, $h->jalur);
        $this->assertTrue($h->dikirim_tanpa_samaran);
        $this->assertNull($h->fakta['kutipan'][0]['terverifikasi'], 'kutipan dari gambar tidak bisa dicocokkan');
        Http::assertSent(fn (Request $r) => data_get($r->data(), 'contents.0.parts.1.inline_data.mime_type') === 'image/jpeg');
        $this->assertTrue(LogAudit::where('aksi', 'kirim_ai_tanpa_samaran')->where('id_entitas', $dok->id)->exists());
    }

    public function test_foto_kegiatan_dikirim_setelah_blur_dan_salinan_sementara_dihapus(): void
    {
        $this->fakeGemini();
        $dok = $this->dok($this->klaim(9, 'Sosialisasi Inovasi Daerah'), 'foto_kegiatan_sintetis.jpg', 'image/jpeg', 'sos_spanduk');

        $h = app(ScreeningDokumenService::class)->proses($dok);

        $this->assertSame(HasilEkstraksi::STATUS_SELESAI, $h->status);
        $this->assertFalse($h->dikirim_tanpa_samaran);
        $this->assertSame('B', $h->fakta['sistem']['kelompok_slot']);
        $this->assertSame([], glob(storage_path('app/private/screening_tmp/*_blur.*')) ?: [], 'salinan blur harus dihapus');
        $this->assertFalse(LogAudit::where('aksi', 'kirim_ai_tanpa_samaran')->exists());
    }

    public function test_nama_inovasi_dari_laporan_bskdn_ikut_dikirim(): void
    {
        $this->fakeGemini();
        $klaim = $this->klaim();
        \App\Models\ImporLaporan::create([
            'id_inovasi' => $klaim->id_inovasi,
            'id_pengguna' => $klaim->inovasi->id_pengguna,
            'nama_berkas' => 'laporan.pdf',
            'path_privat' => 'impor/laporan.pdf',
            'hash_sha256' => str_repeat('b', 64),
            'status' => 'selesai',
            'nama_inovasi_laporan' => 'GENTING (AGEN ANTI BULLYING)',
        ]);
        $dok = $this->dok($klaim, 'sk_tim_sintetis.pdf', 'application/pdf', 'sk_sdm');

        app(ScreeningDokumenService::class)->proses($dok);

        $this->assertStringContainsString('di laporan BSKDN): GENTING (AGEN ANTI BULLYING)', $this->isiTerkirim());
    }

    public function test_gambar_tanpa_slot_indikator_13_dikirim_sebagai_konten_publik(): void
    {
        $this->fakeGemini();
        $dok = $this->dok($this->klaim(13, 'Integrasi Layanan'), 'foto_kegiatan_sintetis.jpg', 'image/jpeg', null);

        $h = app(ScreeningDokumenService::class)->proses($dok);

        $this->assertSame(HasilEkstraksi::JALUR_BERKAS, $h->jalur);
        $this->assertSame('C', $h->fakta['sistem']['kelompok_slot']);
    }

    public function test_kuota_habis_melempar_pengecualian_sementara_tanpa_menyimpan_hasil(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'quota']], 429)]);
        $dok = $this->dok($this->klaim(), 'sk_tim_sintetis.pdf', 'application/pdf', 'sk_sdm');

        try {
            app(ScreeningDokumenService::class)->proses($dok);
            $this->fail('Seharusnya melempar GeminiSementaraException');
        } catch (GeminiSementaraException $e) {
            $this->assertGreaterThan(0, $e->tungguDetik);
        }
        $this->assertSame(0, HasilEkstraksi::count());
    }

    public function test_video_indikator_20_dan_dokumen_terlarang_tidak_dikirim(): void
    {
        Http::fake();
        $service = app(ScreeningDokumenService::class);

        $video = $this->dok($this->klaim(20, 'Kualitas Inovasi Daerah'), 'sk_tim_sintetis.pdf', 'application/pdf', 'video');
        $this->assertSame(HasilEkstraksi::STATUS_DILEWATI, $service->proses($video)->status);

        $terlarang = $this->dok($this->klaim(), 'sk_tim_sintetis.pdf', 'application/pdf', 'sk_sdm', ['boleh_keluar_lingkungan' => false]);
        $this->assertSame(HasilEkstraksi::STATUS_DILEWATI, $service->proses($terlarang)->status);
        $this->assertSame('Perlu Ditinjau Manual', $terlarang->fresh()->status_proses);

        Http::assertNothingSent();
    }

    public function test_tanpa_api_key_dokumen_ditinjau_manual_bukan_gagal(): void
    {
        config(['screening.gemini.api_key' => null]);
        Http::fake();
        $dok = $this->dok($this->klaim(), 'sk_tim_sintetis.pdf', 'application/pdf', 'sk_sdm');

        $h = app(ScreeningDokumenService::class)->proses($dok);

        $this->assertSame(HasilEkstraksi::STATUS_DILEWATI, $h->status);
        $this->assertSame('Perlu Ditinjau Manual', $dok->fresh()->status_proses);
        $this->assertSame(45, collect($h->tabel)->max('baris_terisi'), 'ekstraksi lokal tetap tersimpan');
        Http::assertNothingSent();
    }
}
