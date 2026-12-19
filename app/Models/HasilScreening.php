<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hasil screening otomatis satu klaim indikator.
 * Hanya usulan untuk verifikator; status klaim tetap diubah oleh verifikator.
 * Tidak boleh ditampilkan ke inovator maupun dimasukkan ke notifikasi.
 */
class HasilScreening extends Model
{
    protected $table = 'hasil_screenings';

    public const COCOK = 'cocok';
    public const TIDAK_COCOK = 'tidak_cocok';
    public const TIDAK_SESUAI = 'tidak_sesuai';
    public const TIDAK_SESUAI_KETENTUAN = 'tidak_sesuai_ketentuan';
    public const PERLU_TINJAU_MANUAL = 'perlu_tinjau_manual';

    /** Urutan prioritas tinjauan (kecil = didahulukan). */
    public const PRIORITAS = [
        self::TIDAK_SESUAI_KETENTUAN => 1,
        self::TIDAK_SESUAI => 2,
        self::TIDAK_COCOK => 3,
        self::PERLU_TINJAU_MANUAL => 4,
        self::COCOK => 5,
    ];

    protected $fillable = [
        'id_klaim',
        'bintang_klaim',
        'bintang_sistem',
        'poin_klaim',
        'poin_sistem',
        'status_screening',
        'alasan',
        'kutipan',
        'aturan',
        'fakta_gabungan',
        'jumlah_dokumen',
        'dokumen_gagal',
        'versi_aturan',
        'versi_model',
        'waktu_proses_ms',
    ];

    protected $casts = [
        'poin_klaim' => 'float',
        'poin_sistem' => 'float',
        'kutipan' => 'array',
        'aturan' => 'array',
        'fakta_gabungan' => 'array',
    ];

    public function klaim(): BelongsTo
    {
        return $this->belongsTo(KlaimIndikator::class, 'id_klaim');
    }

    public function labelStatus(): string
    {
        return match ($this->status_screening) {
            self::COCOK => 'Cocok',
            // Istilah sengaja berbeda dari keputusan verifikator ("Ditolak (Tidak Sesuai)").
            self::TIDAK_COCOK => 'Beda Bintang',
            self::TIDAK_SESUAI => 'Bukti Tidak Memenuhi',
            self::TIDAK_SESUAI_KETENTUAN => 'Syarat Wajib Tidak Terpenuhi',
            self::PERLU_TINJAU_MANUAL => 'Perlu Ditinjau Manual',
            default => 'Belum Diperiksa',
        };
    }

    /** Warna lencana (Tailwind) untuk halaman verifikator. */
    public function warnaStatus(): string
    {
        return match ($this->status_screening) {
            self::COCOK => 'green',
            self::TIDAK_COCOK => 'yellow',
            self::TIDAK_SESUAI, self::TIDAK_SESUAI_KETENTUAN => 'red',
            default => 'gray',
        };
    }

    public function prioritas(): int
    {
        return self::PRIORITAS[$this->status_screening] ?? 9;
    }
}
