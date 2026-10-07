<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Log;

/**
 * Penjaga URL untuk unduhan bukti (cegah SSRF).
 *
 * Aturan (semua WAJIB lolos):
 *  - skema https saja, tanpa userinfo (user:pass@ / host@evil.com), port 443 saja;
 *  - host cocok SAMA PERSIS dengan allow-list (bukan "mengandung"/"diakhiri");
 *  - bukan IP literal (desimal/oktal/heksa/IPv6);
 *  - SEMUA IP hasil resolusi DNS harus publik (bukan privat/loopback/link-local/dll).
 *
 * validasi() mengembalikan IP hasil resolusi supaya pemanggil dapat mengunci koneksi
 * ke IP tersebut (CURLOPT_RESOLVE) dan mencegah DNS rebinding.
 */
class UrlGuardService
{
    /** Rentang IPv4/IPv6 yang TIDAK boleh dituju. */
    protected const RENTANG_TERLARANG = [
        // IPv4
        '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16',
        '172.16.0.0/12', '192.0.0.0/24', '192.168.0.0/16', '198.18.0.0/15',
        '224.0.0.0/4', '240.0.0.0/4',
        // IPv6
        '::/128', '::1/128', '100::/64', '2001::/32', '2001:db8::/32', '2002::/16',
        'fc00::/7', 'fe80::/10', 'ff00::/8',
    ];

    /** @var Closure|null Resolver DNS kustom (untuk tes): fn(string $host): array */
    protected ?Closure $resolver;

    public function __construct(?Closure $resolver = null)
    {
        $this->resolver = $resolver;
    }

    /**
     * @return array{ok: bool, alasan: ?string, host: ?string, ip: ?string, ips: array}
     */
    public function validasi(string $url): array
    {
        $url = trim($url);

        // Spasi, karakter kontrol, dan backslash dipakai untuk trik parser.
        if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return $this->tolak('URL kosong atau mengandung karakter tidak valid');
        }

        $bagian = parse_url($url);
        if ($bagian === false || ! isset($bagian['scheme'], $bagian['host'])) {
            return $this->tolak('URL tidak dapat diurai');
        }

        if (strtolower($bagian['scheme']) !== 'https') {
            return $this->tolak('Hanya skema https yang diizinkan');
        }

        if (isset($bagian['user']) || isset($bagian['pass'])) {
            return $this->tolak('URL dengan userinfo (user@host) ditolak');
        }

        if (isset($bagian['port']) && (int) $bagian['port'] !== 443) {
            return $this->tolak('Port selain 443 ditolak');
        }

        $host = strtolower(rtrim($bagian['host'], '.'));

        if ($this->hostIpLiteral($host)) {
            return $this->tolak('Alamat IP langsung ditolak');
        }

        $diizinkan = array_map('strtolower', (array) config('impor_laporan.host_diizinkan', []));
        if (! in_array($host, $diizinkan, true)) {
            Log::warning("UrlGuard: host tidak ada di allow-list: {$host}");
            return $this->tolak('Host tidak ada di daftar yang diizinkan');
        }

        $ips = $this->resolusi($host);
        if (empty($ips)) {
            return $this->tolak('Host tidak dapat diresolusi');
        }

        foreach ($ips as $ip) {
            if (! $this->ipPublik($ip)) {
                Log::warning("UrlGuard: {$host} meresolusi ke IP non-publik {$ip}");
                return $this->tolak('Host meresolusi ke alamat non-publik');
            }
        }

        // Prioritaskan IPv4 jika ada, lalu IPv6 (mencegah masalah kompatibilitas CURL bila jaringan tidak penuh dual-stack)
        usort($ips, function($a, $b) {
            $aIsV4 = filter_var($a, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
            $bIsV4 = filter_var($b, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
            return $bIsV4 <=> $aIsV4;
        });

        return ['ok' => true, 'alasan' => null, 'host' => $host, 'ip' => $ips[0], 'ips' => $ips];
    }

    public function isSafeUrl(string $url): bool
    {
        return $this->validasi($url)['ok'];
    }

    /** True bila IP adalah alamat publik yang boleh dituju. */
    public function ipPublik(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        $biner = inet_pton($ip);
        if ($biner === false) {
            return false;
        }

        // IPv4-mapped IPv6 (::ffff:a.b.c.d) -> periksa bagian IPv4-nya.
        if (strlen($biner) === 16 && substr($biner, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
            return $this->ipPublik(inet_ntop(substr($biner, 12)));
        }

        // NAT64 (64:ff9b::/96) -> ekstrak IPv4 di 4 byte terakhir
        if (strlen($biner) === 16 && substr($biner, 0, 12) === "\x00\x64\xff\x9b" . str_repeat("\0", 8)) {
            return $this->ipPublik(inet_ntop(substr($biner, 12)));
        }
        // IPv4-compatible (::a.b.c.d) tidak dipakai lagi; tolak seluruh ::/96 selain yang valid publik.
        if (strlen($biner) === 16 && substr($biner, 0, 12) === str_repeat("\0", 12)) {
            return false;
        }

        foreach (self::RENTANG_TERLARANG as $cidr) {
            if ($this->dalamCidr($biner, $cidr)) {
                return false;
            }
        }

        return true;
    }

    protected function hostIpLiteral(string $host): bool
    {
        if (str_starts_with($host, '[') || str_contains($host, ':')) {
            return true; // IPv6
        }
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return true;
        }
        // Bentuk numerik: 2130706433, 0x7f000001, 0177.0.0.1, 127.1, dst.
        return (bool) preg_match('/^(0x[0-9a-f]+|\d+)(\.(0x[0-9a-f]+|\d+))*$/i', $host);
    }

    protected function resolusi(string $host): array
    {
        if ($this->resolver) {
            return array_values(array_filter((array) ($this->resolver)($host)));
        }

        $ips = [];
        $rekaman = @dns_get_record($host, DNS_A + DNS_AAAA) ?: [];
        foreach ($rekaman as $r) {
            $ips[] = $r['ip'] ?? $r['ipv6'] ?? null;
        }
        if (empty(array_filter($ips))) {
            $ips = gethostbynamel($host) ?: [];
        }

        return array_values(array_filter($ips));
    }

    protected function dalamCidr(string $biner, string $cidr): bool
    {
        [$jaringan, $bit] = explode('/', $cidr);
        $acuan = inet_pton($jaringan);
        if ($acuan === false || strlen($acuan) !== strlen($biner)) {
            return false;
        }

        $bit = (int) $bit;
        $byte = intdiv($bit, 8);
        $sisa = $bit % 8;

        if ($byte > 0 && substr($biner, 0, $byte) !== substr($acuan, 0, $byte)) {
            return false;
        }
        if ($sisa === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $sisa)) & 0xFF;

        return (ord($biner[$byte]) & $mask) === (ord($acuan[$byte]) & $mask);
    }

    protected function tolak(string $alasan): array
    {
        return ['ok' => false, 'alasan' => $alasan, 'host' => null, 'ip' => null, 'ips' => []];
    }
}
