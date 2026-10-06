<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Services\UrlGuardService;
use Illuminate\Support\Facades\Config;

class UrlGuardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::set('impor_laporan.allow_list_host', ['indeks.inovasi.bskdn.kemendagri.go.id']);
    }

    public function test_mengizinkan_url_valid()
    {
        $guard = new UrlGuardService(fn($host) => ['8.8.8.8']);
        $result = $guard->validasi('https://indeks.inovasi.bskdn.kemendagri.go.id/file.pdf');
        $this->assertTrue($result['ok']);
    }

    public function test_menolak_skema_non_https()
    {
        $guard = new UrlGuardService();
        $result = $guard->validasi('http://indeks.inovasi.bskdn.kemendagri.go.id/file.pdf');
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Hanya skema https yang diizinkan', $result['alasan']);
    }

    public function test_menolak_host_yang_tidak_sama_persis()
    {
        $guard = new UrlGuardService();
        
        // Subdomain palsu
        $result = $guard->validasi('https://indeks.inovasi.bskdn.kemendagri.go.id.evil.com/file.pdf');
        $this->assertFalse($result['ok']);

        // Host lain
        $result = $guard->validasi('https://google.com/file.pdf');
        $this->assertFalse($result['ok']);
    }

    public function test_menolak_userinfo_di_url()
    {
        $guard = new UrlGuardService();
        $result = $guard->validasi('https://user:pass@indeks.inovasi.bskdn.kemendagri.go.id/file.pdf');
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('URL dengan userinfo (user@host) ditolak', $result['alasan']);
    }

    public function test_menolak_ip_literal()
    {
        $guard = new UrlGuardService();
        
        // IPv4
        $result = $guard->validasi('https://127.0.0.1/file.pdf');
        $this->assertFalse($result['ok']);

        // IPv6
        $result = $guard->validasi('https://[::1]/file.pdf');
        $this->assertFalse($result['ok']);
    }
}
