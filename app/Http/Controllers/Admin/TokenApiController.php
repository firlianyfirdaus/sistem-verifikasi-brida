<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\LogAudit;
use App\Models\Opd;
use App\Services\HasilVerifikasiService;
use App\Services\RekapVerifikasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pengelolaan token API baca-saja dan ekspor hasil verifikasi untuk serah terima manual (SRS UC-13).
 */
class TokenApiController extends Controller
{
    public function index(RekapVerifikasiService $rekap)
    {
        return view('admin.api-token.index', [
            'tokens' => ApiToken::with('pembuat:id,name')->latest('id')->get(),
            'daftarTahun' => $rekap->daftarTahun(),
            'daftarOpd' => Opd::orderBy('nama_opd')->get(['id', 'nama_opd']),
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'hari_berlaku' => ['nullable', 'integer', 'min:1', 'max:730'],
        ]);
        [$token, $teks] = ApiToken::terbitkan($v['nama'], isset($v['hari_berlaku']) ? (int) $v['hari_berlaku'] : null, Auth::id());
        LogAudit::catat('ApiToken', $token->id, 'terbitkan_token_api', Auth::id(), null, 'aktif',
            ['nama' => $token->nama, 'berlaku_sampai' => $token->berlaku_sampai?->toIso8601String()]);

        // Teks token hanya ditampilkan sekali; yang disimpan hanya hash-nya.
        return redirect()->route('admin.api-token.index')->with('token_baru', $teks)->with('success', 'Token API diterbitkan. Salin sekarang; token tidak dapat ditampilkan lagi.');
    }

    public function destroy(ApiToken $apiToken)
    {
        if (! $apiToken->dicabut_pada) {
            $apiToken->forceFill(['dicabut_pada' => now()])->save();
            LogAudit::catat('ApiToken', $apiToken->id, 'cabut_token_api', Auth::id(), 'aktif', 'dicabut', ['nama' => $apiToken->nama]);
        }

        return redirect()->route('admin.api-token.index')->with('success', 'Token API dicabut.');
    }

    /** Ekspor hasil verifikasi satu periode (tahun ukur) sebagai CSV atau JSON (UC-13 alur alternatif 2a). */
    public function ekspor(Request $request, HasilVerifikasiService $hasil)
    {
        $v = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2099'],
            'opd' => ['nullable', 'integer', 'exists:opds,id'],
            'format' => ['required', 'in:csv,json'],
        ]);
        $kueri = $hasil->kueri(['tahun' => (int) $v['tahun'], 'opd' => $v['opd'] ?? null]);
        $nama = 'hasil-verifikasi-'.$v['tahun'].(isset($v['opd']) ? '-opd-'.$v['opd'] : '');
        LogAudit::catat('Laporan', 0, 'ekspor_hasil_verifikasi', Auth::id(), null, null,
            ['format' => $v['format'], 'tahun' => (int) $v['tahun'], 'id_opd' => $v['opd'] ?? null]);

        if ($v['format'] === 'json') {
            return response()->streamDownload(function () use ($kueri, $hasil) {
                echo '{"versi":'.json_encode(config('api_mitra.versi')).',"dibuat":'.json_encode(now()->toIso8601String()).',"data":[';
                $pertama = true;
                foreach ($kueri->lazyById(200) as $k) {
                    echo ($pertama ? '' : ',').json_encode($hasil->baris($k), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $pertama = false;
                }
                echo ']}';
            }, $nama.'.json', ['Content-Type' => 'application/json; charset=UTF-8']);
        }

        return response()->streamDownload(function () use ($kueri, $hasil) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, HasilVerifikasiService::KOLOM_CSV);
            foreach ($kueri->lazyById(200) as $k) {
                fputcsv($out, $hasil->barisDatar($hasil->baris($k)));
            }
            fclose($out);
        }, $nama.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
