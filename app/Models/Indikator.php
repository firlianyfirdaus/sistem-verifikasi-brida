<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Indikator extends Model
{
    protected $fillable = [
        'nomor_urut',
        'nama',
        'definisi_operasional',
        'bobot',
        'wajib',
        'arketipe_verifikasi',
        'tahun_berlaku',
    ];

    protected $casts = [
        'wajib' => 'boolean',
    ];

    /** Parameter (level bintang) dari indikator ini */
    public function parameters(): HasMany
    {
        return $this->hasMany(Parameter::class, 'id_indikator');
    }

    /** Klaim indikator yang mengacu langsung ke indikator ini (Alur B / draft) */
    public function klaimIndikators(): HasMany
    {
        return $this->hasMany(KlaimIndikator::class, 'id_indikator');
    }

    /**
     * Definisi operasional khusus Indikator 16 (Kemanfaatan).
     * Inovator WAJIB memilih salah satu.
     */
    public static function definisiOperasionalKemanfaatan(): array
    {
        return [
            'jumlah_penerima_manfaat'   => 'Jumlah Penerima Manfaat',
            'persen_peningkatan_unit'   => '% Peningkatan Jumlah Unit',
            'efisiensi_belanja'         => 'Efisiensi Belanja',
            'peningkatan_pendapatan'    => 'Peningkatan Pendapatan',
            'jumlah_produk'             => 'Jumlah Produk',
            'dampak'                    => 'Dampak',
        ];
    }
}
