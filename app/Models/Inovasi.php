<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inovasi extends Model
{
    protected $fillable = [
        'nomor_registrasi',
        'nomor_registrasi_bskdn',
        'nama_inovasi',
        'opd_pengusul',
        'pemda',
        'id_opd',
        'id_pengguna',
        'tahun_ukur',
        'tahapan',
        'status_pengajuan_hapus',
        'alasan_pengajuan_hapus',
        'pesan_penolakan_hapus',
    ];

    /** Inovator pemilik inovasi */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    /** OPD pengusul */
    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'id_opd');
    }

    /** Semua klaim indikator untuk inovasi ini */
    public function klaimIndikators(): HasMany
    {
        return $this->hasMany(KlaimIndikator::class, 'id_inovasi');
    }

    /** Impor Laporan Inovasi Daerah untuk inovasi ini */
    public function imporLaporans(): HasMany
    {
        return $this->hasMany(ImporLaporan::class, 'id_inovasi');
    }

    /**
     * Cek apakah semua 5 indikator wajib sudah memiliki klaim berstatus Sesuai.
     */
    public function semuaWajibSelesai(): bool
    {
        $wajibIds = Indikator::where('wajib', true)->pluck('id');
        $parameterWajibIds = Parameter::whereIn('id_indikator', $wajibIds)->pluck('id');
        $klaimSesuai = $this->klaimIndikators()
            ->where(function ($q) use ($wajibIds, $parameterWajibIds) {
                $q->whereIn('id_indikator', $wajibIds)
                  ->orWhereIn('id_parameter', $parameterWajibIds);
            })
            ->where('status_klaim', 'Sesuai')
            ->count();

        return $klaimSesuai >= 5;
    }
}
