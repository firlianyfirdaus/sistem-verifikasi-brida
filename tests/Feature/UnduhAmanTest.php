<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Services\UnduhAmanService;
use App\Services\UrlGuardService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Config;
use Mockery;

class UnduhAmanTest extends TestCase
{
    protected $guardMock;
    protected $service;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('impor_laporan.allow_list_host', ['indeks.inovasi.bskdn.kemendagri.go.id']);
        
        $this->guardMock = Mockery::mock(UrlGuardService::class);
        $this->guardMock->shouldReceive('validasi')->andReturn(['ok' => true, 'ip' => '1.1.1.1', 'host' => 'indeks.inovasi.bskdn.kemendagri.go.id']);
        
        $this->service = new UnduhAmanService($this->guardMock);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_mengembalikan_perlu_login_jika_mendapat_401()
    {
        Http::fake([
            '*' => Http::response('Unauthorized', 401)
        ]);

        $hasil = $this->service->ambil('https://indeks.inovasi.bskdn.kemendagri.go.id/file.pdf');
        $this->assertEquals('perlu_login', $hasil['jenis']);
        $this->assertStringContainsString('401', $hasil['pesan']);
    }

    public function test_mengembalikan_perlu_login_jika_mendapat_403()
    {
        Http::fake([
            '*' => Http::response('Forbidden', 403)
        ]);

        $hasil = $this->service->ambil('https://indeks.inovasi.bskdn.kemendagri.go.id/file.pdf');
        $this->assertEquals('perlu_login', $hasil['jenis']);
        $this->assertStringContainsString('403', $hasil['pesan']);
    }

    public function test_mengembalikan_perlu_login_jika_respons_adalah_html()
    {
        Http::fake([
            '*' => Http::response('<!DOCTYPE html><html><body>Login</body></html>', 200, ['Content-Type' => 'text/html'])
        ]);

        $hasil = $this->service->ambil('https://indeks.inovasi.bskdn.kemendagri.go.id/file.pdf');
        $this->assertEquals('perlu_login', $hasil['jenis']);
    }

    public function test_mengikuti_pengalihan_manual_maksimal_3_kali()
    {
        Http::fake([
            '*/1' => Http::response('', 301, ['Location' => '/2']),
            '*/2' => Http::response('', 302, ['Location' => '/3']),
            '*/3' => Http::response('', 307, ['Location' => '/4']),
            '*/4' => Http::response('', 308, ['Location' => '/5']), // ke 4, melewati batas 3
        ]);

        $hasil = $this->service->ambil('https://indeks.inovasi.bskdn.kemendagri.go.id/1');
        $this->assertEquals('ditolak', $hasil['jenis']);
        $this->assertStringContainsString('Terlalu banyak pengalihan', $hasil['pesan']);
    }

    public function test_berhasil_mengunduh_pdf()
    {
        Http::fake([
            '*' => Http::response('%PDF-1.4', 200, ['Content-Type' => 'application/pdf', 'Content-Length' => 8])
        ]);

        $hasil = $this->service->ambil('https://indeks.inovasi.bskdn.kemendagri.go.id/file.pdf');
        $this->assertEquals('ok', $hasil['jenis']);
        $this->assertEquals('%PDF-1.4', $hasil['isi']);
        $this->assertEquals('application/pdf', $hasil['content_type']);
    }
}
