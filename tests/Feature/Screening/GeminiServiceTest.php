<?php

namespace Tests\Feature\Screening;

use App\Services\GeminiService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Tahap 3B: GeminiService dengan respons TIRUAN (Http::fake), tanpa memanggil Google.
 */
class GeminiServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'screening.aktif' => true,
            'screening.gemini.api_key' => 'kunci-uji-rahasia',
            'screening.gemini.model' => 'gemini-3.1-flash-lite',
            'screening.gemini.rpm' => 15,
            'screening.gemini.rpd' => 500,
        ]);
        RateLimiter::clear(GeminiService::KUNCI_LIMIT_MENIT);
        RateLimiter::clear(GeminiService::KUNCI_LIMIT_HARI);
    }

    public static function jawabanGemini(array $fakta, int $masuk = 1200, int $keluar = 180): array
    {
        return [
            'candidates' => [['content' => ['parts' => [['text' => json_encode($fakta)]]], 'finishReason' => 'STOP']],
            'usageMetadata' => ['promptTokenCount' => $masuk, 'candidatesTokenCount' => $keluar],
        ];
    }

    public static function faktaContoh(): array
    {
        return [
            'jenis_dokumen' => 'sk_kepala_daerah',
            'nomor_dokumen' => '123 TAHUN 2025',
            'tahun_dokumen' => 2025,
            'tanggal_dokumen' => '2025-08-01',
            'penetap_jabatan' => 'Wali Kota Contoh',
            'penetap_tingkat' => 'kepala_daerah',
            'instansi_penerbit' => 'Pemerintah Kota Contoh',
            'nama_inovasi_ditemukan' => true,
            'fakta_indikator' => [
                ['kunci' => 'jenis_regulasi', 'nilai' => 'sk_kepala_daerah'],
                ['kunci' => 'kosong', 'nilai' => ''],
            ],
            'kutipan' => [['fakta' => 'jenis_regulasi', 'teks' => 'KEPUTUSAN WALI KOTA CONTOH', 'halaman' => 1]],
            'keyakinan' => 0.9,
            'catatan' => '',
        ];
    }

    public function test_tanpa_api_key_tidak_memanggil_gemini(): void
    {
        config(['screening.gemini.api_key' => null]);
        Http::fake();

        $hasil = app(GeminiService::class)->ekstrakFakta('prompt');

        $this->assertFalse($hasil['ok']);
        $this->assertSame('tanpa_key', $hasil['kode']);
        Http::assertNothingSent();
    }

    public function test_jawaban_json_dirapikan_dan_permintaan_sesuai_format(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(self::jawabanGemini(self::faktaContoh()))]);

        $hasil = app(GeminiService::class)->ekstrakFakta('isi prompt');

        $this->assertTrue($hasil['ok']);
        $this->assertSame(['jenis_regulasi' => 'sk_kepala_daerah'], $hasil['fakta']['fakta_indikator'], 'nilai kosong dibuang, daftar jadi peta');
        $this->assertSame(1200, $hasil['token_masuk']);
        $this->assertSame(180, $hasil['token_keluar']);

        Http::assertSent(function (Request $r) {
            return str_contains($r->url(), '/models/gemini-3.1-flash-lite:generateContent')
                && ! str_contains($r->url(), 'kunci-uji-rahasia')             // key tidak di URL
                && $r->hasHeader('x-goog-api-key', 'kunci-uji-rahasia')
                && $r['generationConfig']['temperature'] === 0
                && $r['generationConfig']['responseMimeType'] === 'application/json'
                && $r['generationConfig']['responseSchema']['required'][0] === 'jenis_dokumen';
        });
    }

    public function test_tahun_nol_dianggap_tidak_diketahui(): void
    {
        Http::fake(['*' => Http::response(self::jawabanGemini(['tahun_dokumen' => 0] + self::faktaContoh()))]);

        $hasil = app(GeminiService::class)->ekstrakFakta('p');

        $this->assertNull($hasil['fakta']['tahun_dokumen']);
    }

    public function test_prompt_v3_memuat_nama_di_laporan_dan_larangan_memakai_hitungan_sistem(): void
    {
        $prompt = app(GeminiService::class)->susunPrompt([
            'nama_inovasi' => 'Genting (Agen Anti-Bullying)', 'nama_lain' => 'GENTING AGEN ANTI BULLYING',
            'opd' => 'Dinas Pendidikan', 'tahun_ukur' => 2026,
            'nomor_indikator' => 16, 'nama_indikator' => 'Kemanfaatan Inovasi Daerah', 'slot' => null,
        ], 'ISI');

        $this->assertSame('v3', config('screening.gemini.versi_prompt'));
        $this->assertStringContainsString('Nama inovasi (di laporan BSKDN): GENTING AGEN ANTI BULLYING', $prompt);
        $this->assertStringContainsString('JANGAN menjumlahkannya', $prompt);
        $this->assertStringContainsString('- jumlah_orang_tertulis:', $prompt);
        $this->assertStringContainsString('tulis HANYA kata pilihannya', $prompt);
    }

    public function test_http_429_dianggap_sementara(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'Resource exhausted']], 429)]);

        $hasil = app(GeminiService::class)->ekstrakFakta('p');

        $this->assertSame('sementara', $hasil['kode']);
        $this->assertGreaterThan(0, $hasil['tunggu_detik']);
    }

    public function test_api_key_tidak_bocor_di_pesan_galat(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'API key kunci-uji-rahasia not valid']], 400)]);

        $hasil = app(GeminiService::class)->ekstrakFakta('p');

        $this->assertSame('ditolak', $hasil['kode']);
        $this->assertStringNotContainsString('kunci-uji-rahasia', $hasil['galat']);
    }

    public function test_json_rusak_dicoba_ulang_sekali_lalu_gagal(): void
    {
        $rusak = ['candidates' => [['content' => ['parts' => [['text' => 'bukan json']]], 'finishReason' => 'MAX_TOKENS']]];
        Http::fake(['*' => Http::response($rusak)]);

        $hasil = app(GeminiService::class)->ekstrakFakta('p');

        $this->assertSame('json_invalid', $hasil['kode']);
        Http::assertSentCount(2);
    }

    public function test_format_lama_ditolak_beralih_ke_response_format(): void
    {
        Http::fakeSequence()
            ->push(['error' => ['message' => 'Invalid JSON payload received. Unknown name "responseSchema"']], 400)
            ->push(self::jawabanGemini(self::faktaContoh()));

        $hasil = app(GeminiService::class)->ekstrakFakta('p');

        $this->assertTrue($hasil['ok']);
        Http::assertSent(fn (Request $r) => isset($r['generationConfig']['responseFormat']['text']['schema']));
    }

    public function test_batas_per_menit_menahan_permintaan_berikutnya(): void
    {
        config(['screening.gemini.rpm' => 1]);
        Http::fake(['*' => Http::response(self::jawabanGemini(self::faktaContoh()))]);
        $service = app(GeminiService::class);

        $this->assertTrue($service->ekstrakFakta('p')['ok']);
        $kedua = $service->ekstrakFakta('p');

        $this->assertSame('batas_laju', $kedua['kode']);
        Http::assertSentCount(1);
    }

    public function test_prompt_memuat_konteks_dan_fakta_indikator(): void
    {
        $prompt = app(GeminiService::class)->susunPrompt([
            'nama_inovasi' => 'Genting', 'opd' => 'Dinas Pendidikan', 'tahun_ukur' => 2026,
            'nomor_indikator' => 3, 'nama_indikator' => 'Dukungan Anggaran', 'slot' => 'anggaran_t1',
        ], 'ISI DOKUMEN UJI');

        $this->assertStringContainsString('Nama inovasi (di sistem): Genting', $prompt);
        $this->assertStringContainsString('T-1 = 2025', $prompt);
        $this->assertStringContainsString('- tahun_anggaran:', $prompt);
        $this->assertStringContainsString('ISI DOKUMEN UJI', $prompt);
        $this->assertStringNotContainsString('{{', $prompt);
    }
}
