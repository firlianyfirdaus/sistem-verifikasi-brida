<?php

namespace Tests\Feature;

use App\Models\ImporBaris;
use App\Models\ImporLaporan;
use App\Models\Indikator;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Models\Opd;
use App\Models\Parameter;
use App\Models\User;
use Database\Seeders\IndikatorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Klaim pelaksana Genting: rumusan bintang 3 BSKDN 2026 dulu terbaca bintang 2 saat impor. */
class DeteksiUlangKlaimImporTest extends TestCase
{
    use RefreshDatabase;

    protected Inovasi $inovasi;
    protected ImporLaporan $impor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(IndikatorSeeder::class);
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan Kota Makassar', 'singkatan' => 'DISDIK']);
        $user = User::factory()->create(['id_opd' => $opd->id]);
        $this->inovasi = Inovasi::create(['nama_inovasi' => 'Inovasi Uji', 'id_pengguna' => $user->id, 'opd_pengusul' => $opd->id, 'id_opd' => $opd->id, 'tahun_ukur' => 2026, 'tahapan' => 'Implementasi']);
        $this->impor = ImporLaporan::create(['id_inovasi' => $this->inovasi->id, 'id_pengguna' => $user->id, 'nama_berkas' => 'laporan.pdf', 'status' => 'selesai', 'path_privat' => 'x.pdf', 'hash_sha256' => 'abc']);
    }

    protected function klaim(int $nomor, int $bintang, string $informasi, string $status = 'Dalam Verifikasi'): KlaimIndikator
    {
        $indikator = Indikator::where('nomor_urut', $nomor)->first();
        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $indikator->id,
            'id_parameter' => Parameter::where('id_indikator', $indikator->id)->where('level_bintang', $bintang)->value('id'),
            'status_klaim' => $status,
        ]);
        ImporBaris::create(['id_impor' => $this->impor->id, 'nomor_baris' => $nomor, 'nama_indikator_laporan' => $indikator->nama, 'teks_informasi' => $informasi,
            'id_indikator_terpetakan' => $indikator->id, 'bintang_terdeteksi' => $bintang, 'status_pemetaan' => 'otomatis', 'dikonfirmasi' => true, 'id_klaim' => $klaim->id]);

        return $klaim;
    }

    public function test_tanpa_terapkan_hanya_menampilkan_lalu_terapkan_memperbarui_klaim(): void
    {
        $klaim = $this->klaim(7, 2, 'Ada pelaksana dan ditetapkan dengan SK/Surat Penugasan/Surat Perintah Kepala Daerah dan/atau SK Kepala Perangkat Daerah atas nama Kepala Daerah');
        $this->klaim(6, 3, 'Inovasi melibatkan 5 Aktor atau lebih');

        $this->artisan('impor:deteksi-ulang', ['--inovasi' => $this->inovasi->id])
            ->expectsOutputToContain('akan diperbarui')
            ->expectsOutputToContain('Mode lihat')
            ->assertSuccessful();
        $this->assertSame(2, $klaim->fresh()->parameter->level_bintang);

        $this->artisan('impor:deteksi-ulang', ['--inovasi' => $this->inovasi->id, '--terapkan' => true])->assertSuccessful();
        $this->assertSame(3, $klaim->fresh()->parameter->level_bintang);

        $this->artisan('impor:deteksi-ulang', ['--inovasi' => $this->inovasi->id])
            ->expectsOutputToContain('sudah sama')
            ->assertSuccessful();
    }

    public function test_klaim_yang_sudah_diputuskan_tidak_diubah(): void
    {
        $klaim = $this->klaim(7, 2, 'Ada pelaksana dan ditetapkan dengan SK/Surat Penugasan/Surat Perintah Kepala Daerah dan/atau SK Kepala Perangkat Daerah atas nama Kepala Daerah', 'Sesuai');

        $this->artisan('impor:deteksi-ulang', ['--inovasi' => $this->inovasi->id, '--terapkan' => true])
            ->expectsOutputToContain('sudah diputuskan verifikator')
            ->assertSuccessful();
        $this->assertSame(2, $klaim->fresh()->parameter->level_bintang);
    }
}
