<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    protected $table = 'notifikasis';

    protected $fillable = [
        'id_pengguna',
        'id_klaim',
        'kanal',
        'isi',
        'sudah_dibaca',
        'status_kirim',
        'jumlah_percobaan',
        'waktu',
    ];

    protected $casts = [
        'sudah_dibaca' => 'boolean',
        'waktu' => 'datetime',
    ];

    /** Penerima notifikasi */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    /** Klaim terkait notifikasi ini (nullable) */
    public function klaim(): BelongsTo
    {
        return $this->belongsTo(KlaimIndikator::class, 'id_klaim');
    }
}
