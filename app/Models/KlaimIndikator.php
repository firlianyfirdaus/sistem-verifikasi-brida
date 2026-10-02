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
        'id_parameter',
        'varian_dipilih',
        'status_klaim',
    ];

    /** Inovasi yang memiliki klaim ini */
    public function inovasi(): BelongsTo
    {
        return $this->belongsTo(Inovasi::class, 'id_inovasi');
    }

    /** Parameter (level bintang + indikator) yang diklaim */
    public function parameter(): BelongsTo
    {
        return $this->belongsTo(Parameter::class, 'id_parameter');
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
