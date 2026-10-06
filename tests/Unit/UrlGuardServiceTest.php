<?php

namespace Tests\Unit;

use App\Services\UrlGuardService;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Illuminate\Support\Facades\Config;

class UrlGuardServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::set('impor_laporan.host_diizinkan', ['indeks.inovasi.bskdn.kemendagri.go.id']);
    }

    public static function urlDataProvider()
    {
        return [
            'http ditolak' => ['http://indeks.inovasi.bskdn.kemendagri.go.id/x', false, 'Hanya skema https yang diizinkan'],
            'host valid diterima' => ['https://indeks.inovasi.bskdn.kemendagri.go.id/x', true, ''],
            'subdomain palsu berakhiran evil.com ditolak' => ['https://indeks.inovasi.bskdn.kemendagri.go.id.evil.com/x', false, 'Host tidak ada di daftar yang diizinkan'],
            'userinfo @ ditolak' => ['https://indeks.inovasi.bskdn.kemendagri.go.id@evil.com/x', false, 'URL dengan userinfo (user@host) ditolak'],
            'IP localhost ditolak' => ['https://127.0.0.1/x', false, 'Alamat IP langsung ditolak'],
            'IP privat ditolak' => ['https://10.0.0.5/x', false, 'Alamat IP langsung ditolak'],
            'IP link-local ditolak' => ['https://169.254.169.254/x', false, 'Alamat IP langsung ditolak'],
            'IPv6 loopback ditolak' => ['https://[::1]/x', false, 'Alamat IP langsung ditolak'],
            'IP desimal 2130706433 ditolak' => ['https://2130706433/x', false, 'Alamat IP langsung ditolak'],
            'IP heksa ditolak' => ['https://0x7f000001/x', false, 'Alamat IP langsung ditolak'],
        ];
    }

    #[DataProvider('urlDataProvider')]
    public function test_url_guard($url, $expectedOk, $expectedErrorFragment)
    {
        // Mock resolver to always return a safe IP if the host matches the allow list.
        $service = new UrlGuardService(fn($host) => ['8.8.8.8']);
        $result = $service->validasi($url);
        
        $this->assertEquals($expectedOk, $result['ok']);
        if (!$expectedOk) {
            $this->assertStringContainsString($expectedErrorFragment, $result['alasan']);
        }
    }

    public function test_host_privat_via_dns_ditolak()
    {
        $service = new UrlGuardService(fn($host) => ['192.168.1.1']);
        
        $result = $service->validasi('https://indeks.inovasi.bskdn.kemendagri.go.id/x');
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Host meresolusi ke alamat non-publik', $result['alasan']);
    }
}
