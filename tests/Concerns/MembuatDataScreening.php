<?php

namespace Tests\Concerns;

use App\Models\DokumenEviden;
use App\Models\Indikator;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Models\Opd;
use App\Models\Parameter;
use App\Models\User;
use Spatie\Permission\Models\Role;

/**
 * Pembuat data minimal untuk tes screening (inovasi, indikator, parameter, klaim, dokumen).
 */
trait MembuatDataScreening
{
    protected function buatInovasiScreening(string $nama = 'Genting (Agen Anti-Bullying)'): Inovasi
    {
        foreach (['Admin', 'Inovator', 'Verifikator'] as $peran) {
            Role::firstOrCreate(['name' => $peran]);
        }

        $opd = Opd::firstOrCreate(['nama_opd' => 'Dinas Pendidikan'], ['singkatan' => 'DISDIK']);
        $inovator = User::factory()->create(['id_opd' => $opd->id]);
        $inovator->assignRole('Inovator');

        return Inovasi::create([
            'nama_inovasi' => $nama,
            'tahapan' => 'Implementasi',
            'inisiator' => 'ASN',
            'jenis_inovasi' => 'Non Digital',
            'bentuk_inovasi' => 'Inovasi Pelayanan Publik',
            'rancang_bangun' => 'Rancang bangun',
            'tujuan' => 'Tujuan',
            'manfaat' => 'Manfaat',
            'hasil' => 'Hasil',
            'waktu_uji_coba' => '2025-07-15',
            'waktu_penerapan' => '2025-07-26',
            'id_pengguna' => $inovator->id,
            'opd_pengusul' => $opd->id,
            'id_opd' => $opd->id,
            'tahun_ukur' => 2026,
            'status' => 'Draft',
        ]);
    }

    /**
     * Indikator + tiga parameter (bintang 1-3). Kembalikan [indikator, [level => parameter]].
     */
    protected function buatIndikatorScreening(int $nomor, string $nama, int $bobot, bool $wajib = false): array
    {
        $indikator = Indikator::create([
            'nomor_urut' => $nomor,
            'nama' => $nama,
            'bobot' => $bobot,
            'tahun_berlaku' => 2026,
            'wajib' => $wajib,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $parameter = [];
        foreach ([1, 2, 3] as $level) {
            $parameter[$level] = Parameter::create([
                'id_indikator' => $indikator->id,
                'level_bintang' => $level,
                'kriteria_teks' => "Kriteria bintang {$level}",
                'tahun_berlaku' => 2026,
                'jenis_eviden' => 'dokumen',
                'jumlah_eviden_minimum' => 1,
            ]);
        }

        return [$indikator, $parameter];
    }

    protected function buatKlaimScreening(Inovasi $inovasi, Indikator $indikator, ?Parameter $parameter, string $status = 'Dalam Verifikasi'): KlaimIndikator
    {
        return KlaimIndikator::create([
            'id_inovasi' => $inovasi->id,
            'id_indikator' => $indikator->id,
            'id_parameter' => $parameter?->id,
            'status_klaim' => $status,
        ]);
    }

    protected function buatDokumenScreening(KlaimIndikator $klaim, string $path, string $mime = 'application/pdf', array $lain = []): DokumenEviden
    {
        return DokumenEviden::create(array_merge([
            'id_klaim' => $klaim->id,
            'nama_berkas' => basename($path),
            'path_penyimpanan' => $path,
            'mime_type' => $mime,
            'ukuran_byte' => 1000,
            'hash_sha256' => hash('sha256', $path.microtime()),
            'status_proses' => 'Menunggu Diproses',
            'waktu_unggah' => now(),
        ], $lain));
    }
}
