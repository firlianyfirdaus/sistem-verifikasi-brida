<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * LOG_AUDIT: Append-only — tidak ada update/delete pada model ini.
 * Gunakan LogAudit::catat() untuk mencatat aksi.
 */
class LogAudit extends Model
{
    // Tabel tidak punya updated_at (append-only)
    public $timestamps = false;

    protected $table = 'log_audits';

    protected $fillable = [
        'entitas',
        'id_entitas',
        'id_aktor',
        'aksi',
        'status_sebelum',
        'status_sesudah',
        'waktu',
        'metadata',
    ];

    protected $casts = [
        'waktu'    => 'datetime',
        'metadata' => 'array',
    ];

    /** Aktor (pengguna) yang melakukan aksi */
    public function aktor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_aktor');
    }

    /**
     * Helper statis untuk mencatat log audit.
     *
     * @param string      $entitas       Nama model, e.g. 'DokumenEviden'
     * @param int         $idEntitas     ID record
     * @param string      $aksi          e.g. 'unggah_dokumen', 'login'
     * @param int|null    $idAktor       ID pengguna (null = sistem)
     * @param string|null $statusSebelum Status sebelum aksi
     * @param string|null $statusSesudah Status sesudah aksi
     * @param array       $metadata      Data tambahan (IP, nama file, dll)
     */
    public static function catat(
        string $entitas,
        int $idEntitas,
        string $aksi,
        ?int $idAktor = null,
        ?string $statusSebelum = null,
        ?string $statusSesudah = null,
        array $metadata = []
    ): self {
        return self::create([
            'entitas'        => $entitas,
            'id_entitas'     => $idEntitas,
            'id_aktor'       => $idAktor,
            'aksi'           => $aksi,
            'status_sebelum' => $statusSebelum,
            'status_sesudah' => $statusSesudah,
            'waktu'          => now(),
            'metadata'       => $metadata,
        ]);
    }
}
