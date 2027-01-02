<?php

namespace App\Services;

use App\Models\Indikator;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Models\LogAudit;
use App\Models\Opd;
use Illuminate\Support\Collection;

/**
 * Rekapitulasi hasil verifikasi (SRS UC-11): jumlah klaim per status, per indikator, per inovasi, dan
 * per OPD untuk satu tahun ukur (opsional satu OPD), progres verifikasi, rata-rata waktu tinjauan, dan
 * daftar kelengkapan per inovasi. Sengaja tidak menghitung skor IID (kewenangan BRIDA/Kemendagri).
 */
class RekapVerifikasiService
{
    public const STATUS = ['Menunggu Eviden', 'Dalam Verifikasi', 'Perlu Revisi', 'Sesuai', 'Tidak Sesuai'];

    /** Tahun ukur bawaan: tahun ukur terbaru yang punya klaim, atau tahun berjalan. */
    public function tahunBawaan(): int
    {
        $tahun = Inovasi::whereHas('klaimIndikators')->max('tahun_ukur');

        return (int) ($tahun ?: now()->year);
    }

    /** @return array<int> */
    public function daftarTahun(): array
    {
        $tahun = Inovasi::query()->distinct()->orderByDesc('tahun_ukur')->pluck('tahun_ukur')->map(fn ($t) => (int) $t)->all();

        return $tahun ?: [(int) now()->year];
    }

    public function susun(int $tahun, ?int $idOpd = null): array
    {
        $klaims = KlaimIndikator::with(['inovasi.opd', 'indikator', 'parameter.indikator', 'keputusanTerbaru'])
            ->withCount('dokumenEvidens')
            ->whereHas('inovasi', function ($q) use ($tahun, $idOpd) {
                $q->where('tahun_ukur', $tahun);
                if ($idOpd) {
                    $q->where('id_opd', $idOpd);
                }
            })
            ->get();

        $perStatus = collect(self::STATUS)->mapWithKeys(fn ($s) => [$s => $klaims->where('status_klaim', $s)->count()])->all();
        $diajukan = $klaims->where('status_klaim', '!=', 'Menunggu Eviden')->count();
        $selesai = $perStatus['Sesuai'] + $perStatus['Tidak Sesuai'];

        return [
            'tahun' => $tahun,
            'id_opd' => $idOpd,
            'nama_opd' => $idOpd ? Opd::whereKey($idOpd)->value('nama_opd') : null,
            'total_klaim' => $klaims->count(),
            'per_status' => $perStatus,
            'progres' => [
                'diajukan' => $diajukan,
                'selesai' => $selesai,
                'sisa' => $diajukan - $selesai,
                'persen' => $diajukan ? (int) round($selesai / $diajukan * 100) : 0,
            ],
            'waktu_tinjauan' => $this->waktuTinjauan($klaims),
            'per_indikator' => $this->perIndikator($klaims, $tahun),
            'per_inovasi' => $this->perInovasi($klaims),
            'per_opd' => $this->perOpd($klaims),
        ];
    }

    protected function nomorIndikator(KlaimIndikator $k): ?int
    {
        $ind = $k->indikator ?? $k->parameter?->indikator;

        return $ind ? (int) $ind->nomor_urut : null;
    }

    /** Hitungan per status untuk sekumpulan klaim. */
    protected function hitung(Collection $klaims): array
    {
        $h = collect(self::STATUS)->mapWithKeys(fn ($s) => [$s => $klaims->where('status_klaim', $s)->count()])->all();
        $h['total'] = $klaims->count();

        return $h;
    }

    protected function perIndikator(Collection $klaims, int $tahun): array
    {
        $indikators = Indikator::where('tahun_berlaku', $tahun)->orderBy('nomor_urut')->get();
        if ($indikators->isEmpty()) {
            $indikators = Indikator::orderBy('nomor_urut')->get()->unique('nomor_urut');
        }
        $perNomor = $klaims->groupBy(fn ($k) => $this->nomorIndikator($k));

        return $indikators->map(fn ($ind) => [
            'nomor' => (int) $ind->nomor_urut,
            'nama' => $ind->nama,
            'bobot' => $ind->bobot,
            'wajib' => (bool) $ind->wajib,
        ] + $this->hitung($perNomor->get((int) $ind->nomor_urut, collect())))->values()->all();
    }

    protected function perInovasi(Collection $klaims): array
    {
        return $klaims->groupBy('id_inovasi')->map(function (Collection $ks) {
            $inovasi = $ks->first()->inovasi;
            $h = $this->hitung($ks);
            $diajukan = $h['total'] - $h['Menunggu Eviden'];
            // Daftar periksa kelengkapan (UC-11 alur alternatif 1a): klaim tanpa eviden dan klaim yang belum diverifikasi.
            $nomor = fn (Collection $c) => $c->map(fn ($k) => $this->nomorIndikator($k))->filter()->sort()->values()->all();

            return [
                'id' => $inovasi->id,
                'nama' => $inovasi->nama_inovasi,
                'opd' => $inovasi->opd?->nama_opd,
                'jenis' => $inovasi->jenis_inovasi,
                'persen' => $diajukan ? (int) round(($h['Sesuai'] + $h['Tidak Sesuai']) / $diajukan * 100) : 0,
                'tanpa_eviden' => $nomor($ks->filter(fn ($k) => (int) $k->dokumen_evidens_count === 0)),
                'belum_diverifikasi' => $nomor($ks->where('status_klaim', 'Dalam Verifikasi')),
            ] + $h;
        })->sortBy('nama')->values()->all();
    }

    protected function perOpd(Collection $klaims): array
    {
        return $klaims->groupBy(fn ($k) => $k->inovasi->id_opd)->map(function (Collection $ks) {
            $h = $this->hitung($ks);

            return [
                'nama' => $ks->first()->inovasi->opd?->nama_opd ?? '-',
                'jumlah_inovasi' => $ks->pluck('id_inovasi')->unique()->count(),
                'selesai' => $h['Sesuai'] + $h['Tidak Sesuai'],
                'sisa' => $h['Dalam Verifikasi'] + $h['Perlu Revisi'],
            ] + $h;
        })->sortBy('nama')->values()->all();
    }

    /**
     * Rata-rata waktu dari klaim dikirim (jejak audit "kirim_klaim" terakhir sebelum keputusan) sampai
     * keputusan verifikator terbaru.
     */
    protected function waktuTinjauan(Collection $klaims): array
    {
        $diputuskan = $klaims->filter(fn ($k) => $k->keputusanTerbaru?->waktu_keputusan);
        if ($diputuskan->isEmpty()) {
            return ['jumlah' => 0, 'rata_jam' => null];
        }
        $kirim = LogAudit::where('entitas', 'KlaimIndikator')->where('aksi', 'kirim_klaim')
            ->whereIn('id_entitas', $diputuskan->pluck('id'))
            ->orderBy('waktu')->get(['id_entitas', 'waktu'])->groupBy('id_entitas');

        $jam = $diputuskan->map(function ($k) use ($kirim) {
            $putus = $k->keputusanTerbaru->waktu_keputusan;
            $awal = ($kirim->get($k->id) ?? collect())->filter(fn ($l) => $l->waktu && $l->waktu->lte($putus))->last()?->waktu;

            return $awal ? $awal->diffInMinutes($putus) / 60 : null;
        })->filter(fn ($j) => $j !== null);

        return ['jumlah' => $jam->count(), 'rata_jam' => $jam->isEmpty() ? null : round($jam->avg(), 1)];
    }
}
