<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DokumenEviden extends Model
{
    protected $table = 'dokumen_evidens';

    protected $fillable = [
        'id_klaim',
        'nama_berkas',
        'path_penyimpanan',
        'mime_type',
        'ukuran_byte',
        'hash_sha256',
        'jumlah_halaman',
        'tahun_eviden',
        'boleh_keluar_lingkungan',
        'status_proses',
        'waktu_unggah',
        'slot',
        'slot_tambahan',
        'is_dipindah_manual',
        'keterangan',
        'sumber_eviden',
        'url_sumber',
        'id_impor',
        'id_impor_baris',
        'is_diimpor',
        'tahun_diklaim',
    ];

    protected $casts = [
        'boleh_keluar_lingkungan' => 'boolean',
        'is_diimpor' => 'boolean',
        'is_dipindah_manual' => 'boolean',
        'slot_tambahan' => 'array',
        'waktu_unggah' => 'datetime',
    ];

    /** Semua slot yang dimuat berkas ini: slot utama ditambah slot tambahan (berkas gabungan). */
    public function semuaSlot(): array
    {
        return array_values(array_unique(array_filter(array_merge([$this->slot], (array) ($this->slot_tambahan ?? [])))));
    }

    /** Klaim indikator yang memiliki dokumen ini */
    public function klaim(): BelongsTo
    {
        return $this->belongsTo(KlaimIndikator::class, 'id_klaim');
    }

    /** Baris laporan impor BSKDN terkait (jika berkas berasal dari impor) */
    public function imporBaris(): BelongsTo
    {
        return $this->belongsTo(ImporBaris::class, 'id_impor_baris');
    }

    /** Bukti impor BSKDN terkait (jika berkas berasal dari impor) */
    public function imporBukti(): HasOne
    {
        return $this->hasOne(ImporBukti::class, 'id_dokumen');
    }

    /** Riwayat hasil ekstraksi isi dokumen (internal, bukan untuk inovator) */
    public function hasilEkstraksis(): HasMany
    {
        return $this->hasMany(HasilEkstraksi::class, 'id_dokumen');
    }

    /** Hasil ekstraksi terbaru */
    public function ekstraksiTerbaru(): HasOne
    {
        return $this->hasOne(HasilEkstraksi::class, 'id_dokumen')->latestOfMany();
    }

    /**
     * Label status ramah untuk inovator.
     * "Menunggu Diproses" dan "Diproses" tampil sebagai "Sedang Diperiksa".
     * Status internal AI/OCR TIDAK BOLEH ditampilkan ke inovator.
     */
    public function labelStatusRamah(): string
    {
        return match ($this->status_proses) {
            'Menunggu Diproses'     => 'Sedang Diperiksa',
            'Diproses'              => 'Sedang Diperiksa',
            'Selesai'               => 'Selesai',
            'Perlu Ditinjau Manual' => 'Sedang Diperiksa',
            'Gagal'                 => 'Gagal Diproses',
            default                 => 'Sedang Diperiksa',
        };
    }

    /**
     * Format file yang dianggap video.
     */
    public static function formatVideo(): array
    {
        return ['video/mp4', 'video/quicktime'];
    }

    /**
     * Apakah dokumen ini berupa video (Indikator 20)?
     */
    public function adalahVideo(): bool
    {
        return in_array($this->mime_type, self::formatVideo());
    }
}
