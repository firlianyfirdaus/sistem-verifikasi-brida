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

    public static function dnsDataProvider()
    {
        return [
            'NAT64 dengan IPv4 publik diterima' => [['64:ff9b::67f5:e1e3'], true],
            'NAT64 dengan loopback ditolak' => [['64:ff9b::7f00:1'], false],
            'NAT64 dengan IPv4 privat ditolak' => [['64:ff9b::a00:1'], false],
            'IPv4-mapped loopback ditolak' => [['::ffff:127.0.0.1'], false],
            'IPv4-mapped publik diterima' => [['::ffff:8.8.8.8'], true],
            '6to4 dengan loopback ditolak' => [['2002:7f00:1::'], false],
            'host A publik tapi AAAA privat ditolak' => [['8.8.8.8', 'fc00::1'], false],
            'A publik + AAAA NAT64 publik diterima' => [['103.245.225.227', '64:ff9b::67f5:e1e3'], true],
        ];
    }

    #[DataProvider('dnsDataProvider')]
    public function test_dns_resolution(array $ips, bool $expectedOk)
    {
        $service = new UrlGuardService(fn($host) => $ips);
        
        $result = $service->validasi('https://indeks.inovasi.bskdn.kemendagri.go.id/x');
        $this->assertEquals($expectedOk, $result['ok']);
        if (!$expectedOk) {
            $this->assertStringContainsString('Host meresolusi ke alamat non-publik', $result['alasan']);
        }
    }
}
