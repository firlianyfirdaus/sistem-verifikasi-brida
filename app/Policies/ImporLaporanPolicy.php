<?php

namespace App\Policies;

use App\Models\Inovasi;
use App\Models\ImporLaporan;
use App\Models\User;

/**
 * Otorisasi alur impor laporan.
 * Syarat: peran Inovator, OPD pengguna = OPD inovasi (id_opd tidak boleh null),
 * dan laporan milik pengguna itu sendiri.
 */
class ImporLaporanPolicy
{
    /** Gate 'impor-inovasi': boleh mengimpor ke inovasi ini? */
    public function bagiInovasi(User $user, Inovasi $inovasi): bool
    {
        return $this->inovator($user) && $this->satuOpd($user, $inovasi);
    }

    /** Melihat/mengonfirmasi/memproses laporan ini. */
    public function view(User $user, ImporLaporan $impor): bool
    {
        return $this->inovator($user)
            && (int) $impor->id_pengguna === (int) $user->id
            && $impor->inovasi !== null
            && $this->satuOpd($user, $impor->inovasi);
    }

    /** Menghapus laporan ini. */
    public function delete(User $user, ImporLaporan $impor): bool
    {
        return $this->inovator($user)
            && $impor->inovasi !== null
            && $this->satuOpd($user, $impor->inovasi);
    }

    protected function inovator(User $user): bool
    {
        return $user->hasRole('Inovator');
    }

    protected function satuOpd(User $user, Inovasi $inovasi): bool
    {
        return $user->id_opd !== null
            && $inovasi->id_opd !== null
            && (int) $user->id_opd === (int) $inovasi->id_opd;
    }
}
