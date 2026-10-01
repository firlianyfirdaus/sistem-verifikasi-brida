<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KeputusanVerifikasi extends Model
{
    protected $table = 'keputusan_verifikasis';

    protected $fillable = [
        'id_klaim',
        'id_verifikator',
        'keputusan',
        'catatan',
        'waktu_keputusan',
    ];

    protected $casts = [
        'waktu_keputusan' => 'datetime',
    ];

    /** Klaim yang diputuskan */
    public function klaim(): BelongsTo
    {
        return $this->belongsTo(KlaimIndikator::class, 'id_klaim');
    }

    /** Verifikator yang membuat keputusan */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_verifikator');
    }
}
