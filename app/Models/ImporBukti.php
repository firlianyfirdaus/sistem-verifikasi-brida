<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImporBukti extends Model
{
    protected $table = 'impor_buktis';

    protected $fillable = [
        'id_impor_baris',
        'label_bukti',
        'url_bukti',
        'halaman',
        'tahun_diklaim',
        'status_unduh',
        'pesan',
        'id_dokumen',
    ];

    public function baris(): BelongsTo
    {
        return $this->belongsTo(ImporBaris::class, 'id_impor_baris');
    }

    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(DokumenEviden::class, 'id_dokumen');
    }

    /** Label ramah untuk inovator. */
    public function labelStatus(): string
    {
        return match ($this->status_unduh) {
            'menunggu'    => 'Menunggu diunduh',
            'berhasil'    => 'Terunduh',
            'gagal'       => 'Gagal diunduh',
            'perlu_login' => 'Perlu login',
            'ditolak'     => 'Tautan ditolak',
            'tautan_saja' => 'Disimpan sebagai tautan',
            'duplikat'    => 'Duplikat (dilewati)',
            default       => $this->status_unduh,
        };
    }

    /** Hanya bukti yang gagal yang boleh diunggah manual. */
    public function bolehUnggahManual(): bool
    {
        return in_array($this->status_unduh, ['gagal', 'perlu_login', 'ditolak', 'tautan_saja'], true)
            && ! $this->id_dokumen;
    }
}
