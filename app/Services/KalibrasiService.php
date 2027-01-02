<?php

namespace App\Services;

use App\Http\Controllers\Verifikator\KlaimVerifikasiController;
use App\Models\HasilScreening;
use App\Models\Indikator;
use App\Models\KlaimIndikator;
use Illuminate\Support\Collection;

/**
 * Statistik kalibrasi (SRS UC-14): pasangan usulan screening otomatis dan keputusan akhir verifikator,
 * per indikator. "Sama" memakai definisi yang sama dengan halaman keputusan verifikator
 * (KlaimVerifikasiController::berbedaDariSistem). Hanya menampilkan; tidak mengubah aturan atau ambang.
 */
class KalibrasiService
{
    public const KEPUTUSAN_AKHIR = ['Sesuai', 'Tidak Sesuai'];

    public function susun(?int $tahun = null): array
    {
        $klaims = KlaimIndikator::with(['indikator', 'parameter.indikator', 'keputusanTerbaru', 'hasilScreenings'])
            ->whereHas('keputusanTerbaru', fn ($q) => $q->whereIn('keputusan', self::KEPUTUSAN_AKHIR))
            ->when($tahun, fn ($q) => $q->whereHas('inovasi', fn ($i) => $i->where('tahun_ukur', $tahun)))
            ->get();

        $pasangan = $klaims->map(fn ($k) => $this->pasangan($k))->filter()->values();
        $min = (int) config('screening_aturan.kalibrasi.min_pasangan', 30);

        $indikators = Indikator::orderBy('nomor_urut')->get()->unique('nomor_urut')->keyBy('nomor_urut');
        $perIndikator = $pasangan->groupBy('nomor')->map(function (Collection $ps, $nomor) use ($indikators, $min) {
            $dinilai = $ps->where('manual', false);

            return [
                'nomor' => (int) $nomor,
                'nama' => $indikators->get($nomor)?->nama ?? "Indikator {$nomor}",
                'manual' => $ps->where('manual', true)->count(),
                'cukup' => $dinilai->count() >= $min,
            ] + $this->ringkas($dinilai);
        })->sortBy('nomor')->values()->all();

        $dinilai = $pasangan->where('manual', false);
        $perUsulan = $dinilai->groupBy('status_sistem')->map(fn (Collection $ps, $status) => [
            'status' => $status,
            'label' => (new HasilScreening(['status_screening' => $status]))->labelStatus(),
        ] + $this->ringkas($ps))->sortBy(fn ($r) => HasilScreening::PRIORITAS[$r['status']] ?? 9)->values()->all();

        $selisih = $dinilai->where('sama', false)
            ->groupBy(fn ($p) => $p['nomor'].'|'.$p['usulan'].'|'.$p['keputusan'])
            ->map(fn (Collection $ps) => ['nomor' => $ps->first()['nomor'], 'usulan' => $ps->first()['usulan'], 'keputusan' => $ps->first()['keputusan'], 'jumlah' => $ps->count()])
            ->sortByDesc('jumlah')->take(10)->values()->all();

        return [
            'tahun' => $tahun,
            'min_pasangan' => $min,
            'total' => $this->ringkas($dinilai) + ['manual' => $pasangan->where('manual', true)->count()],
            'per_indikator' => $perIndikator,
            'per_usulan' => $perUsulan,
            'selisih' => $selisih,
        ];
    }

    protected function ringkas(Collection $ps): array
    {
        $n = $ps->count();
        $sama = $ps->where('sama', true)->count();

        return ['pasangan' => $n, 'sama' => $sama, 'persen' => $n ? (int) round($sama / $n * 100) : null];
    }

    /** Satu pasangan: hasil screening terakhir sebelum keputusan (atau terbaru) dan keputusan terbaru. */
    protected function pasangan(KlaimIndikator $k): ?array
    {
        $putusan = $k->keputusanTerbaru;
        $waktu = $putusan->waktu_keputusan;
        $screening = $k->hasilScreenings->sortBy('created_at')
            ->filter(fn ($h) => ! $waktu || ! $h->created_at || $h->created_at->lte($waktu))->last()
            ?? $k->hasilScreenings->sortBy('created_at')->last();
        $nomor = ($k->indikator ?? $k->parameter?->indikator)?->nomor_urut;
        if (! $screening || ! $nomor) {
            return null;
        }
        $bintangSistem = $screening->bintang_sistem !== null ? (int) $screening->bintang_sistem : null;
        $bintangPutus = $putusan->bintang_disetujui !== null ? (int) $putusan->bintang_disetujui : null;
        $manual = $screening->status_screening === HasilScreening::PERLU_TINJAU_MANUAL;

        return [
            'nomor' => (int) $nomor,
            'manual' => $manual,
            'status_sistem' => $screening->status_screening,
            'usulan' => $screening->labelStatus().($bintangSistem ? " ({$bintangSistem} bintang)" : ''),
            'keputusan' => $putusan->keputusan.($putusan->keputusan === 'Sesuai' && $bintangPutus ? " ({$bintangPutus} bintang)" : ''),
            'sama' => ! $manual && ! KlaimVerifikasiController::berbedaDariSistem($putusan->keputusan, $screening->status_screening, $bintangPutus, $bintangSistem),
        ];
    }
}
