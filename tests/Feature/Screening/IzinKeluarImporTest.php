<?php

namespace Tests\Feature\Screening;

use App\Models\DokumenEviden;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

/**
 * K-15: penanda boleh_keluar_lingkungan untuk dokumen hasil impor, dan alat diagnosis tabel.
 */
class IzinKeluarImporTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    public function test_default_dokumen_impor_boleh_diproses_ai(): void
    {
        $this->assertTrue(config('screening.dokumen_impor_boleh_keluar'));
    }

    public function test_perintah_izin_keluar_hanya_mengubah_dokumen_impor_dan_bisa_dikembalikan(): void
    {
        $inovasi = $this->buatInovasiScreening();
        [$indikator, $param] = $this->buatIndikatorScreening(1, 'Regulasi Inovasi Daerah', 3, true);
        $klaim = $this->buatKlaimScreening($inovasi, $indikator, $param[3]);
        $impor = $this->buatDokumenScreening($klaim, 'eviden/a.pdf', 'application/pdf', ['is_diimpor' => true, 'boleh_keluar_lingkungan' => false]);
        $manual = $this->buatDokumenScreening($klaim, 'eviden/b.pdf', 'application/pdf', ['is_diimpor' => false, 'boleh_keluar_lingkungan' => false]);

        $this->artisan('screening:izin-keluar', ['--nilai' => 'true', '--paksa' => true])->assertSuccessful();
        $this->assertTrue($impor->fresh()->boleh_keluar_lingkungan);
        $this->assertFalse($manual->fresh()->boleh_keluar_lingkungan, 'unggahan manual tidak boleh ikut berubah');

        $this->artisan('screening:izin-keluar', ['--nilai' => 'false', '--paksa' => true])->assertSuccessful();
        $this->assertFalse($impor->fresh()->boleh_keluar_lingkungan);
        $this->assertDatabaseHas('log_audits', ['aksi' => 'ubah_izin_keluar_impor']);
    }

    public function test_perintah_izin_keluar_menolak_nilai_tidak_jelas(): void
    {
        $this->artisan('screening:izin-keluar', ['--nilai' => 'mungkin'])->assertFailed();
    }

    public function test_debug_tabel_menolak_folder_keluaran_di_dalam_proyek(): void
    {
        $inovasi = $this->buatInovasiScreening();
        [$indikator, $param] = $this->buatIndikatorScreening(16, 'Kemanfaatan', 3, true);
        $dok = $this->buatDokumenScreening($this->buatKlaimScreening($inovasi, $indikator, $param[3]), 'eviden/c.pdf');

        $this->artisan('screening:debug-tabel', ['id_dokumen' => $dok->id, '--keluar' => base_path('storage/debug')])
            ->expectsOutputToContain('di LUAR folder proyek')
            ->assertFailed();
    }
}
