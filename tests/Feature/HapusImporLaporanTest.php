<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Inovasi;
use App\Models\Indikator;
use App\Models\ImporLaporan;
use App\Models\ImporBaris;
use App\Models\ImporBukti;
use App\Models\KlaimIndikator;
use App\Models\DokumenEviden;
use App\Models\Parameter;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use App\Models\Opd;

class HapusImporLaporanTest extends TestCase
{
    use RefreshDatabase;

    protected User $inovator;
    protected User $inovatorLain;
    protected Inovasi $inovasi;

    protected function setUp(): void
    {
        parent::setUp();
        
        $role = Role::firstOrCreate(['name' => 'Inovator']);
        $opd1 = Opd::create(['nama_opd' => 'OPD 1']);
        $opd2 = Opd::create(['nama_opd' => 'OPD 2']);
        
        $this->inovator = User::create(['name' => 'User 1', 'email' => 'u1@test.com', 'password' => bcrypt('password'), 'id_opd' => $opd1->id]);
        $this->inovator->assignRole($role);
        
        $this->inovatorLain = User::create(['name' => 'User 2', 'email' => 'u2@test.com', 'password' => bcrypt('password'), 'id_opd' => $opd2->id]);
        $this->inovatorLain->assignRole($role);
        
        $this->inovasi = Inovasi::create([
            'nama_inovasi' => 'Test',
            'id_pengguna' => $this->inovator->id,
            'id_opd' => $opd1->id,
            'opd_pengusul' => $opd1->id,
            'tahun_ukur' => 2024,
            'tahapan' => 'Implementasi'
        ]);
        
        Storage::fake('public');
        Storage::fake(config('impor_laporan.disk_laporan', 'local'));
    }

