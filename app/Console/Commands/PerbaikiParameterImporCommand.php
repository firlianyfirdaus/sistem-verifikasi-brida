<?php

namespace App\Console\Commands;

use App\Models\ImporBaris;
use App\Models\KlaimIndikator;
use App\Models\LogAudit;
use App\Services\KlaimService;
use Illuminate\Console\Command;

/**
 * Mengisi bintang klaim (parameter) yang kosong pada klaim hasil impor laporan.
 * Terjadi pada indikator bervarian (mis. Kemanfaatan): dulu varian dicocokkan ke kolom
 * parameters.varian yang berisi daftar semua varian, sehingga parameter tidak pernah ketemu.
 */
class PerbaikiParameterImporCommand extends Command
{
    protected $signature = 'impor:perbaiki-parameter {--impor= : id impor laporan (kosong = semua)} {--coba : hanya tampilkan, tidak menyimpan}';

    protected $description = 'Isi bintang klaim yang kosong dari bintang terdeteksi di laporan impor';

    public function handle(): int
    {
        $baris = ImporBaris::query()
            ->whereNotNull('id_klaim')
            ->whereNotNull('bintang_terdeteksi')
            ->whereNotNull('id_indikator_terpetakan')
            ->when($this->option('impor'), fn ($q, $id) => $q->where('id_impor', $id))
            ->get();

        $tabel = [];
        foreach ($baris as $b) {
            $klaim = KlaimIndikator::find($b->id_klaim);
            if (! $klaim || $klaim->id_parameter) {
                continue;
            }
            $parameterId = KlaimService::parameterUntuk((int) $b->id_indikator_terpetakan, (int) $b->bintang_terdeteksi, $b->varian_terdeteksi);
            $tabel[] = [$klaim->id, $b->id_indikator_terpetakan, $b->bintang_terdeteksi, $b->varian_terdeteksi ?? '-', $parameterId ?? 'tidak ada'];
            if ($parameterId && ! $this->option('coba')) {
                $klaim->update([
                    'id_parameter' => $parameterId,
                    'varian_dipilih' => $klaim->varian_dipilih ?: $b->varian_terdeteksi,
                ]);
                LogAudit::catat('KlaimIndikator', $klaim->id, 'perbaiki_parameter_impor', null, null, null,
                    ['id_parameter' => $parameterId, 'bintang' => $b->bintang_terdeteksi]);
            }
        }

        if (! $tabel) {
            $this->info('Tidak ada klaim impor dengan bintang kosong.');

            return self::SUCCESS;
        }
        $this->table(['Klaim', 'Indikator', 'Bintang laporan', 'Varian', 'Parameter'], $tabel);
        $this->line($this->option('coba') ? 'Mode coba: tidak ada yang disimpan.' : 'Bintang klaim diisi. Jalankan screening:nilai untuk menghitung ulang.');

        return self::SUCCESS;
    }
}
