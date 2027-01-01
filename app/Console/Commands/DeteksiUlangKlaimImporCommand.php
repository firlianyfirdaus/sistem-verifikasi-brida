<?php

namespace App\Console\Commands;

use App\Models\ImporBaris;
use App\Models\KlaimIndikator;
use App\Models\LogAudit;
use App\Services\DeteksiBintangService;
use App\Services\KlaimService;
use Illuminate\Console\Command;

/**
 * Membaca ulang bintang klaim dari teks "Informasi" laporan yang sudah diimpor, memakai
 * deteksi rumusan BSKDN 2026. Dipakai setelah aturan deteksi berubah (mis. rumusan pelaksana
 * bintang 3 dulu terbaca bintang 2). Klaim yang sudah diputuskan verifikator tidak diubah.
 */
class DeteksiUlangKlaimImporCommand extends Command
{
    protected $signature = 'impor:deteksi-ulang {--inovasi= : id inovasi} {--terapkan : simpan perubahan (tanpa ini hanya menampilkan)}';

    protected $description = 'Bandingkan bintang klaim hasil impor dengan deteksi rumusan BSKDN 2026, lalu perbarui bila diminta';

    public function handle(DeteksiBintangService $deteksi): int
    {
        if (! $this->option('inovasi')) {
            $this->error('Isi --inovasi=ID.');

            return self::INVALID;
        }

        $baris = ImporBaris::query()
            ->with(['impor.inovasi'])
            ->whereNotNull('id_klaim')
            ->whereNotNull('id_indikator_terpetakan')
            ->whereHas('impor', fn ($q) => $q->where('id_inovasi', $this->option('inovasi')))
            ->orderByDesc('id')
            ->get()
            ->unique('id_klaim');

        $tabel = [];
        $diubah = 0;
        foreach ($baris as $b) {
            $klaim = KlaimIndikator::with('parameter', 'indikator')->find($b->id_klaim);
            if (! $klaim || ! $klaim->indikator) {
                continue;
            }
            $nomor = (int) $klaim->indikator->nomor_urut;
            $tahun = (int) ($b->impor->inovasi->tahun_ukur ?? 0) ?: null;
            $hasil = $deteksi->deteksi((string) $b->teks_informasi, $nomor, $tahun);
            $baru = $hasil['status'] === 'otomatis' ? $hasil['bintang'] : null;
            $lama = $klaim->parameter?->level_bintang;
            if ($baru === null || (int) $baru === (int) $lama) {
                continue;
            }

            $diputuskan = in_array($klaim->status_klaim, ['Sesuai', 'Tidak Sesuai'], true);
            $ket = $diputuskan ? 'dilewati: sudah diputuskan verifikator' : ($this->option('terapkan') ? 'diperbarui' : 'akan diperbarui');
            $tabel[] = [$klaim->id, $nomor, $lama ?? '-', $baru, $klaim->status_klaim, $ket];

            if ($diputuskan || ! $this->option('terapkan')) {
                continue;
            }
            $parameterId = KlaimService::parameterUntuk($klaim->id_indikator, (int) $baru, $klaim->varian_dipilih ?: $b->varian_terdeteksi);
            if (! $parameterId) {
                continue;
            }
            $klaim->update(['id_parameter' => $parameterId]);
            $b->update(['bintang_terdeteksi' => $baru]);
            LogAudit::catat('KlaimIndikator', $klaim->id, 'deteksi_ulang_impor', null, null, null,
                ['bintang_lama' => $lama, 'bintang_baru' => $baru]);
            $diubah++;
        }

        if (! $tabel) {
            $this->info('Semua bintang klaim impor sudah sama dengan deteksi BSKDN 2026.');

            return self::SUCCESS;
        }
        $this->table(['Klaim', 'Indikator', 'Bintang klaim', 'Deteksi 2026', 'Status klaim', 'Keterangan'], $tabel);
        $this->line($this->option('terapkan')
            ? "{$diubah} klaim diperbarui. Jalankan screening:nilai --inovasi={$this->option('inovasi')} untuk menghitung ulang."
            : 'Mode lihat: tidak ada yang disimpan. Tambahkan --terapkan untuk menyimpan.');

        return self::SUCCESS;
    }
}
