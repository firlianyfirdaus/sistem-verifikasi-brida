<?php

namespace App\Services;

use App\Models\HasilEkstraksi;
use App\Models\HasilScreening;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use Illuminate\Support\Collection;

/**
 * Rekap screening satu inovasi (Tahap 6): waktu proses, token Gemini, jalur dokumen,
 * dan selisih bintang klaim vs sistem per indikator. Hanya membaca data yang sudah tersimpan;
 * tidak memanggil Gemini dan tidak memuat isi dokumen atau nama orang.
 */
class RekapScreeningService
{
    public function rekap(Inovasi $inovasi): array
    {
        $klaims = KlaimIndikator::with(['indikator', 'parameter', 'screeningTerbaru', 'dokumenEvidens.hasilEkstraksis'])
            ->where('id_inovasi', $inovasi->id)
            ->get()
            ->sortBy(fn ($k) => $k->indikator?->nomor_urut)
            ->values();

        $baris = [];
        $semuaEkstraksi = collect();
        foreach ($klaims as $klaim) {
            $ekstraksiTerbaru = $klaim->dokumenEvidens
                ->map(fn ($d) => $d->hasilEkstraksis->sortByDesc('id')->first())
                ->filter();
            $semuaEkstraksi = $semuaEkstraksi->merge($klaim->dokumenEvidens->flatMap->hasilEkstraksis);
            $s = $klaim->screeningTerbaru;

            $baris[] = [
                'nomor' => $klaim->indikator?->nomor_urut,
                'indikator' => $klaim->indikator?->nama,
                'bobot' => (float) ($klaim->indikator?->bobot ?? 0),
                'status_klaim' => $klaim->status_klaim,
                'dokumen' => $klaim->dokumenEvidens->count(),
                'jalur' => $this->ringkasJalur($ekstraksiTerbaru),
                'ke_gemini' => $ekstraksiTerbaru->whereNotNull('token_masuk')->count(),
                'token_masuk' => (int) $ekstraksiTerbaru->sum('token_masuk'),
                'token_keluar' => (int) $ekstraksiTerbaru->sum('token_keluar'),
                'ms_ekstraksi' => (int) $ekstraksiTerbaru->sum('waktu_proses_ms'),
                'ms_penilaian' => (int) ($s?->waktu_proses_ms ?? 0),
                'bintang_klaim' => $s?->bintang_klaim ?? $klaim->parameter?->level_bintang,
                'bintang_sistem' => $s?->bintang_sistem,
                'poin_klaim' => $s?->poin_klaim,
                'poin_sistem' => $s?->poin_sistem,
                'status' => $s?->status_screening,
                'label' => $s ? $s->labelStatus() : 'Belum Diperiksa',
                'alasan' => $s?->alasan,
            ];
        }

        $baris = collect($baris);
        $terbaru = $klaims->flatMap(fn ($k) => $k->dokumenEvidens->map(fn ($d) => $d->hasilEkstraksis->sortByDesc('id')->first()))->filter();
        $screenings = $klaims->pluck('screeningTerbaru')->filter();

        $mulai = $semuaEkstraksi->min('created_at');
        $selesai = $screenings->max('created_at');

        return [
            'inovasi' => $inovasi->nama_inovasi,
            'baris' => $baris->all(),
            'total' => [
                'klaim' => $klaims->count(),
                'dokumen' => $baris->sum('dokumen'),
                'dokumen_ke_gemini' => $terbaru->whereNotNull('token_masuk')->count(),
                'dokumen_tanpa_samaran' => $terbaru->where('dikirim_tanpa_samaran', true)->count(),
                'dokumen_gagal' => $terbaru->whereIn('status', [HasilEkstraksi::STATUS_GAGAL_EKSTRAKSI, HasilEkstraksi::STATUS_GAGAL_AI])->count(),
                'jalur' => $this->ringkasJalur($terbaru),
                'token_masuk' => (int) $terbaru->sum('token_masuk'),
                'token_keluar' => (int) $terbaru->sum('token_keluar'),
                'ms_ekstraksi' => (int) $terbaru->sum('waktu_proses_ms'),
                'ms_penilaian' => (int) $screenings->sum('waktu_proses_ms'),
                'rata_ms_per_dokumen' => $terbaru->count() ? (int) round($terbaru->avg('waktu_proses_ms')) : 0,
                // Semua percobaan (termasuk ekstraksi ulang karena versi prompt baru atau galat).
                'percobaan' => $semuaEkstraksi->count(),
                'token_masuk_semua' => (int) $semuaEkstraksi->sum('token_masuk'),
                'token_keluar_semua' => (int) $semuaEkstraksi->sum('token_keluar'),
                'poin_klaim' => (float) $screenings->sum('poin_klaim'),
                'poin_sistem' => (float) $screenings->sum('poin_sistem'),
                'per_status' => $screenings->countBy('status_screening')->all(),
                'mulai' => $mulai?->toDateTimeString(),
                'selesai' => $selesai?->toDateTimeString(),
            ],
        ];
    }

    /** Ringkas jalur pemrosesan dokumen, mis. "teks 2, ocr 1". */
    protected function ringkasJalur(Collection $ekstraksi): string
    {
        $nama = [
            HasilEkstraksi::JALUR_TEKS => 'teks',
            HasilEkstraksi::JALUR_OCR => 'ocr',
            HasilEkstraksi::JALUR_BERKAS => 'berkas',
            HasilEkstraksi::JALUR_TIDAK => 'tidak',
        ];

        return $ekstraksi->countBy('jalur')
            ->map(fn ($n, $j) => ($nama[$j] ?? $j).' '.$n)
            ->implode(', ') ?: '-';
    }

    /** Nama pendek status screening untuk tabel sempit. */
    public static function labelPendek(?string $status): string
    {
        return match ($status) {
            HasilScreening::COCOK => 'Cocok',
            HasilScreening::TIDAK_COCOK => 'Beda Bintang',
            HasilScreening::TIDAK_SESUAI => 'Bukti Tidak Memenuhi',
            HasilScreening::TIDAK_SESUAI_KETENTUAN => 'Syarat Wajib Gagal',
            HasilScreening::PERLU_TINJAU_MANUAL => 'Tinjau Manual',
            default => 'Belum',
        };
    }
}
