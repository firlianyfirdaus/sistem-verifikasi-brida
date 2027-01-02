<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inovasi extends Model
{
    /** Jenis inovasi seperti isian profil aplikasi IID (Kick Off 2026 hlm 17). */
    public const JENIS = ['Digital', 'Non Digital'];

    /** Rapikan tulisan jenis inovasi dari laporan ("Non Digital", "Nondigital", "DIGITAL") ke nilai baku. */
    public static function normalJenis(?string $teks): ?string
    {
        $t = strtolower(preg_replace('/[^a-z]/i', '', (string) $teks));

        return match (true) {
            $t === '' => null,
            str_starts_with($t, 'non') => 'Non Digital',
            str_starts_with($t, 'digital') => 'Digital',
            default => null,
        };
    }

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
        'jenis_inovasi',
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
     * Cek apakah semua indikator wajib sudah memiliki klaim berstatus Sesuai.
     * Pedoman BSKDN 2026: Regulasi (1), SDM (2), Kemanfaatan (16), Kecepatan (17), Video (20);
     * daftar dibaca dari kolom indikators.wajib.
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
