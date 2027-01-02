<?php

namespace App\Services;

use App\Models\KlaimIndikator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Data hasil verifikasi per klaim untuk API mitra dan ekspor serah terima (SRS UC-13). Hanya membaca;
 * tidak memuat nama orang, isi dokumen, atau catatan internal verifikator.
 */
class HasilVerifikasiService
{
    /** @param array{tahun?:int|null, opd?:int|null, sejak?:string|null, hanya_diputuskan?:bool} $filter */
    public function kueri(array $filter): Builder
    {
        return KlaimIndikator::query()
            ->with(['inovasi.opd', 'indikator', 'parameter.indikator', 'keputusanTerbaru', 'screeningTerbaru'])
            ->where('status_klaim', '!=', 'Menunggu Eviden')
            ->when($filter['tahun'] ?? null, fn ($q, $t) => $q->whereHas('inovasi', fn ($i) => $i->where('tahun_ukur', $t)))
            ->when($filter['opd'] ?? null, fn ($q, $o) => $q->whereHas('inovasi', fn ($i) => $i->where('id_opd', $o)))
            ->when($filter['sejak'] ?? null, fn ($q, $s) => $q->where('updated_at', '>=', $s))
            ->when($filter['hanya_diputuskan'] ?? false, fn ($q) => $q->whereIn('status_klaim', ['Sesuai', 'Tidak Sesuai', 'Perlu Revisi']))
            ->orderBy('id');
    }

    public function baris(KlaimIndikator $k): array
    {
        $ind = $k->indikator ?? $k->parameter?->indikator;
        $putus = $k->keputusanTerbaru;
        $scr = $k->screeningTerbaru;

        return [
            'id_klaim' => $k->id,
            'inovasi' => [
                'id' => $k->inovasi->id,
                'nomor_registrasi_bskdn' => $k->inovasi->nomor_registrasi_bskdn,
                'nama' => $k->inovasi->nama_inovasi,
                'opd' => $k->inovasi->opd?->nama_opd,
                'pemda' => $k->inovasi->pemda,
                'jenis' => $k->inovasi->jenis_inovasi,
                'tahun_ukur' => (int) $k->inovasi->tahun_ukur,
            ],
            'indikator' => ['nomor' => $ind ? (int) $ind->nomor_urut : null, 'nama' => $ind?->nama],
            'varian' => $k->varian_dipilih,
            'bintang_klaim' => $k->parameter ? (int) $k->parameter->level_bintang : null,
            'status_klaim' => $k->status_klaim,
            'keputusan' => $putus ? [
                'keputusan' => $putus->keputusan,
                'bintang_disetujui' => $putus->bintang_disetujui,
                'catatan' => $putus->catatan,
                'waktu' => $putus->waktu_keputusan?->toIso8601String(),
            ] : null,
            'screening' => $scr ? [
                'status' => $scr->status_screening,
                'label' => $scr->labelStatus(),
                'bintang_sistem' => $scr->bintang_sistem !== null ? (int) $scr->bintang_sistem : null,
                'waktu' => $scr->created_at?->toIso8601String(),
            ] : null,
            'diperbarui' => $k->updated_at?->toIso8601String(),
        ];
    }

    /** Baris datar untuk ekspor CSV. */
    public function barisDatar(array $b): array
    {
        return [
            $b['id_klaim'], $b['inovasi']['nomor_registrasi_bskdn'], $b['inovasi']['nama'], $b['inovasi']['opd'], $b['inovasi']['pemda'],
            $b['inovasi']['jenis'], $b['inovasi']['tahun_ukur'], $b['indikator']['nomor'], $b['indikator']['nama'], $b['varian'],
            $b['bintang_klaim'], $b['status_klaim'], $b['keputusan']['keputusan'] ?? null, $b['keputusan']['bintang_disetujui'] ?? null,
            $b['keputusan']['waktu'] ?? null, $b['screening']['label'] ?? null, $b['screening']['bintang_sistem'] ?? null, $b['diperbarui'],
        ];
    }

    public const KOLOM_CSV = ['id_klaim', 'nomor_registrasi_bskdn', 'inovasi', 'opd', 'pemda', 'jenis_inovasi', 'tahun_ukur', 'nomor_indikator',
        'indikator', 'varian', 'bintang_klaim', 'status_klaim', 'keputusan', 'bintang_disetujui', 'waktu_keputusan', 'usulan_sistem',
        'bintang_sistem', 'diperbarui'];
}
