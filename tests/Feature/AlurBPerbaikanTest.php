<?php

namespace Tests\Feature;

use App\Models\Inovasi;
use App\Models\User;
use App\Models\Opd;
use App\Models\Indikator;
use App\Models\Parameter;
use App\Models\ImporLaporan;
use App\Models\ImporBaris;
use App\Models\ImporBukti;
use App\Models\KlaimIndikator;
use App\Models\DokumenEviden;
use App\Services\KlaimService;
use App\Services\UnduhAmanService;
use App\Jobs\UnduhBuktiLaporanJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Mockery;

class AlurBPerbaikanTest extends TestCase
{
    use RefreshDatabase;

    protected User $inovator;
    protected User $verifikator;
    protected Opd $opd;
    protected Inovasi $inovasi;
    protected Indikator $indikator;
    protected Parameter $paramBintang1;
    protected Parameter $paramBintang3;

    protected function setUp(): void
    {
        parent::setUp();

        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Inovator']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Verifikator']);

        $this->opd = Opd::create(['nama_opd' => 'Bappeda Kota']);

        $this->inovator = User::create([
            'name' => 'Inovator Test',
            'email' => 'inovator@test.com',
            'password' => bcrypt('password'),
            'id_opd' => $this->opd->id,
        ]);
        $this->inovator->assignRole('Inovator');

        $this->verifikator = User::create([
            'name' => 'Verifikator Test',
            'email' => 'verifikator@test.com',
            'password' => bcrypt('password'),
            'id_opd' => $this->opd->id,
        ]);
        $this->verifikator->assignRole('Verifikator');

        $this->inovasi = Inovasi::create([
            'nama_inovasi' => 'Inovasi Genting Makassar',
            'id_pengguna' => $this->inovator->id,
            'opd_pengusul' => $this->opd->id,
            'id_opd' => $this->opd->id,
            'tahun_ukur' => 2026,
            'tahapan' => 'Implementasi',
        ]);

        $this->indikator = Indikator::create([
            'nomor_urut' => 1,
            'nama' => 'Regulasi Inovasi Daerah',
            'bobot' => 3,
            'tahun_berlaku' => 2026,
            'wajib' => true,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $this->paramBintang1 = Parameter::create([
            'id_indikator' => $this->indikator->id,
            'level_bintang' => 1,
            'kriteria_teks' => 'SK Kepala OPD',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [['kode' => 'regulasi', 'label' => 'Perda/SK', 'format' => ['pdf'], 'min' => 1]],
        ]);

        $this->paramBintang3 = Parameter::create([
            'id_indikator' => $this->indikator->id,
            'level_bintang' => 3,
            'kriteria_teks' => 'Peraturan Daerah',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [
                ['kode' => 'slot_perda', 'label' => 'Salinan Perda', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'slot_tambahan', 'label' => 'Dokumen Penunjang', 'format' => ['pdf'], 'min' => 0],
            ],
        ]);
    }

    public function test_klaim_hasil_impor_berstatus_draft_dan_tidak_otomatis_terkirim()
    {
        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi->id,
            'id_pengguna' => $this->inovator->id,
            'nama_berkas' => 'laporan_genting.pdf',
            'status' => 'memproses',
            'path_privat' => 'test.pdf',
            'hash_sha256' => 'abc123hash',
        ]);

        $baris = ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 1,
            'id_indikator_terpetakan' => $this->indikator->id,
            'bintang_terdeteksi' => 3,
            'dikonfirmasi' => true,
            'nama_indikator_laporan' => 'Regulasi Inovasi Daerah',
            'status_pemetaan' => 'otomatis',
        ]);

        $bukti = ImporBukti::create([
            'id_impor_baris' => $baris->id,
            'label_bukti' => 'Salinan Perda',
            'url_bukti' => 'https://indeks.inovasi.bskdn.kemendagri.go.id/perda.pdf',
            'status_unduh' => 'menunggu',
        ]);

        $klaimService = app(KlaimService::class);
        $klaim = $klaimService->dapatkanAtauBuatDariBaris($baris);

        $this->assertNotNull($klaim);
        $this->assertEquals('Menunggu Eviden', $klaim->status_klaim);
        $this->assertEquals(3, $klaim->parameter->level_bintang);

        // Simulasi unduhan bukti via job
        $unduhMock = Mockery::mock(UnduhAmanService::class);
        $unduhMock->shouldReceive('ambil')->andReturn([
            'jenis' => 'ok',
            'pesan' => null,
            'isi' => '%PDF-1.4 sample content',
            'content_type' => 'application/pdf',
        ]);

        $job = new UnduhBuktiLaporanJob($bukti->id);
        $job->handle($unduhMock, $klaimService);

        $klaim->refresh();
        // Sesuai perbaikan Alur B: klaim TIDAK boleh otomatis terkirim
        $this->assertEquals('Menunggu Eviden', $klaim->status_klaim);
        $this->assertTrue($klaim->isSiapKirim());
    }

    public function test_klaim_tanpa_bintang_tidak_dapat_dikirim_dan_tampilkan_alasan()
    {
        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi->id,
            'id_pengguna' => $this->inovator->id,
            'nama_berkas' => 'laporan_genting.pdf',
            'status' => 'memproses',
            'path_privat' => 'test.pdf',
            'hash_sha256' => 'abc456hash',
        ]);

        // Baris tanpa bintang terdeteksi (deteksi gagal atau ragu)
        $baris = ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 15,
            'id_indikator_terpetakan' => $this->indikator->id,
            'bintang_terdeteksi' => null, // Bintang belum ditentukan
            'dikonfirmasi' => true,
            'nama_indikator_laporan' => 'Regulasi Inovasi Daerah',
            'status_pemetaan' => 'perlu_konfirmasi',
        ]);

        $klaimService = app(KlaimService::class);
        $klaim = $klaimService->dapatkanAtauBuatDariBaris($baris);

        $this->assertNotNull($klaim);
        $this->assertNull($klaim->id_parameter);
        $this->assertFalse($klaim->isBintangDipilih());
        $this->assertFalse($klaim->isSiapKirim());
        $this->assertEquals('Bintang belum dipilih', $klaim->alasanTidakBisaKirim());

        // Inovator mencoba mengirim klaim yang belum memiliki bintang
        $response = $this->actingAs($this->inovator)->post(route('inovator.klaim.kirim', $klaim->id));
        $response->assertSessionHas('error');

        $klaim->refresh();
        $this->assertEquals('Menunggu Eviden', $klaim->status_klaim);
    }

    public function test_verifikator_hanya_melihat_klaim_yang_sudah_dikirim()
    {
        // Klaim draft (Menunggu Eviden)
        $klaimDraft = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => $this->paramBintang3->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        // Verifikator mengakses antrean verifikasi
        $response = $this->actingAs($this->verifikator)->get(route('verifikator.klaim.index'));
        $response->assertStatus(200);
        $response->assertDontSee($this->inovasi->nama_inovasi);

        // Setelah inovator mengirim klaim
        $klaimDraft->update(['status_klaim' => 'Dalam Verifikasi']);

        $responseAfter = $this->actingAs($this->verifikator)->get(route('verifikator.klaim.index'));
        $responseAfter->assertStatus(200);
        $responseAfter->assertSee($this->inovasi->nama_inovasi);
    }

    public function test_inovator_dapat_mengirim_klaim_tunggal_dan_kirim_semua_yang_siap()
    {
        // 1. Klaim yang siap dikirim (ada bintang & dokumen eviden)
        $klaim1 = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => $this->paramBintang3->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        DokumenEviden::create([
            'id_klaim' => $klaim1->id,
            'nama_berkas' => 'perda.pdf',
            'path_penyimpanan' => 'eviden/perda.pdf',
            'mime_type' => 'pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash1',
            'status_proses' => 'Menunggu Diproses',
            'waktu_unggah' => now(),
            'slot' => 'slot_perda',
        ]);

        $this->assertTrue($klaim1->isSiapKirim());

        // Kirim klaim tunggal
        $resSingle = $this->actingAs($this->inovator)->post(route('inovator.klaim.kirim', $klaim1->id));
        $resSingle->assertSessionHas('success');

        $klaim1->refresh();
        $this->assertEquals('Dalam Verifikasi', $klaim1->status_klaim);

        // 2. Buat indikator kedua dan tes kirim massal ("Kirim semua yang siap")
        $ind2 = Indikator::create([
            'nomor_urut' => 2,
            'nama' => 'SDM',
            'bobot' => 2,
            'tahun_berlaku' => 2026,
            'wajib' => false,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);
        $param2 = Parameter::create([
            'id_indikator' => $ind2->id,
            'level_bintang' => 3,
            'kriteria_teks' => 'Lebih dari 30',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
        ]);

        $klaim2 = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $ind2->id,
            'id_parameter' => $param2->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        DokumenEviden::create([
            'id_klaim' => $klaim2->id,
            'nama_berkas' => 'sk_sdm.pdf',
            'path_penyimpanan' => 'eviden/sdm.pdf',
            'mime_type' => 'pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash2',
            'status_proses' => 'Menunggu Diproses',
            'waktu_unggah' => now(),
        ]);

        $this->assertTrue($klaim2->isSiapKirim());

        $resBulk = $this->actingAs($this->inovator)->post(route('inovator.inovasi.kirim-semua-klaim', $this->inovasi->id));
        $resBulk->assertSessionHas('success');

        $klaim2->refresh();
        $this->assertEquals('Dalam Verifikasi', $klaim2->status_klaim);
    }

    public function test_berkas_impor_mengisi_slot_eviden_dan_dapat_dipindahkan_inovator()
    {
        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => $this->paramBintang3->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        $dokumen = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'berkas_dukung.pdf',
            'path_penyimpanan' => 'eviden/berkas.pdf',
            'mime_type' => 'pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_slot_test',
            'status_proses' => 'Menunggu Diproses',
            'waktu_unggah' => now(),
            'slot' => 'slot_perda',
            'is_diimpor' => true,
        ]);

        $this->assertEquals('slot_perda', $dokumen->slot);

        // Inovator memindahkan slot
        $res = $this->actingAs($this->inovator)->post(route('inovator.klaim.pindah-slot', $klaim->id), [
            'id_dokumen' => $dokumen->id,
            'slot_tujuan' => 'slot_tambahan',
        ]);

        $res->assertSessionHas('success');

        $dokumen->refresh();
        $this->assertEquals('slot_tambahan', $dokumen->slot);
    }

    public function test_is_diimpor_dan_id_impor_baris_terisi_saat_berkas_diimpor()
    {
        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi->id,
            'id_pengguna' => $this->inovator->id,
            'nama_berkas' => 'laporan.pdf',
            'status' => 'memproses',
            'path_privat' => 'test.pdf',
            'hash_sha256' => 'hash789',
        ]);

        $baris = ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 1,
            'id_indikator_terpetakan' => $this->indikator->id,
            'bintang_terdeteksi' => 3,
            'dikonfirmasi' => true,
            'nama_indikator_laporan' => 'Regulasi',
            'status_pemetaan' => 'otomatis',
        ]);

        $bukti = ImporBukti::create([
            'id_impor_baris' => $baris->id,
            'label_bukti' => 'Salinan Perda',
            'url_bukti' => 'https://indeks.inovasi.bskdn.kemendagri.go.id/file.pdf',
            'status_unduh' => 'menunggu',
        ]);

        $klaimService = app(KlaimService::class);
        $klaim = $klaimService->dapatkanAtauBuatDariBaris($baris);

        $unduhMock = Mockery::mock(UnduhAmanService::class);
        $unduhMock->shouldReceive('ambil')->andReturn([
            'jenis' => 'ok',
            'pesan' => null,
            'isi' => '%PDF-1.4 file test',
            'content_type' => 'application/pdf',
        ]);

        $job = new UnduhBuktiLaporanJob($bukti->id);
        $job->handle($unduhMock, $klaimService);

        $dok = DokumenEviden::where('id_klaim', $klaim->id)->first();
        $this->assertNotNull($dok);
        $this->assertTrue($dok->is_diimpor);
        $this->assertEquals($baris->id, $dok->id_impor_baris);
        $this->assertEquals('slot_perda', $dok->slot);
    }

    public function test_satu_definisi_terisi_pada_klaim_indikator()
    {
        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => null, // belum dipilih bintangnya
            'status_klaim' => 'Menunggu Eviden',
        ]);

        // Belum pilih bintang -> tidak terisi
        $this->assertFalse($klaim->isTerisi());

        // Set bintang tapi belum ada eviden dan belum dikirim -> tidak terisi
        $klaim->update(['id_parameter' => $this->paramBintang3->id]);
        $this->assertFalse($klaim->isTerisi());

        // Unggah satu dokumen eviden -> terisi
        $dok = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'perda.pdf',
            'path_penyimpanan' => 'eviden/perda.pdf',
            'mime_type' => 'pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_terisi',
            'status_proses' => 'Menunggu Diproses',
            'waktu_unggah' => now(),
        ]);
        $klaim->refresh();
        $this->assertTrue($klaim->isTerisi());
    }
}
