<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImporBaris extends Model
{
    protected $table = 'impor_barises';

    protected $fillable = [
        'id_impor',
        'nomor_baris',
        'nama_indikator_laporan',
        'teks_informasi',
        'id_indikator_terpetakan',
        'varian_terdeteksi',
        'bintang_terdeteksi',
        'status_pemetaan',
        'dikonfirmasi',
        'id_klaim',
    ];

    protected $casts = [
        'dikonfirmasi' => 'boolean',
    ];

    public function impor(): BelongsTo
    {
        return $this->belongsTo(ImporLaporan::class, 'id_impor');
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(Indikator::class, 'id_indikator_terpetakan');
    }

    public function klaim(): BelongsTo
    {
        return $this->belongsTo(KlaimIndikator::class, 'id_klaim');
    }

    public function buktis(): HasMany
    {
        return $this->hasMany(ImporBukti::class, 'id_impor_baris');
    }

    /** Baris yang tidak boleh dikonfirmasi (abu-abu, tidak membuat klaim). */
    public function tidakTersedia(): bool
    {
        return $this->status_pemetaan === 'tidak_tersedia';
    }
}
