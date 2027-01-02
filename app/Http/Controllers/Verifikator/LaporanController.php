<?php

namespace App\Http\Controllers\Verifikator;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use App\Models\Opd;
use App\Services\RekapVerifikasiService;
use App\Support\XlsxSederhana;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Laporan & Rekapitulasi (SRS UC-11) untuk Verifikator dan Admin: rekap per status, indikator, inovasi,
 * dan OPD untuk satu tahun ukur, progres, rata-rata waktu tinjauan, daftar kelengkapan, ekspor Excel,
 * dan halaman cetak (simpan sebagai PDF dari peramban). Tidak menghitung skor IID.
 */
class LaporanController extends Controller
{
    public function __construct(protected RekapVerifikasiService $rekap) {}

    /** Prefiks nama rute sesuai peran yang membuka laporan (verifikator. atau admin.). */
    protected function prefiks(Request $request): string
    {
        return str_starts_with((string) $request->route()?->getName(), 'admin.') ? 'admin.' : 'verifikator.';
    }

    /** @return array{0:int,1:?int} */
    protected function filter(Request $request): array
    {
        $valid = $request->validate([
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2099'],
            'opd' => ['nullable', 'integer', 'exists:opds,id'],
        ]);

        return [(int) ($valid['tahun'] ?? $this->rekap->tahunBawaan()), isset($valid['opd']) ? (int) $valid['opd'] : null];
    }

    public function index(Request $request)
    {
        [$tahun, $idOpd] = $this->filter($request);

        return view('verifikator.laporan.index', [
            'data' => $this->rekap->susun($tahun, $idOpd),
            'daftarTahun' => $this->rekap->daftarTahun(),
            'daftarOpd' => Opd::orderBy('nama_opd')->get(['id', 'nama_opd']),
            'prefiks' => $this->prefiks($request),
            'excelTersedia' => XlsxSederhana::tersedia(),
        ]);
    }

    public function cetak(Request $request)
    {
        [$tahun, $idOpd] = $this->filter($request);
        $this->catatEkspor('cetak', $tahun, $idOpd);

        return view('verifikator.laporan.cetak', ['data' => $this->rekap->susun($tahun, $idOpd)]);
    }

    public function excel(Request $request)
    {
        [$tahun, $idOpd] = $this->filter($request);
        $data = $this->rekap->susun($tahun, $idOpd);
        $dasar = 'rekap-verifikasi-'.$tahun.($idOpd ? '-opd-'.$idOpd : '');

        try {
            if (! XlsxSederhana::tersedia()) {
                $this->catatEkspor('csv', $tahun, $idOpd);

                return $this->csv($data, $dasar.'.csv');
            }
            $path = tempnam(sys_get_temp_dir(), 'rekap');
            $xlsx = new XlsxSederhana;
            foreach ($this->lembar($data) as $nama => $baris) {
                $xlsx->tambahLembar($nama, $baris);
            }
            $xlsx->simpan($path);
            $this->catatEkspor('excel', $tahun, $idOpd);

            return response()->download($path, $dasar.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (Throwable $e) {
            // SRS UC-11 alur eksepsi: ekspor gagal -> beri tahu pengguna, rekap tetap tampil.
            Log::error('Ekspor rekap gagal: '.$e->getMessage());

            return redirect()->route($this->prefiks($request).'laporan.index', array_filter(['tahun' => $tahun, 'opd' => $idOpd]))
                ->with('error', 'Ekspor Excel gagal dibuat. Rekapitulasi tetap dapat dilihat di layar.');
        }
    }

    /** @return array<string, array<int, array<int, mixed>>> */
    protected function lembar(array $d): array
    {
        $ringkasan = [
            ['Rekapitulasi Verifikasi', ''],
            ['Tahun ukur', $d['tahun']],
            ['OPD', $d['nama_opd'] ?? 'Semua OPD'],
            ['Dibuat', now()->format('Y-m-d H:i')],
            ['Total klaim', $d['total_klaim']],
        ];
        foreach ($d['per_status'] as $status => $n) {
            $ringkasan[] = ['Status: '.$status, $n];
        }
        $ringkasan[] = ['Klaim diajukan', $d['progres']['diajukan']];
        $ringkasan[] = ['Selesai diputuskan', $d['progres']['selesai']];
        $ringkasan[] = ['Sisa', $d['progres']['sisa']];
        $ringkasan[] = ['Progres (%)', $d['progres']['persen']];
        $ringkasan[] = ['Rata-rata waktu tinjauan (jam)', $d['waktu_tinjauan']['rata_jam'] ?? '-'];
        $ringkasan[] = ['Klaim yang dihitung waktunya', $d['waktu_tinjauan']['jumlah']];
        $ringkasan[] = ['Catatan', 'Rekapitulasi ini tidak menghitung skor IID.'];

        $status = RekapVerifikasiService::STATUS;
        $indikator = [array_merge(['No', 'Indikator', 'Bobot', 'Wajib', 'Total'], $status)];
        foreach ($d['per_indikator'] as $r) {
            $indikator[] = array_merge([$r['nomor'], $r['nama'], $r['bobot'], $r['wajib'] ? 'Ya' : 'Tidak', $r['total']], array_map(fn ($s) => $r[$s], $status));
        }
        $inovasi = [array_merge(['Inovasi', 'OPD', 'Jenis', 'Total'], $status, ['Progres (%)', 'Indikator tanpa eviden', 'Indikator belum diverifikasi'])];
        foreach ($d['per_inovasi'] as $r) {
            $inovasi[] = array_merge([$r['nama'], $r['opd'], $r['jenis'] ?? 'Belum diisi', $r['total']], array_map(fn ($s) => $r[$s], $status),
                [$r['persen'], implode(', ', $r['tanpa_eviden']), implode(', ', $r['belum_diverifikasi'])]);
        }
        $opd = [['OPD', 'Jumlah inovasi', 'Total klaim', 'Selesai', 'Sisa', 'Menunggu Eviden']];
        foreach ($d['per_opd'] as $r) {
            $opd[] = [$r['nama'], $r['jumlah_inovasi'], $r['total'], $r['selesai'], $r['sisa'], $r['Menunggu Eviden']];
        }

        return ['Ringkasan' => $ringkasan, 'Per Indikator' => $indikator, 'Per Inovasi' => $inovasi, 'Per OPD' => $opd];
    }

    /** Cadangan bila ekstensi zip tidak ada: satu berkas CSV (UTF-8, dibuka Excel). */
    protected function csv(array $data, string $nama): StreamedResponse
    {
        $lembar = $this->lembar($data);

        return response()->streamDownload(function () use ($lembar) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBFsep=,\n");
            foreach ($lembar as $judul => $baris) {
                fputcsv($out, ['## '.$judul]);
                foreach ($baris as $r) {
                    fputcsv($out, $r);
                }
                fputcsv($out, []);
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function catatEkspor(string $format, int $tahun, ?int $idOpd): void
    {
        LogAudit::catat('Laporan', 0, 'ekspor_rekap', Auth::id(), null, null,
            ['format' => $format, 'tahun' => $tahun, 'id_opd' => $idOpd]);
    }
}
