<?php

namespace Tests\Feature;

use App\Models\Inovasi;
use App\Models\User;
use App\Models\Opd;
use App\Models\ImporLaporan;
use App\Models\ImporBaris;
use App\Models\ImporBukti;
use App\Models\KlaimIndikator;
use App\Models\DokumenEviden;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Jobs\UnduhBuktiLaporanJob;
use App\Services\UnduhAmanService;
use App\Services\KlaimService;
use Mockery;

class UnduhBuktiLaporanJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        \Spatie\Permission\Models\Role::create(['name' => 'Inovator']);
        
        $opd = Opd::create(['nama_opd' => 'OPD 1']);
        $user = User::create(['name' => 'User 1', 'email' => 'u1@test.com', 'password' => bcrypt('password'), 'id_opd' => $opd->id]);
        $user->assignRole('Inovator');
        
        $inovasi = Inovasi::create(['nama_inovasi' => 'Inovasi 1', 'id_pengguna' => $user->id, 'opd_pengusul' => $opd->id, 'id_opd' => $opd->id, 'tahun_ukur' => 2024, 'tahapan' => 'Implementasi']);
        
        $impor = ImporLaporan::create([
            'id_inovasi' => $inovasi->id,
            'id_pengguna' => $user->id,
            'nama_berkas' => 'test.pdf',
            'status' => 'selesai',
            'path_privat' => 'test/test.pdf',
            'hash_sha256' => 'testhash'
        ]);
        
        $this->baris = ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 1,
            'dikonfirmasi' => true,
            'nama_indikator_laporan' => 'Indikator Test',
            'status_pemetaan' => 'otomatis',
        ]);
        $indikator = \App\Models\Indikator::create(['nomor_urut' => 1, 'nama' => 'Indikator 1', 'bobot' => 2, 'tahun_berlaku' => 2024, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        $parameter = \App\Models\Parameter::create(['id_indikator' => $indikator->id, 'level_bintang' => 1, 'kriteria_teks' => 'test', 'tahun_berlaku' => 2024, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        
        $this->klaim = KlaimIndikator::create([
            'id_inovasi' => $inovasi->id,
            'id_parameter' => $parameter->id,
            'status_klaim' => 'Menunggu Eviden'
        ]);
        
        $this->baris->update(['id_klaim' => $this->klaim->id]);
        
        $this->bukti = ImporBukti::create([
            'id_impor_baris' => $this->baris->id,
            'label_bukti' => 'Label',
            'url_bukti' => 'https://indeks.inovasi.bskdn.kemendagri.go.id/file.pdf',
            'status_unduh' => 'menunggu'
        ]);
    }

    public function test_duplikat_tidak_disimpan()
    {
        // Setup existing document with same hash
        $hash = hash('sha256', '%PDF-1.4');
        DokumenEviden::create([
            'id_klaim' => $this->klaim->id,
            'nama_berkas' => 'existing.pdf',
            'path_penyimpanan' => 'path/existing.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 8,
            'hash_sha256' => $hash,
            'jumlah_halaman' => 1,
            'tahun_eviden' => 2024,
            'status_proses' => 'Menunggu Diproses',
            'waktu_unggah' => now(),
            'sumber_eviden' => 'unggah_manual'
        ]);
        
        $unduhServiceMock = Mockery::mock(UnduhAmanService::class);
        $unduhServiceMock->shouldReceive('ambil')->andReturn([
            'jenis' => 'ok',
            'pesan' => null,
            'isi' => '%PDF-1.4',
            'content_type' => 'application/pdf'
        ]);
        
        $klaimServiceMock = Mockery::mock(KlaimService::class);
        $klaimServiceMock->shouldReceive('cobaKirim')->never(); // Should not be called because it's duplicate
        $klaimServiceMock->shouldReceive('dapatkanAtauBuatDariBaris')->andReturn($this->klaim);

        $job = new UnduhBuktiLaporanJob($this->bukti->id);
        $job->handle($unduhServiceMock, $klaimServiceMock);

        $this->bukti->refresh();
        $this->assertEquals('duplikat', $this->bukti->status_unduh);
        
        // Assert only 1 document exists
        $this->assertDatabaseCount('dokumen_evidens', 1);
    }

    public function test_berkas_exe_berekstensi_pdf_ditolak()
    {
        $unduhServiceMock = Mockery::mock(UnduhAmanService::class);
        $unduhServiceMock->shouldReceive('ambil')->andReturn([
            'jenis' => 'ok',
            'pesan' => null,
            'isi' => 'MZ... is an executable',
            'content_type' => 'application/pdf'
        ]);
        
        $klaimServiceMock = Mockery::mock(KlaimService::class);
        $klaimServiceMock->shouldReceive('dapatkanAtauBuatDariBaris')->andReturn($this->klaim);

        $job = new UnduhBuktiLaporanJob($this->bukti->id);
        $job->handle($unduhServiceMock, $klaimServiceMock);

        $this->bukti->refresh();
        $this->assertEquals('ditolak', $this->bukti->status_unduh);
        $this->assertStringContainsString('magic bytes tidak cocok', $this->bukti->pesan);
        $this->assertDatabaseCount('dokumen_evidens', 0);
    }

    public function test_tautan_youtube_disimpan_sebagai_tautan_saja()
    {
        $this->bukti->update(['url_bukti' => 'https://www.youtube.com/watch?v=123']);
        
        $unduhServiceMock = Mockery::mock(UnduhAmanService::class);
        $unduhServiceMock->shouldReceive('ambil')->never(); // Should not even try to download
        
        $klaimServiceMock = Mockery::mock(KlaimService::class);
        $klaimServiceMock->shouldReceive('dapatkanAtauBuatDariBaris')->andReturn($this->klaim);
        $klaimServiceMock->shouldReceive('cobaKirim')->never(); // Sesuai aturan baru: klaim hasil impor tidak otomatis terkirim

        $job = new UnduhBuktiLaporanJob($this->bukti->id);
        $job->handle($unduhServiceMock, $klaimServiceMock);

        $this->bukti->refresh();
        $this->assertEquals('tautan_saja', $this->bukti->status_unduh);
        
        $dokumen = DokumenEviden::first();
        $this->assertNotNull($dokumen);
        $this->assertEquals('link', $dokumen->mime_type);
        $this->assertEquals('https://www.youtube.com/watch?v=123', $dokumen->path_penyimpanan);
    }

    public function test_satu_tautan_gagal_tidak_menghentikan_lainnya()
    {
        // This is proven by the Job architecture (each link is a separate Job), 
        // but we can simulate a Job throwing exception and being caught.
        $unduhServiceMock = Mockery::mock(UnduhAmanService::class);
        $unduhServiceMock->shouldReceive('ambil')->andThrow(new \Exception('Network error'));
        
        $klaimServiceMock = Mockery::mock(KlaimService::class);
        $klaimServiceMock->shouldReceive('dapatkanAtauBuatDariBaris')->andReturn($this->klaim);

        $job = new UnduhBuktiLaporanJob($this->bukti->id);
        $job->handle($unduhServiceMock, $klaimServiceMock);

        $this->bukti->refresh();
        $this->assertEquals('gagal', $this->bukti->status_unduh);
        $this->assertStringContainsString('Network error', $this->bukti->pesan);
        // Script did not crash.
    }

    public function test_lempar_exception_bila_gagal_sementara_agar_masuk_retry()
    {
        $unduhServiceMock = Mockery::mock(UnduhAmanService::class);
        $unduhServiceMock->shouldReceive('ambil')->andReturn([
            'jenis' => 'gagal_sementara',
            'pesan' => 'Koneksi gagal/timeout: cURL error 28',
            'isi' => null,
            'content_type' => null
        ]);
        
        $klaimServiceMock = Mockery::mock(KlaimService::class);
        $klaimServiceMock->shouldReceive('dapatkanAtauBuatDariBaris')->andReturn($this->klaim);

        $job = new UnduhBuktiLaporanJob($this->bukti->id);
        
        $this->expectException(\App\Exceptions\GagalSementaraException::class);
        $this->expectExceptionMessage('Koneksi gagal/timeout: cURL error 28');
        
        // Memanggil handle akan melempar exception sehingga Job diulang oleh queue worker
        $job->handle($unduhServiceMock, $klaimServiceMock);
    }

    public function test_respons_403_atau_halaman_login_menghasilkan_perlu_login()
    {
        $unduhServiceMock = Mockery::mock(UnduhAmanService::class);
        $unduhServiceMock->shouldReceive('ambil')->andReturn([
            'jenis' => 'perlu_login',
            'pesan' => 'Halaman terdeteksi sebagai form login',
            'isi' => '',
            'content_type' => 'text/html'
        ]);
        
        $klaimServiceMock = Mockery::mock(KlaimService::class);
        $klaimServiceMock->shouldReceive('dapatkanAtauBuatDariBaris')->andReturn($this->klaim);

        $job = new UnduhBuktiLaporanJob($this->bukti->id);
        $job->handle($unduhServiceMock, $klaimServiceMock);

        $this->bukti->refresh();
        $this->assertEquals('perlu_login', $this->bukti->status_unduh);
    }

    public function test_tautan_google_drive_disimpan_sebagai_tautan()
    {
        $this->bukti->update(['url_bukti' => 'https://drive.google.com/file/d/123/view']);
        
        $unduhServiceMock = Mockery::mock(UnduhAmanService::class);
        $unduhServiceMock->shouldReceive('ambil')->never();
        
        $klaimServiceMock = Mockery::mock(KlaimService::class);
        $klaimServiceMock->shouldReceive('dapatkanAtauBuatDariBaris')->andReturn($this->klaim);
        $klaimServiceMock->shouldReceive('cobaKirim')->never(); // Sesuai aturan baru: klaim hasil impor tidak otomatis terkirim

        $job = new UnduhBuktiLaporanJob($this->bukti->id);
        $job->handle($unduhServiceMock, $klaimServiceMock);

        $this->bukti->refresh();
        $this->assertEquals('tautan_saja', $this->bukti->status_unduh);
        
        $dokumen = DokumenEviden::first();
        $this->assertEquals('link', $dokumen->mime_type);
        $this->assertEquals('https://drive.google.com/file/d/123/view', $dokumen->path_penyimpanan);
    }
}
