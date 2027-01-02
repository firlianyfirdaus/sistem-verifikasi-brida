<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;

class ImporLaporan extends Model
{
    protected $table = 'impor_laporans';

    protected $fillable = [
        'id_inovasi',
        'id_pengguna',
        'nama_berkas',
        'path_privat',
        'hash_sha256',
        'status',
        'nomor_registrasi_laporan',
        'nama_inovasi_laporan',
        'tahapan_laporan',
        'jenis_inovasi_laporan',
        'tahun_laporan',
        'pemda_laporan',
        'pesan_galat',
        'waktu',
    ];

    protected $casts = [
        'waktu' => 'datetime',
    ];

    protected static function booted()
    {
        static::deleted(function ($impor) {
            if ($impor->path_privat && Storage::disk(config('impor_laporan.disk_laporan', 'local'))->exists($impor->path_privat)) {
                Storage::disk(config('impor_laporan.disk_laporan', 'local'))->delete($impor->path_privat);
            }
        });
    }

    public function inovasi(): BelongsTo
    {
        return $this->belongsTo(Inovasi::class, 'id_inovasi');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    public function barises(): HasMany
    {
        return $this->hasMany(ImporBaris::class, 'id_impor')->orderBy('nomor_baris');
    }

    public function buktis(): HasManyThrough
    {
        return $this->hasManyThrough(ImporBukti::class, ImporBaris::class, 'id_impor', 'id_impor_baris');
    }

    /** Impor yang masih berjalan (parser atau unduhan). */
    public function sedangBerjalan(): bool
    {
        return in_array($this->status, ['diunggah', 'membaca', 'memproses'], true);
    }

    /** Ringkasan progres unduhan (hanya bukti dari baris yang dikonfirmasi). */
    public function progres(): array
    {
        $buktis = ImporBukti::whereHas('baris', fn ($q) => $q->where('id_impor', $this->id)->where('dikonfirmasi', true))
            ->get();

        return [
            'total'       => $buktis->count(),
            'selesai'     => $buktis->whereNotIn('status_unduh', ['menunggu', 'mengunduh'])->count(),
            'berhasil'    => $buktis->where('status_unduh', 'berhasil')->count(),
            'tautan_saja' => $buktis->where('status_unduh', 'tautan_saja')->count(),
            'perlu_login' => $buktis->where('status_unduh', 'perlu_login')->count(),
            'duplikat'    => $buktis->where('status_unduh', 'duplikat')->count(),
            'gagal'       => $buktis->whereIn('status_unduh', ['gagal', 'ditolak', 'dibatalkan'])->count(),
        ];
    }
}
