<?php

namespace Tests\Feature;

use App\Models\DokumenEviden;
use App\Models\ImporBaris;
use App\Models\ImporBukti;
use App\Models\ImporLaporan;
use App\Models\Indikator;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Models\Opd;
use App\Models\Parameter;
use App\Models\User;
use App\Services\SlotEvidenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PerbaikiSlotImporTest extends TestCase
{
    use RefreshDatabase;

    protected User $inovator;
    protected User $verifikator;
    protected Opd $opd;
    protected Inovasi $inovasi;
    protected Indikator $indikator;
    protected Parameter $paramBintang3;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Inovator']);
        Role::firstOrCreate(['name' => 'Verifikator']);

        $this->opd = Opd::create([
            'nama_opd' => 'Dinas Pendidikan Kota Makassar',
            'singkatan' => 'DISDIK',
        ]);

        $this->inovator = User::factory()->create([
            'name' => 'Inovator Uji',
            'email' => 'inovator@uji.com',
            'id_opd' => $this->opd->id,
        ]);
        $this->inovator->assignRole('Inovator');

        $this->verifikator = User::factory()->create([
            'name' => 'Verifikator Uji',
            'email' => 'verifikator@uji.com',
            'id_opd' => $this->opd->id,
        ]);
        $this->verifikator->assignRole('Verifikator');

        $this->inovasi = Inovasi::create([
            'nama_inovasi' => 'Inovasi Uji Alur B',
            'tahapan' => 'Implementasi',
            'inisiator' => 'OPD',
            'jenis_inovasi' => 'Digital',
            'bentuk_inovasi' => 'Inovasi Pelayanan Publik',
            'rancang_bangun' => 'Rancang bangun inovasi',
            'tujuan' => 'Tujuan',
            'manfaat' => 'Manfaat',
            'hasil' => 'Hasil',
            'waktu_uji_coba' => '2025-01-01',
            'waktu_penerapan' => '2025-06-01',
            'id_pengguna' => $this->inovator->id,
            'opd_pengusul' => $this->opd->id,
            'id_opd' => $this->opd->id,
            'tahun_ukur' => 2026,
            'status' => 'Draft',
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

        $this->paramBintang3 = Parameter::create([
            'id_indikator' => $this->indikator->id,
            'level_bintang' => 3,
            'kriteria_teks' => 'Peraturan Daerah tentang Inovasi Daerah',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [
                ['kode' => 'regulasi', 'label' => 'Perda/Perkada/SK + halaman memuat nama inovasi', 'format' => ['pdf'], 'min' => 1, 'per_tahun' => true],
            ],
        ]);
    }

    /**
     * Test (a): Impor lalu klaim bintang 3 -> berkas ada di slot, tampilan Verifikator
     * menunjukkan "1/1 berkas" untuk slot itu.
     */
    public function test_impor_lalu_klaim_bintang_3_berkas_ada_di_slot_dan_verifikator_tampilkan_jumlah_berkas(): void
    {
        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi->id,
            'id_pengguna' => $this->inovator->id,
            'nama_berkas' => 'laporan_bskdn.pdf',
            'status' => 'selesai',
            'path_privat' => 'test.pdf',
            'hash_sha256' => 'hash123',
        ]);

        $baris = ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 1,
            'id_indikator_terpetakan' => $this->indikator->id,
            'bintang_terdeteksi' => null,
            'dikonfirmasi' => true,
            'nama_indikator_laporan' => 'Regulasi Inovasi Daerah',
            'status_pemetaan' => 'otomatis',
        ]);

        // Klaim hasil impor awalnya belum berparameter (null)
        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => null,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        $bukti = ImporBukti::create([
            'id_impor_baris' => $baris->id,
            'label_bukti' => 'SK PENETAPAN INOVASI TAHUN 2025',
            'url_bukti' => 'https://indeks.inovasi.bskdn.kemendagri.go.id/storage/sk2025.pdf',
            'status_unduh' => 'berhasil',
        ]);

        $dokumen = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'sk-penetapan-inovasi-tahun-2025.pdf',
            'path_penyimpanan' => 'eviden/impor/sk2025.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 10240,
            'hash_sha256' => 'hash_dok_1',
            'jumlah_halaman' => 1,
            'tahun_eviden' => 2025,
            'is_diimpor' => true,
            'id_impor' => $impor->id,
            'id_impor_baris' => $baris->id,
            'slot' => null, // Awalnya slot null karena saat impor parameter belum dipilih
        ]);
        $bukti->update(['id_dokumen' => $dokumen->id]);

        // Inovator memilih Bintang 3 dan menyimpan klaim
        $this->actingAs($this->inovator)->post(route('inovator.inovasi.klaim.simpan', [
            'inovasi' => $this->inovasi->id,
            'indikator' => $this->indikator->id,
        ]), [
            'id_parameter' => $this->paramBintang3->id,
            'simpan_draft' => 1,
        ]);

        $klaim->refresh();
        $dokumen->refresh();

        // Berkas otomatis teralokasikan ke slot 'regulasi'
        $this->assertEquals('regulasi', $dokumen->slot);

        // Setelah dikirim ke verifikator
        $klaim->update(['status_klaim' => 'Dalam Verifikasi']);

        // Verifikator melihat detail klaim
        $response = $this->actingAs($this->verifikator)
            ->get(route('verifikator.klaim.show', $klaim));

        $response->assertStatus(200);
        // Memastikan slot menampilkan "1/1 berkas" dan bukan "Belum ada berkas di slot ini"
        $response->assertSee('1/1 berkas');
        $response->assertDontSee('Belum ada berkas di slot ini');
    }

    /**
     * Test (b): Judul dengan "TAHUN 2025" -> tahun 2025; judul tanpa tahun -> NULL dan tampil "-".
     */
    public function test_ekstrak_tahun_dari_judul_dan_tampilan_tahun_eviden(): void
    {
        // 1. Uji ekstraksi teks judul
        $this->assertEquals(2025, SlotEvidenService::ekstrakTahun('SK PENETAPAN INOVASI TAHUN 2025'));
        $this->assertEquals(2025, SlotEvidenService::ekstrakTahun('TAHUN 2025'));
        $this->assertEquals(2026, SlotEvidenService::ekstrakTahun('SK BUPATI 2026'));
        $this->assertNull(SlotEvidenService::ekstrakTahun('PERDA KOTA MAKASSAR TENTANG INOVASI DAERAH'));
        $this->assertNull(SlotEvidenService::ekstrakTahun('Laporan Manual Book'));

        // 2. Uji tampilan di Verifikator
        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => $this->paramBintang3->id,
            'status_klaim' => 'Dalam Verifikasi',
        ]);

        // Berkas dengan tahun 2025
        DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'sk-2025.pdf',
            'path_penyimpanan' => 'eviden/sk-2025.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_2025',
            'tahun_eviden' => 2025,
            'is_diimpor' => true,
            'slot' => 'regulasi',
        ]);

        // Berkas tanpa tahun (NULL)
        DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'perda.pdf',
            'path_penyimpanan' => 'eviden/perda.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_notin',
            'tahun_eviden' => null,
            'is_diimpor' => true,
            'slot' => 'regulasi',
        ]);

        $response = $this->actingAs($this->verifikator)
            ->get(route('verifikator.klaim.show', $klaim));

        $response->assertStatus(200);
        $response->assertSee('Tahun: 2025');
        $response->assertSee('Tahun: -');
    }

    /**
     * Test (c): Command dry-run tidak mengubah data, command sungguhan memperbaiki
     * dan aman dijalankan dua kali (idempoten).
     */
    public function test_command_dry_run_tidak_ubah_data_dan_command_asli_idempoten(): void
    {
        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => $this->paramBintang3->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi->id,
            'id_pengguna' => $this->inovator->id,
            'nama_berkas' => 'laporan.pdf',
            'status' => 'selesai',
            'path_privat' => 'test.pdf',
            'hash_sha256' => 'hash_test',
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
            'label_bukti' => 'SK PENETAPAN INOVASI TAHUN 2025',
            'url_bukti' => 'https://indeks.inovasi.bskdn.kemendagri.go.id/storage/sk2025.pdf',
            'status_unduh' => 'berhasil',
        ]);

        // Dokumen dengan slot kosong dan tahun salah (2026 dari tahun ukur)
        $dokumen = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'sk-penetapan-inovasi-tahun-2025.pdf',
            'path_penyimpanan' => 'eviden/test.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_cmd_test',
            'tahun_eviden' => 2026,
            'slot' => null,
            'is_diimpor' => true,
            'id_impor_baris' => $baris->id,
        ]);
        $bukti->update(['id_dokumen' => $dokumen->id]);

        // 1. Jalankan mode --dry-run
        $this->artisan('impor:perbaiki-slot', ['--dry-run' => true])
            ->assertExitCode(0);

        // Data tidak boleh berubah
        $this->assertNull($dokumen->fresh()->slot);
        $this->assertEquals('2026', (string)$dokumen->fresh()->tahun_eviden);

        // 2. Jalankan mode sungguhan (tanpa --dry-run)
        $this->artisan('impor:perbaiki-slot')
            ->assertExitCode(0);

        // Data berhasil diperbaiki
        $this->assertEquals('regulasi', $dokumen->fresh()->slot);
        $this->assertEquals('2025', (string)$dokumen->fresh()->tahun_eviden);

        // 3. Jalankan kedua kali (idempoten)
        $this->artisan('impor:perbaiki-slot')
            ->expectsOutputToContain('Semua berkas impor sudah memiliki slot dan tahun yang benar. Tidak ada perubahan diperlukan.')
            ->assertExitCode(0);

        // Nilai tetap tidak berubah
        $this->assertEquals('regulasi', $dokumen->fresh()->slot);
        $this->assertEquals('2025', (string)$dokumen->fresh()->tahun_eviden);
    }
}
