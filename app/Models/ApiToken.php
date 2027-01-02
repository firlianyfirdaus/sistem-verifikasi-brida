<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Token API baca-saja untuk sistem mitra (SRS UC-13). Hanya hash yang disimpan.
 */
class ApiToken extends Model
{
    protected $fillable = ['nama', 'token_hash', 'awalan', 'cakupan', 'berlaku_sampai', 'dicabut_pada', 'terakhir_dipakai', 'dibuat_oleh'];

    protected $casts = [
        'berlaku_sampai' => 'datetime',
        'dicabut_pada' => 'datetime',
        'terakhir_dipakai' => 'datetime',
    ];

    protected $hidden = ['token_hash'];

    /** Terbitkan token baru; kembalikan [model, teks token] (teks hanya ada saat ini). */
    public static function terbitkan(string $nama, ?int $hariBerlaku, ?int $idPembuat): array
    {
        $teks = 'svb_'.Str::random(40);
        $token = self::create([
            'nama' => $nama,
            'token_hash' => hash('sha256', $teks),
            'awalan' => substr($teks, 0, 10),
            'cakupan' => 'baca',
            'berlaku_sampai' => $hariBerlaku ? now()->addDays($hariBerlaku) : null,
            'dibuat_oleh' => $idPembuat,
        ]);

        return [$token, $teks];
    }

    public static function cari(?string $teks): ?self
    {
        return $teks ? self::where('token_hash', hash('sha256', $teks))->first() : null;
    }

    /** null bila sah; selain itu kode alasan penolakan. */
    public function alasanTidakSah(): ?string
    {
        return match (true) {
            $this->dicabut_pada !== null => 'token_dicabut',
            $this->berlaku_sampai !== null && $this->berlaku_sampai->isPast() => 'token_kedaluwarsa',
            default => null,
        };
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
