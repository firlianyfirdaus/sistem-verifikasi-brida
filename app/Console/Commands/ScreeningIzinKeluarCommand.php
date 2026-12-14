<?php

namespace App\Console\Commands;

use App\Models\DokumenEviden;
use App\Models\LogAudit;
use Illuminate\Console\Command;

/**
 * K-15: atur penanda boleh_keluar_lingkungan untuk dokumen hasil impor yang SUDAH ada.
 *   php artisan screening:izin-keluar --nilai=true    (izinkan diproses AI setelah penyamaran)
 *   php artisan screening:izin-keluar --nilai=false   (kembalikan: tidak pernah dikirim ke AI)
 * Dokumen yang diunggah manual tidak diubah.
 */
class ScreeningIzinKeluarCommand extends Command
{
    protected $signature = 'screening:izin-keluar {--nilai= : true atau false} {--paksa : Tanpa konfirmasi}';

    protected $description = 'Ubah penanda boleh_keluar_lingkungan semua dokumen hasil impor laporan (K-15)';

    public function handle(): int
    {
        $nilai = filter_var($this->option('nilai'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($nilai === null) {
            $this->error('Isi --nilai=true atau --nilai=false');

            return self::FAILURE;
        }

        $kueri = DokumenEviden::where('is_diimpor', true)->where('boleh_keluar_lingkungan', '!=', $nilai);
        $jumlah = $kueri->count();
        if ($jumlah === 0) {
            $this->info('Tidak ada dokumen impor yang perlu diubah.');

            return self::SUCCESS;
        }

        $teks = $nilai ? 'BOLEH diproses AI (setelah penyamaran)' : 'TIDAK BOLEH dikirim ke AI';
        if (! $this->option('paksa') && ! $this->confirm("Ubah {$jumlah} dokumen impor menjadi {$teks}?")) {
            return self::FAILURE;
        }

        $kueri->update(['boleh_keluar_lingkungan' => $nilai]);
        LogAudit::catat('DokumenEviden', 0, 'ubah_izin_keluar_impor', null, null, null, ['nilai' => $nilai, 'jumlah' => $jumlah]);
        $this->info("{$jumlah} dokumen impor diubah: {$teks}.");

        return self::SUCCESS;
    }
}
