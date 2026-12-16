<?php

namespace App\Models;

use App\Services\SlotEvidenService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class KlaimIndikator extends Model
{
    protected $table = 'klaim_indikators';

    protected $fillable = [
        'id_inovasi',
        'id_indikator',
        'id_parameter',
        'varian_dipilih',
        'status_klaim',
    ];

    /** Inovasi yang memiliki klaim ini */
    public function inovasi(): BelongsTo
    {
        return $this->belongsTo(Inovasi::class, 'id_inovasi');
    }

    /** Indikator yang diklaim */
    public function indikator(): BelongsTo
    {
        return $this->belongsTo(Indikator::class, 'id_indikator');
    }

    /** Parameter (level bintang + indikator) yang diklaim */
    public function parameter(): BelongsTo
    {
        return $this->belongsTo(Parameter::class, 'id_parameter');
    }

    /** Accessor untuk mendapatkan ID indikator secara konsisten */
    public function getIdIndikatorAttribute(): ?int
    {
        return $this->attributes['id_indikator'] ?? $this->parameter?->id_indikator;
    }

    /** Cek apakah level bintang sudah dipilih */
    public function isBintangDipilih(): bool
    {
        return ! empty($this->id_parameter);
    }

    /**
     * Kelompokkan berkas dokumen eviden ke dalam slot parameter yang aktif.
     * Menggunakan logika pencocokan terpadu SlotEvidenService.
     */
    public function kelompokkanDokumenPerSlot(): array
    {
        return SlotEvidenService::kelompokkanDokumenPerSlot($this);
    }

    /**
     * Definisi terpadu "Terisi" untuk Inovator dan Verifikator:
     * Klaim dianggap terisi jika bintang sudah dipilih DAN (sudah dikirim ATAU ada dokumen eviden terunggah).
     */
    public function isTerisi(): bool
    {
        if (! $this->isBintangDipilih()) {
            return false;
        }

        return in_array($this->status_klaim, ['Dalam Verifikasi', 'Sesuai', 'Tidak Sesuai', 'Perlu Revisi'])
            || $this->dokumenEvidens()->count() > 0;
    }

    /**
     * Apakah seluruh slot pada parameter klaim ini memiliki nilai min = 0.
     * Bila ya, syarat pemenuhan eviden dinilai berdasarkan jumlah slot berbeda yang terisi,
     * bukan sekadar total lembar/berkas dokumen.
     */
    public function isSemuaSlotMinNol(): bool
    {
        $parameter = $this->parameter;
        if (! $parameter || empty($parameter->slot_eviden)) {
            return false;
        }

        $slots = is_string($parameter->slot_eviden)
            ? json_decode($parameter->slot_eviden, true)
            : $parameter->slot_eviden;

        if (empty($slots) || ! is_array($slots)) {
            return false;
        }

        foreach ($slots as $s) {
            if ((int) ($s['min'] ?? 0) !== 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * Hitung jumlah slot berbeda yang terisi dokumen eviden valid.
     */
    public function hitungSlotBerbedaTerisi(): int
    {
        $parameter = $this->parameter;
        if (! $parameter || empty($parameter->slot_eviden)) {
            return 0;
        }

        $slots = is_string($parameter->slot_eviden)
            ? json_decode($parameter->slot_eviden, true)
            : $parameter->slot_eviden;

        if (empty($slots) || ! is_array($slots)) {
            return 0;
        }

        $validCodes = array_filter(array_column($slots, 'kode'));

        // Berkas gabungan ikut menghitung slot tambahannya.
        return $this->dokumenEvidens()
            ->whereIn('status_proses', ['Selesai', 'Menunggu Diproses', 'Diproses', 'Perlu Ditinjau Manual'])
            ->get(['id', 'slot', 'slot_tambahan'])
            ->flatMap(fn ($d) => $d->semuaSlot())
            ->intersect($validCodes)
            ->unique()
            ->count();
    }

    /**
     * Cek apakah klaim siap dikirim ke verifikator:
     * - Bintang sudah dipilih
     * - Status masih draft ('Menunggu Eviden' atau 'Perlu Revisi')
     * - Jumlah dokumen eviden memenuhi batas minimum (atau jumlah slot berbeda bila semua slot min 0)
     */
    public function isSiapKirim(): bool
    {
        if (! $this->isBintangDipilih()) {
            return false;
        }

        if (! in_array($this->status_klaim, ['Menunggu Eviden', 'Perlu Revisi'])) {
            return false;
        }

        $min = $this->parameter?->jumlah_eviden_minimum ?? 1;

        if ($this->isSemuaSlotMinNol()) {
            $slotCount = $this->hitungSlotBerbedaTerisi();

            return ($min === 0) ? ($slotCount >= 1) : ($slotCount >= $min);
        }

        $count = $this->dokumenEvidens()
            ->whereIn('status_proses', ['Selesai', 'Menunggu Diproses', 'Diproses', 'Perlu Ditinjau Manual'])
            ->count();

        return ($min === 0) ? ($count >= 1) : ($count >= $min);
    }

    /**
     * Alasan mengapa klaim belum dapat dikirim.
     */
    public function alasanTidakBisaKirim(): ?string
    {
        if (! $this->isBintangDipilih()) {
            return 'Bintang belum dipilih';
        }

        if (! in_array($this->status_klaim, ['Menunggu Eviden', 'Perlu Revisi'])) {
            return 'Klaim sudah dikirim ('.$this->labelStatusRamah().')';
        }

        $min = $this->parameter?->jumlah_eviden_minimum ?? 1;

        if ($this->isSemuaSlotMinNol()) {
            $slotCount = $this->hitungSlotBerbedaTerisi();
            if ($slotCount === 0) {
                return 'Belum ada bukti dukung diunggah';
            }
            if ($slotCount < $min) {
                return 'Bukti dukung belum mencukupi (terisi '.$slotCount.' dari min. '.$min.' slot berbeda)';
            }

            return null;
        }

        $count = $this->dokumenEvidens()
            ->whereIn('status_proses', ['Selesai', 'Menunggu Diproses', 'Diproses', 'Perlu Ditinjau Manual'])
            ->count();

        if ($min === 0 && $count < 1) {
            return 'Belum ada bukti dukung diunggah';
        }

        if ($count < $min) {
            return 'Bukti dukung belum mencukupi (terunggah '.$count.' dari min. '.$min.')';
        }

        return null;
    }

    /** Semua dokumen eviden yang diunggah untuk klaim ini */
    public function dokumenEvidens(): HasMany
    {
        return $this->hasMany(DokumenEviden::class, 'id_klaim');
    }

    /** Riwayat hasil screening otomatis (internal, bukan untuk inovator) */
    public function hasilScreenings(): HasMany
    {
        return $this->hasMany(HasilScreening::class, 'id_klaim');
    }

    /** Hasil screening otomatis terbaru */
    public function screeningTerbaru(): HasOne
    {
        return $this->hasOne(HasilScreening::class, 'id_klaim')->latestOfMany();
    }

    /** Keputusan verifikasi terbaru */
    public function keputusanTerbaru(): HasOne
    {
        return $this->hasOne(KeputusanVerifikasi::class, 'id_klaim')
            ->latestOfMany('waktu_keputusan');
    }

    /** Semua riwayat keputusan (append-only) */
    public function keputusanVerifikasis(): HasMany
    {
        return $this->hasMany(KeputusanVerifikasi::class, 'id_klaim')
            ->orderBy('waktu_keputusan', 'desc');
    }

    /**
     * Label status ramah untuk ditampilkan ke inovator.
     * Menyembunyikan label teknis internal.
     */
    public function labelStatusRamah(): string
    {
        return match ($this->status_klaim) {
            'Menunggu Eviden' => 'Menunggu Eviden',
            'Dalam Verifikasi' => 'Sedang Diperiksa',
            'Sesuai' => $this->labelKeputusanKlaim(),
            'Tidak Sesuai' => self::labelKeputusan('Tidak Sesuai'),
            'Perlu Revisi' => 'Perlu Revisi',
            default => $this->status_klaim,
        };
    }

    /**
     * Istilah keputusan yang ditampilkan (nilai di database tetap Sesuai / Perlu Revisi / Tidak Sesuai):
     * Sesuai = "Disetujui" (atau "Disetujui, disesuaikan ke ★n" bila bintang diturunkan),
     * Tidak Sesuai = "Ditolak (Tidak Sesuai)" — final, indikator bernilai 0.
     */
    public static function labelKeputusan(?string $status, ?int $bintangDisetujui = null, ?int $bintangKlaim = null): string
    {
        return match ($status) {
            'Sesuai' => ($bintangDisetujui && $bintangKlaim && $bintangDisetujui < $bintangKlaim)
                ? "Disetujui, disesuaikan ke ★{$bintangDisetujui}"
                : 'Disetujui',
            'Tidak Sesuai' => 'Ditolak (Tidak Sesuai)',
            'Perlu Revisi' => 'Perlu Revisi',
            'Dalam Verifikasi' => 'Menunggu Verifikasi',
            default => (string) $status,
        };
    }

    /** Label keputusan klaim ini, memperhitungkan bintang yang disetujui pada keputusan terakhir. */
    public function labelKeputusanKlaim(): string
    {
        $disetujui = $this->keputusanTerbaru?->bintang_disetujui;
        $klaim = $this->parameter?->level_bintang;

        return self::labelKeputusan($this->status_klaim, $disetujui !== null ? (int) $disetujui : null, $klaim !== null ? (int) $klaim : null);
    }

    /**
     * Inovator boleh unggah ulang hanya jika status "Perlu Revisi".
     */
    public function bolehUnggahUlang(): bool
    {
        return $this->status_klaim === 'Perlu Revisi';
    }
}
