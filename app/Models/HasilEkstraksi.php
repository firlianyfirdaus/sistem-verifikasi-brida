<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hasil ekstraksi isi satu dokumen eviden (teks tersamar, tabel, fakta Gemini).
 * Data internal: tidak boleh ditampilkan ke inovator.
 */
class HasilEkstraksi extends Model
{
    protected $table = 'hasil_ekstraksis';

    public const JALUR_TEKS = 'teks_pdf';
    public const JALUR_OCR = 'ocr_lokal';
    public const JALUR_BERKAS = 'berkas_utuh';
    public const JALUR_TIDAK = 'tidak_diproses';

    public const STATUS_SELESAI = 'selesai';
    public const STATUS_GAGAL_EKSTRAKSI = 'gagal_ekstraksi';
    public const STATUS_GAGAL_AI = 'gagal_ai';
    public const STATUS_DILEWATI = 'dilewati';

    protected $fillable = [
        'id_dokumen',
        'jalur',
        'jumlah_halaman',
        'halaman_berteks',
        'terpindai',
        'skor_kualitas',
        'halaman_teks',
        'tabel',
        'tersamar',
        'halaman_terpilih',
        'fakta',
        'versi_model',
        'versi_prompt',
        'dikirim_tanpa_samaran',
        'token_masuk',
        'token_keluar',
        'status',
        'galat',
        'waktu_proses_ms',
    ];

    protected $casts = [
        'terpindai' => 'boolean',
        'dikirim_tanpa_samaran' => 'boolean',
        'skor_kualitas' => 'float',
        'halaman_teks' => 'array',
        'tabel' => 'array',
        'tersamar' => 'array',
        'halaman_terpilih' => 'array',
        'fakta' => 'array',
    ];

    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(DokumenEviden::class, 'id_dokumen');
    }

    public function berhasil(): bool
    {
        return $this->status === self::STATUS_SELESAI && is_array($this->fakta);
    }
}
