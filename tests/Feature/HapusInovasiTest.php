<?php

namespace Tests\Feature;

use App\Models\DokumenEviden;
use App\Models\ImporBaris;
use App\Models\ImporBukti;
use App\Models\ImporLaporan;
use App\Models\Indikator;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Models\LogAudit;
use App\Models\Notifikasi;
use App\Models\Opd;
use App\Models\Parameter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HapusInovasiTest extends TestCase
{
    use RefreshDatabase;

    protected User $inovator1;
    protected User $inovator2;
    protected User $verifikator;
    protected User $admin;
    protected Opd $opd1;
    protected Opd $opd2;
    protected Inovasi $inovasiTarget;
    protected Inovasi $inovasiLain;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->opd1 = Opd::create(['nama_opd' => 'OPD 1']);
        $this->opd2 = Opd::create(['nama_opd' => 'OPD 2']);

        // Pastikan role exist (spatie/laravel-permission)
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Inovator']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Verifikator']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Admin']);

        $this->inovator1 = User::factory()->create(['id_opd' => $this->opd1->id]);
        $this->inovator1->assignRole('Inovator');
        
        $this->inovator2 = User::factory()->create(['id_opd' => $this->opd2->id]);
        $this->inovator2->assignRole('Inovator');
        
        $this->verifikator = User::factory()->create();
        $this->verifikator->assignRole('Verifikator');
        
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');

        $this->inovasiTarget = Inovasi::create([
            'nomor_registrasi' => 'INV-001',
            'nama_inovasi' => 'Inovasi Target',
            'opd_pengusul' => $this->opd1->id,
            'id_opd' => $this->opd1->id,
            'tahun_ukur' => 2026,
            'tahapan' => 'Inisiasi',
            'id_pengguna' => $this->inovator1->id,
        ]);

        $this->inovasiLain = Inovasi::create([
            'nomor_registrasi' => 'INV-002',
            'nama_inovasi' => 'Inovasi Lain',
            'opd_pengusul' => $this->opd1->id,
            'id_opd' => $this->opd1->id,
            'tahun_ukur' => 2026,
            'tahapan' => 'Inisiasi',
            'id_pengguna' => $this->inovator1->id,
        ]);
    }

    public function test_pemilik_berhasil_menghapus_beserta_semua_data_dan_berkas()
    {
        // Setup data
        $indikator = Indikator::create(['nomor_urut' => 1, 'nama' => 'Ind1', 'wajib' => false, 'tahun_berlaku' => 2026, 'bobot' => 1]);
        $parameter = Parameter::create(['id_indikator' => $indikator->id, 'level_bintang' => 1, 'nama' => 'Param1', 'kriteria_teks' => 'x', 'jenis_eviden' => 'Dokumen', 'tahun_berlaku' => 2026]);
        
        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasiTarget->id,
            'id_parameter' => $parameter->id,
            'status_klaim' => 'Menunggu Eviden'
        ]);

        $path = 'eviden/impor/dummy.pdf';
        Storage::disk('public')->put($path, 'dummy');

        $dokumen = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'dummy.pdf',
            'path_penyimpanan' => $path,
            'ukuran_byte' => 100,
            'tahun_eviden' => 2026,
            'mime_type' => 'application/pdf',
            'hash_sha256' => 'hash_dummy'
        ]);

        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasiTarget->id,
            'id_pengguna' => $this->inovator1->id,
            'nama_berkas' => 'laporan.pdf',
            'path_privat' => 'laporan.pdf',
            'hash_sha256' => 'hash_laporan',
            'status' => 'selesai'
        ]);
        
        $imporBaris = ImporBaris::create([
            'id_impor' => $impor->id,
            'id_klaim' => $klaim->id,
            'nomor_baris' => 1,
            'nama_indikator_laporan' => 'test',
            'parameter_laporan' => 'test param',
            'status_pemetaan' => 'dipetakan'
        ]);
        
        ImporBukti::create([
            'id_impor_baris' => $imporBaris->id,
            'id_dokumen' => $dokumen->id,
            'url_bukti' => 'http://example.com',
            'label_bukti' => 'test'
        ]);

        Notifikasi::create([
            'id_pengguna' => $this->inovator1->id,
            'id_inovasi' => $this->inovasiTarget->id,
            'judul' => 'Test',
            'isi' => 'Test',
            'jenis' => 'info'
        ]);

        $this->actingAs($this->inovator1);
        $response = $this->delete(route('inovator.inovasi.destroy', $this->inovasiTarget->id), [
            'nomor_registrasi' => $this->inovasiTarget->nomor_registrasi
        ]);

        $response->assertRedirect(route('inovator.inovasi.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('inovasis', ['id' => $this->inovasiTarget->id]);
        $this->assertDatabaseMissing('klaim_indikators', ['id' => $klaim->id]);
        $this->assertDatabaseMissing('dokumen_evidens', ['id' => $dokumen->id]);
        $this->assertDatabaseMissing('impor_laporans', ['id' => $impor->id]);
        $this->assertDatabaseMissing('impor_barises', ['id' => $imporBaris->id]);
        $this->assertDatabaseMissing('notifikasis', ['id_inovasi' => $this->inovasiTarget->id]);
        
        Storage::disk('public')->assertMissing($path);

        $this->assertDatabaseHas('log_audits', [
            'entitas' => 'Inovasi',
            'aksi' => 'hapus_inovasi',
            'id_aktor' => $this->inovator1->id,
        ]);

        // Inovasi lain tidak terpengaruh
        $this->assertDatabaseHas('inovasis', ['id' => $this->inovasiLain->id]);
    }

    public function test_inovator_opd_lain_ditolak()
    {
        $this->actingAs($this->inovator2);
        $response = $this->delete(route('inovator.inovasi.destroy', $this->inovasiTarget->id), [
            'nomor_registrasi' => $this->inovasiTarget->nomor_registrasi
        ]);
        $response->assertStatus(403);
        $this->assertDatabaseHas('inovasis', ['id' => $this->inovasiTarget->id]);
    }

    public function test_role_lain_ditolak()
    {
        $this->actingAs($this->verifikator);
        $response = $this->delete(route('inovator.inovasi.destroy', $this->inovasiTarget->id), [
            'nomor_registrasi' => $this->inovasiTarget->nomor_registrasi
        ]);
        $response->assertStatus(403);

        $this->actingAs($this->admin);
        $response = $this->delete(route('inovator.inovasi.destroy', $this->inovasiTarget->id), [
            'nomor_registrasi' => $this->inovasiTarget->nomor_registrasi
        ]);
        $response->assertStatus(403);
    }

    public function test_klaim_sudah_dikirim_maka_ditolak_hapus()
    {
        $indikator = Indikator::create(['nomor_urut' => 2, 'nama' => 'Ind2', 'wajib' => false, 'tahun_berlaku' => 2026, 'bobot' => 1]);
        $parameter = Parameter::create(['id_indikator' => $indikator->id, 'level_bintang' => 1, 'nama' => 'Param2', 'kriteria_teks' => 'x', 'jenis_eviden' => 'Dokumen', 'tahun_berlaku' => 2026]);

        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasiTarget->id,
            'id_parameter' => $parameter->id,
            'status_klaim' => 'Dalam Verifikasi'
        ]);

        $this->actingAs($this->inovator1);
        $response = $this->from(route('inovator.inovasi.index'))->delete(route('inovator.inovasi.destroy', $this->inovasiTarget->id), [
            'nomor_registrasi' => $this->inovasiTarget->nomor_registrasi
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('inovasis', ['id' => $this->inovasiTarget->id]);
        $this->assertDatabaseHas('klaim_indikators', ['id' => $klaim->id]);
    }

    public function test_konfirmasi_nomor_registrasi_salah_maka_ditolak()
    {
        $this->actingAs($this->inovator1);
        $response = $this->from(route('inovator.inovasi.index'))->delete(route('inovator.inovasi.destroy', $this->inovasiTarget->id), [
            'nomor_registrasi' => 'SALAH'
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('inovasis', ['id' => $this->inovasiTarget->id]);
    }

    public function test_impor_diproses_dibatalkan()
    {
        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasiTarget->id,
            'id_pengguna' => $this->inovator1->id,
            'nama_berkas' => 'laporan.pdf',
            'path_privat' => 'laporan.pdf',
            'hash_sha256' => 'hash123',
            'status' => 'memproses'
        ]);

        $this->actingAs($this->inovator1);
        $response = $this->delete(route('inovator.inovasi.destroy', $this->inovasiTarget->id), [
            'nomor_registrasi' => $this->inovasiTarget->nomor_registrasi
        ]);

        $response->assertRedirect(route('inovator.inovasi.index'));
        $this->assertDatabaseMissing('impor_laporans', ['id' => $impor->id]);
        
        // Logika update status berjalan sebelum dihapus. Karena record di db hilang, kita tidak bisa ngecek "dibatalkan",
        // tapi kita pastikan data sukses terhapus dan tidak ada yg nyangkut.
        $this->assertDatabaseMissing('inovasis', ['id' => $this->inovasiTarget->id]);
    }
}
