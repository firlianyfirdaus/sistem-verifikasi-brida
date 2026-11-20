<?php

namespace App\Models;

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
        return !empty($this->id_parameter);
    }

    /**
     * Definisi terpadu "Terisi" untuk Inovator dan Verifikator:
     * Klaim dianggap terisi jika bintang sudah dipilih DAN (sudah dikirim ATAU ada dokumen eviden terunggah).
     */
    public function isTerisi(): bool
    {
        if (!$this->isBintangDipilih()) {
            return false;
        }

        return in_array($this->status_klaim, ['Dalam Verifikasi', 'Sesuai', 'Tidak Sesuai', 'Perlu Revisi'])
            || $this->dokumenEvidens()->count() > 0;
    }

    /**
     * Cek apakah klaim siap dikirim ke verifikator:
     * - Bintang sudah dipilih
     * - Status masih draft ('Menunggu Eviden' atau 'Perlu Revisi')
     * - Jumlah dokumen eviden memenuhi batas minimum
     */
    public function isSiapKirim(): bool
    {
        if (!$this->isBintangDipilih()) {
            return false;
        }

        if (!in_array($this->status_klaim, ['Menunggu Eviden', 'Perlu Revisi'])) {
            return false;
        }

        $min = $this->parameter?->jumlah_eviden_minimum ?? 1;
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
        if (!$this->isBintangDipilih()) {
            return 'Bintang belum dipilih';
        }

        if (!in_array($this->status_klaim, ['Menunggu Eviden', 'Perlu Revisi'])) {
            return 'Klaim sudah dikirim (' . $this->labelStatusRamah() . ')';
        }

        $min = $this->parameter?->jumlah_eviden_minimum ?? 1;
        $count = $this->dokumenEvidens()
            ->whereIn('status_proses', ['Selesai', 'Menunggu Diproses', 'Diproses', 'Perlu Ditinjau Manual'])
            ->count();

        if ($min === 0 && $count < 1) {
            return 'Belum ada bukti dukung diunggah';
        }

        if ($count < $min) {
            return 'Bukti dukung belum mencukupi (terunggah ' . $count . ' dari min. ' . $min . ')';
        }

        return null;
    }

    /** Semua dokumen eviden yang diunggah untuk klaim ini */
    public function dokumenEvidens(): HasMany
    {
        return $this->hasMany(DokumenEviden::class, 'id_klaim');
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
            'Menunggu Eviden'   => 'Menunggu Eviden',
            'Dalam Verifikasi'  => 'Sedang Diperiksa',
            'Sesuai'            => 'Sesuai',
            'Tidak Sesuai'      => 'Tidak Sesuai',
            'Perlu Revisi'      => 'Perlu Revisi',
            default             => $this->status_klaim,
        };
    }

    /**
     * Inovator boleh unggah ulang hanya jika status "Perlu Revisi".
     */
    public function bolehUnggahUlang(): bool
    {
        return $this->status_klaim === 'Perlu Revisi';
    }
}
