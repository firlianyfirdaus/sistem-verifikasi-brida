<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HasilVerifikasiService;
use App\Services\RekapVerifikasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API baca-saja v1 untuk sistem mitra (SRS UC-13). Semua respons berbentuk
 * {"versi": "...", "data": ..., "meta": {...}}; galat berbentuk {"versi": "...", "galat": {"kode", "pesan"}}.
 */
class MitraController extends Controller
{
    protected function json(mixed $data, array $meta = [], int $status = 200): JsonResponse
    {
        return response()->json(['versi' => config('api_mitra.versi'), 'data' => $data, 'meta' => (object) $meta], $status);
    }

    public function status(Request $request): JsonResponse
    {
        $token = $request->attributes->get('api_token');

        return $this->json([
            'sistem' => 'Sistem Verifikasi Dokumen BRIDA',
            'token' => ['nama' => $token->nama, 'cakupan' => $token->cakupan, 'berlaku_sampai' => $token->berlaku_sampai?->toIso8601String()],
            'waktu_server' => now()->toIso8601String(),
        ]);
    }

    public function hasilVerifikasi(Request $request, HasilVerifikasiService $hasil): JsonResponse
    {
        $v = $request->validate([
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2099'],
            'opd' => ['nullable', 'integer'],
            'sejak' => ['nullable', 'date'],
            'hanya_diputuskan' => ['nullable', 'boolean'],
            'halaman' => ['nullable', 'integer', 'min:1'],
            'per_halaman' => ['nullable', 'integer', 'min:1', 'max:'.config('api_mitra.per_halaman')],
        ]);
        $per = (int) ($v['per_halaman'] ?? config('api_mitra.per_halaman'));
        $hal = $hasil->kueri($v + ['hanya_diputuskan' => (bool) ($v['hanya_diputuskan'] ?? false)])
            ->paginate($per, ['*'], 'halaman', (int) ($v['halaman'] ?? 1));

        return $this->json(collect($hal->items())->map(fn ($k) => $hasil->baris($k))->all(), [
            'halaman' => $hal->currentPage(),
            'per_halaman' => $hal->perPage(),
            'total' => $hal->total(),
            'halaman_terakhir' => $hal->lastPage(),
        ]);
    }

    public function rekap(Request $request, RekapVerifikasiService $rekap): JsonResponse
    {
        $v = $request->validate([
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2099'],
            'opd' => ['nullable', 'integer'],
        ]);
        $d = $rekap->susun((int) ($v['tahun'] ?? $rekap->tahunBawaan()), isset($v['opd']) ? (int) $v['opd'] : null);
        unset($d['per_inovasi']); // rincian per inovasi tersedia di /hasil-verifikasi

        return $this->json($d, ['catatan' => 'Rekapitulasi tidak menghitung skor IID.']);
    }
}
