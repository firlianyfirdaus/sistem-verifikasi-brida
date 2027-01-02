<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use App\Models\LogAudit;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autentikasi API mitra (SRS UC-13): token Bearer baca-saja yang diterbitkan admin, pembatasan laju per
 * token, dan pencatatan setiap panggilan (waktu, token, endpoint, jumlah data) di jejak audit.
 */
class TokenApiMitra
{
    public const PESAN = [
        'token_tidak_ada' => 'Token API wajib dikirim di header Authorization: Bearer <token>.',
        'token_tidak_dikenal' => 'Token API tidak dikenal.',
        'token_dicabut' => 'Token API sudah dicabut oleh admin.',
        'token_kedaluwarsa' => 'Token API sudah kedaluwarsa; minta token baru kepada admin.',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $teks = $request->bearerToken();
        $token = ApiToken::cari($teks);
        $kode = ! $teks ? 'token_tidak_ada' : (! $token ? 'token_tidak_dikenal' : $token->alasanTidakSah());
        if ($kode) {
            if ($token) {
                $this->catat($token, $request, 401, 0, $kode);
            }

            return $this->galat(401, $kode, self::PESAN[$kode]);
        }

        $kunci = 'api-mitra:'.$token->id;
        $batas = (int) config('api_mitra.batas_per_menit', 60);
        if (RateLimiter::tooManyAttempts($kunci, $batas)) {
            $this->catat($token, $request, 429, 0, 'batas_laju');

            return $this->galat(429, 'batas_laju', 'Terlalu banyak permintaan; coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.')
                ->header('Retry-After', (string) RateLimiter::availableIn($kunci));
        }
        RateLimiter::hit($kunci, 60);

        $request->attributes->set('api_token', $token);
        $respons = $next($request);

        $token->forceFill(['terakhir_dipakai' => now()])->saveQuietly();
        $data = $respons instanceof JsonResponse ? $respons->getData(true) : null;
        $this->catat($token, $request, $respons->getStatusCode(), is_array($data['data'] ?? null) ? count($data['data']) : 0);

        return $respons;
    }

    protected function galat(int $status, string $kode, string $pesan): JsonResponse
    {
        return response()->json(['versi' => config('api_mitra.versi'), 'galat' => ['kode' => $kode, 'pesan' => $pesan]], $status);
    }

    protected function catat(ApiToken $token, Request $request, int $status, int $jumlah, ?string $kode = null): void
    {
        LogAudit::catat('ApiToken', $token->id, 'panggilan_api', null, null, (string) $status, array_filter([
            'endpoint' => '/'.ltrim($request->path(), '/'),
            'kueri' => $request->query() ?: null,
            'jumlah_data' => $jumlah,
            'kode' => $kode,
            'ip' => $request->ip(),
        ], fn ($v) => $v !== null));
    }
}
