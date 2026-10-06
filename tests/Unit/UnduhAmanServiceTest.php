<?php

namespace Tests\Unit;

use App\Services\UnduhAmanService;
use App\Services\UrlGuardService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Illuminate\Support\Facades\Config;

class UnduhAmanServiceTest extends TestCase
{
    protected UnduhAmanService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('impor_laporan.host_diizinkan', ['indeks.inovasi.bskdn.kemendagri.go.id']);
        
        // Mock DNS untuk selalu aman
        $guard = new UrlGuardService(fn($h) => ['8.8.8.8']);
        $this->service = new UnduhAmanService($guard);
    }

    public function test_pengalihan_ke_host_lain_ditolak()
    {
        Http::fake([
            '*' => Http::response('', 302, ['Location' => 'https://evil.com/file.pdf']),
        ]);

        $hasil = $this->service->ambil('https://indeks.inovasi.bskdn.kemendagri.go.id/1');
        $this->assertEquals('ditolak', $hasil['jenis']);
        $this->assertStringContainsString('Host tidak ada di daftar', $hasil['pesan']);
    }

    public function test_pengalihan_ke_host_sama_diizinkan()
    {
        Http::fake([
            'https://indeks.inovasi.bskdn.kemendagri.go.id/1' => Http::response('', 302, ['Location' => 'https://indeks.inovasi.bskdn.kemendagri.go.id/2']),
            'https://indeks.inovasi.bskdn.kemendagri.go.id/2' => Http::response('fake-pdf', 200, ['Content-Type' => 'application/pdf']),
        ]);

        $hasil = $this->service->ambil('https://indeks.inovasi.bskdn.kemendagri.go.id/1');
        $this->assertEquals('ok', $hasil['jenis']);
        $this->assertEquals('fake-pdf', $hasil['isi']);
    }

    public function test_pengalihan_lebih_dari_3_dihentikan()
    {
        Http::fake([
            '*' => Http::response('', 302, ['Location' => 'https://indeks.inovasi.bskdn.kemendagri.go.id/loop']),
        ]);

        $hasil = $this->service->ambil('https://indeks.inovasi.bskdn.kemendagri.go.id/loop');
        $this->assertEquals('ditolak', $hasil['jenis']);
        $this->assertStringContainsString('Terlalu banyak pengalihan', $hasil['pesan']);
    }

    public function test_respons_401_403_jadi_perlu_login()
    {
        Http::fake([
            '*' => Http::response('', 403),
        ]);

        $hasil = $this->service->ambil('https://indeks.inovasi.bskdn.kemendagri.go.id/file');
        $this->assertEquals('perlu_login', $hasil['jenis']);
    }

    public function test_halaman_html_login_jadi_perlu_login()
    {
        Http::fake([
            '*' => Http::response('<html><body>Please log in</body></html>', 200, ['Content-Type' => 'text/html']),
        ]);

        $hasil = $this->service->ambil('https://indeks.inovasi.bskdn.kemendagri.go.id/file');
        $this->assertEquals('perlu_login', $hasil['jenis']);
    }
}
