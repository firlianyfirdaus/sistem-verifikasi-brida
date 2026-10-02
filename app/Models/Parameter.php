<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Parameter extends Model
{
    protected $fillable = [
        'id_indikator',
        'level_bintang',
        'kriteria_teks',
        'jenis_eviden',
        'jumlah_eviden_minimum',
        'aturan_keras',
        'slot_eviden',
        'varian',
        'tahun_berlaku',
    ];

    protected $casts = [
        'aturan_keras' => 'array',
        'slot_eviden' => 'array',
    ];

    /** Indikator induk */
    public function indikator(): BelongsTo
    {
        return $this->belongsTo(Indikator::class, 'id_indikator');
    }

    /** Semua klaim yang menggunakan parameter ini */
    public function klaimIndikators(): HasMany
    {
        return $this->hasMany(KlaimIndikator::class, 'id_parameter');
    }

    /**
     * Format file yang diizinkan berdasarkan jenis eviden.
     * Digunakan validator sebelum upload.
     */
    public function formatDiizinkan(): array
    {
        return $this->aturan_keras['format_diizinkan']
            ?? ['pdf', 'jpg', 'jpeg', 'png'];
    }

    /**
     * Ukuran maksimum file (MB).
     */
    public function ukuranMaksMb(): int
    {
        return $this->aturan_keras['ukuran_maks_mb'] ?? 25;
    }
}
