<?php

namespace App\Services;

use App\Models\HasilScreening;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Ringkasan verifikasi per INOVASI untuk halaman verifikator: berapa klaim menunggu,
 * poin klaim vs poin usulan sistem, dan sebaran hasil screening.
 * Hasil screening hanya untuk verifikator (tidak pernah ditampilkan ke inovator).
 */
class RingkasanVerifikasiService
{
    /** Status klaim yang sudah dikirim ke verifikator. */
    public const STATUS_VERIFIKASI = ['Dalam Verifikasi', 'Sesuai', 'Tidak Sesuai', 'Perlu Revisi'];

    /** Klaim terkirim dari satu inovasi, lengkap dengan screening terbaru, urut nomor indikator. */
    public function klaimInovasi(Inovasi $inovasi): Collection
    {
        return $inovasi->klaimIndikators()
            ->whereIn('status_klaim', self::STATUS_VERIFIKASI)
            ->with(['indikator', 'parameter.indikator', 'screeningTerbaru', 'keputusanTerbaru'])
            ->get()
            ->sortBy(fn (KlaimIndikator $k) => $this->indikator($k)?->nomor_urut ?? 99)
            ->values();
    }

    /**
     * Daftar inovasi yang punya klaim terkirim (sesuai filter), masing-masing dengan ringkasannya.
     * Urutan: yang masih punya klaim menunggu lebih dulu, lalu yang paling lama menunggu.
     */
    public function daftarInovasi(?string $status = null, ?int $opd = null, ?string $tahun = null): Collection
    {
        $statusFilter = $status && $status !== 'semua' ? [$status] : self::STATUS_VERIFIKASI;

        return Inovasi::query()
            ->with(['opd', 'klaimIndikators' => fn ($q) => $q->whereIn('status_klaim', self::STATUS_VERIFIKASI)
                ->with(['indikator', 'parameter.indikator', 'screeningTerbaru', 'keputusanTerbaru'])])
            ->whereHas('klaimIndikators', fn (Builder $q) => $q->whereIn('status_klaim', $statusFilter))
            ->when($opd, fn ($q) => $q->where('id_opd', $opd))
            ->when($tahun, fn ($q) => $q->where('tahun_ukur', $tahun))
            ->get()
            ->map(fn (Inovasi $i) => ['inovasi' => $i] + $this->ringkas($i->klaimIndikators))
            ->sortBy([
                fn ($a, $b) => ($b['menunggu'] > 0) <=> ($a['menunggu'] > 0),
                fn ($a, $b) => $a['masuk'] <=> $b['masuk'],
            ])
            ->values();
    }

    /** Ringkasan dari kumpulan klaim satu inovasi. */
    public function ringkas(Collection $klaims): array
    {
        $poinKlaim = 0.0;
        $poinSistem = 0.0;
        $poinDisetujui = 0.0;
        $screening = [
            HasilScreening::COCOK => 0,
            HasilScreening::TIDAK_COCOK => 0,
            'tidak_sesuai' => 0,
            HasilScreening::PERLU_TINJAU_MANUAL => 0,
            'belum' => 0,
        ];
        $wajibBermasalah = [];

        foreach ($klaims as $k) {
            $ind = $this->indikator($k);
            $poinKlaim += (float) ($k->parameter?->level_bintang ?? 0) * (float) ($ind?->bobot ?? 0);
            $poinDisetujui += (float) ($this->bintangDisetujui($k) ?? 0) * (float) ($ind?->bobot ?? 0);
            $s = $k->screeningTerbaru;
            if (! $s) {
                $screening['belum']++;

                continue;
            }
            $poinSistem += (float) $s->poin_sistem;
            $kunci = in_array($s->status_screening, [HasilScreening::TIDAK_SESUAI, HasilScreening::TIDAK_SESUAI_KETENTUAN], true)
                ? 'tidak_sesuai' : $s->status_screening;
            $screening[$kunci] = ($screening[$kunci] ?? 0) + 1;
            if ($s->status_screening === HasilScreening::TIDAK_SESUAI_KETENTUAN) {
                $wajibBermasalah[] = $ind?->nomor_urut;
            }
        }

        $menunggu = $klaims->where('status_klaim', 'Dalam Verifikasi');
        sort($wajibBermasalah);

        return [
            'total' => $klaims->count(),
            'menunggu' => $menunggu->count(),
            'per_status' => $klaims->countBy('status_klaim')->all(),
            'poin_klaim' => round($poinKlaim, 2),
            'poin_sistem' => round($poinSistem, 2),
            'poin_disetujui' => round($poinDisetujui, 2),
            'screening' => $screening,
            'wajib_bermasalah' => array_values(array_filter($wajibBermasalah)),
            'masuk' => ($menunggu->isNotEmpty() ? $menunggu : $klaims)->min('updated_at'),
        ];
    }

    /** Bintang final klaim berstatus Sesuai: bintang yang disetujui verifikator, atau bintang klaim. */
    public function bintangDisetujui(KlaimIndikator $k): ?int
    {
        if ($k->status_klaim !== 'Sesuai') {
            return null;
        }
        $b = $k->keputusanTerbaru?->bintang_disetujui ?? $k->parameter?->level_bintang;

        return $b !== null ? (int) $b : null;
    }

    public function indikator(KlaimIndikator $k)
    {
        return $k->indikator ?? $k->parameter?->indikator;
    }
}