    protected function siapkanImporLaporan($status = 'selesai'): array
    {
        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi->id,
            'id_pengguna' => $this->inovator->id,
            'nama_berkas' => 'laporan.pdf',
            'status' => $status,
            'path_privat' => 'test/laporan.pdf',
            'hash_sha256' => 'testhash'
        ]);
        
        $indikator = Indikator::create(['nomor_urut' => 1, 'nama' => 'Test', 'bobot' => 1, 'tahun_berlaku' => 2024, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        $baris = ImporBaris::create([
            'id_impor' => $impor->id,
            'id_indikator_terpetakan' => $indikator->id,
            'nomor_baris' => 1,
            'dikonfirmasi' => true,
            'nama_indikator_laporan' => 'Test',
            'status_pemetaan' => 'otomatis'
        ]);
        
        $param = Parameter::create(['id_indikator' => $indikator->id, 'level_bintang' => 1, 'kriteria_teks' => 'test', 'tahun_berlaku' => 2024, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_parameter' => $param->id,
            'status_klaim' => 'Menunggu Eviden'
        ]);
        
        $bukti = ImporBukti::create([
            'id_impor_baris' => $baris->id,
            'label_bukti' => 'Bukti 1',
            'status_unduh' => $status === 'memproses' ? 'menunggu' : 'berhasil'
        ]);
        
        Storage::disk('public')->put('eviden/test.pdf', 'dummy content');
        
        $dokumen = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'id_impor_baris' => $baris->id,
            'id_impor' => $impor->id,
            'nama_berkas' => 'test.pdf',
            'path_penyimpanan' => 'eviden/test.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 10,
            'hash_sha256' => 'hash123',
            'sumber_eviden' => 'impor_laporan',
            'tahun_eviden' => 2024,
        ]);
        
        return [$impor, $baris, $bukti, $dokumen, $klaim];
    }

    public function test_pemilik_berhasil_menghapus_berkas_fisik_hilang()
    {
        [$impor, $baris, $bukti, $dokumen, $klaim] = $this->siapkanImporLaporan();
        
        $this->actingAs($this->inovator)
            ->delete(route('inovator.impor-laporan.destroy', $impor->id))
            ->assertRedirect(route('inovator.inovasi.show', $this->inovasi->id))
            ->assertSessionHas('success');
            
        $this->assertDatabaseMissing('impor_laporans', ['id' => $impor->id]);
        $this->assertDatabaseMissing('impor_barises', ['id' => $baris->id]);
        $this->assertDatabaseMissing('impor_buktis', ['id' => $bukti->id]);
        $this->assertDatabaseMissing('dokumen_evidens', ['id' => $dokumen->id]);
        
        $this->assertFalse(Storage::disk('public')->exists('eviden/test.pdf'));
    }
    
    public function test_user_lain_dapat_403()
    {
        [$impor] = $this->siapkanImporLaporan();
        
        $this->actingAs($this->inovatorLain)
            ->delete(route('inovator.impor-laporan.destroy', $impor->id))
            ->assertStatus(403);
            
        $this->assertDatabaseHas('impor_laporans', ['id' => $impor->id]);
    }
    
    public function test_impor_klaim_dikirim_ditolak()
    {
        [$impor, $baris, $bukti, $dokumen, $klaim] = $this->siapkanImporLaporan();
        
        $klaim->update(['status_klaim' => 'Dalam Verifikasi']);
        
        $this->actingAs($this->inovator)
            ->delete(route('inovator.impor-laporan.destroy', $impor->id))
            ->assertRedirect()
            ->assertSessionHas('error', 'Impor tidak dapat dihapus karena sebagian klaim sudah diproses verifikator.');
            
        $this->assertDatabaseHas('impor_laporans', ['id' => $impor->id]);
        $this->assertDatabaseHas('dokumen_evidens', ['id' => $dokumen->id]);
    }
    
    public function test_impor_sedang_diproses_dibatalkan_job_tidak_mengunduh()
    {
        [$impor, $baris, $bukti] = $this->siapkanImporLaporan('memproses');
        
        $this->actingAs($this->inovator)
            ->delete(route('inovator.impor-laporan.destroy', $impor->id))
            ->assertRedirect()
            ->assertSessionHas('success');
            
        $this->assertDatabaseHas('impor_laporans', ['id' => $impor->id, 'status' => 'dibatalkan']);
        $this->assertDatabaseHas('impor_buktis', ['id' => $bukti->id, 'status_unduh' => 'dibatalkan']);
    }
    
    public function test_alur_a_tidak_ikut_terhapus_fisik()
    {
        [$impor, $baris, $bukti, $dokumen, $klaim] = $this->siapkanImporLaporan();
        
        // Buat unggah manual (Alur A) yang mengarah ke path file yang sama
        $dokumenManual = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'id_impor_baris' => null, // ALUR A
            'id_impor' => null,
            'nama_berkas' => 'manual.pdf',
            'path_penyimpanan' => 'eviden/test.pdf', // file fisik sama
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 10,
            'hash_sha256' => 'hash123',
            'sumber_eviden' => 'unggah_manual',
            'tahun_eviden' => 2024,
        ]);
        
        $this->actingAs($this->inovator)
            ->delete(route('inovator.impor-laporan.destroy', $impor->id))
            ->assertRedirect();
            
        $this->assertDatabaseMissing('dokumen_evidens', ['id' => $dokumen->id]);
        $this->assertDatabaseHas('dokumen_evidens', ['id' => $dokumenManual->id]);
        
        // File fisik TIDAK boleh dihapus karena masih dipakai DokumenManual
        $this->assertTrue(Storage::disk('public')->exists('eviden/test.pdf'));
    }
    
    public function test_setelah_hapus_impor_ulang_tidak_duplikat()
    {
        [$impor, $baris, $bukti, $dokumen, $klaim] = $this->siapkanImporLaporan();
        
        $this->actingAs($this->inovator)
            ->delete(route('inovator.impor-laporan.destroy', $impor->id));
            
        // Pura-pura impor ulang dengan hash yang sama
        // Di UnduhBuktiLaporanJob, ia mencari DokumenEviden berdasarkan id_klaim dan hash_sha256
        $ada = DokumenEviden::where('id_klaim', $klaim->id)->where('hash_sha256', 'hash123')->first();
        $this->assertNull($ada, 'Dokumen lama seharusnya sudah hilang sehingga tidak dianggap duplikat');
    }
}
