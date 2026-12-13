<?php

namespace Tests\Feature;

use App\Models\DokumenEviden;
use App\Models\ImporBaris;
use App\Models\ImporBukti;
use App\Models\ImporLaporan;
use App\Models\Indikator;
use App\Models\Inovasi;
use App\Models\KeputusanVerifikasi;
use App\Models\KlaimIndikator;
use App\Models\Opd;
use App\Models\Parameter;
use App\Models\User;
use App\Services\SlotEvidenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PerbaikiSlotMultiTest extends TestCase
{
    use RefreshDatabase;

    protected User $inovator;
    protected User $verifikator;
    protected Opd $opd;
    protected Inovasi $inovasi;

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
    }

    /**
     * Skenario (a): Anggaran Bintang 1 (slot anggaran_t0).
     * 3 berkas bertahun 2026, 2025, 2024 -> hanya 2026 masuk slot T-0,
     * 2025 dan 2024 masuk Berkas Lainnya (slot NULL).
     */
    public function test_skenario_a_anggaran_bintang_1_hanya_t0_masuk_slot(): void
    {
        $indikator = Indikator::create([
            'nomor_urut' => 3,
            'nama' => 'Dukungan Anggaran',
            'bobot' => 3,
            'tahun_berlaku' => 2026,
            'wajib' => true,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $paramB1 = Parameter::create([
            'id_indikator' => $indikator->id,
            'level_bintang' => 1,
            'kriteria_teks' => 'Anggaran dialokasikan pada tahun berjalan (T-0)',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 0,
            'slot_eviden' => [
                ['kode' => 'anggaran_t0', 'label' => 'Dokumen Anggaran', 'format' => ['pdf'], 'min' => 0],
            ],
        ]);

        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $indikator->id,
            'id_parameter' => $paramB1->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi->id,
            'id_pengguna' => $this->inovator->id,
            'nama_berkas' => 'laporan.pdf',
            'status' => 'selesai',
            'path_privat' => 'test.pdf',
            'hash_sha256' => 'hash_a',
        ]);

        $baris = ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 3,
            'id_indikator_terpetakan' => $indikator->id,
            'bintang_terdeteksi' => 1,
            'dikonfirmasi' => true,
            'nama_indikator_laporan' => 'Dukungan Anggaran',
            'status_pemetaan' => 'otomatis',
        ]);

        $years = [2026, 2025, 2024];
        $doks = [];
        foreach ($years as $y) {
            $bukti = ImporBukti::create([
                'id_impor_baris' => $baris->id,
                'label_bukti' => "Dukungan Anggaran dialokasikan pada kegiatan penerapan inovasi di {$y}",
                'url_bukti' => "https://indeks.inovasi.bskdn.kemendagri.go.id/storage/anggaran_{$y}.pdf",
                'status_unduh' => 'berhasil',
            ]);

            $dok = DokumenEviden::create([
                'id_klaim' => $klaim->id,
                'nama_berkas' => "anggaran_{$y}.pdf",
                'path_penyimpanan' => "eviden/anggaran_{$y}.pdf",
                'mime_type' => 'application/pdf',
                'ukuran_byte' => 1024,
                'hash_sha256' => "hash_anggaran_{$y}",
                'tahun_eviden' => null,
                'slot' => null,
                'is_diimpor' => true,
                'id_impor_baris' => $baris->id,
            ]);

            $bukti->update(['id_dokumen' => $dok->id]);
            $doks[$y] = $dok;
        }

        // Jalankan alokasi slot
        $updated = SlotEvidenService::alokasikanSlotKlaim($klaim);
        $this->assertEquals(3, $updated);

        // Assert: 2026 masuk ke slot anggaran_t0
        $this->assertEquals('anggaran_t0', $doks[2026]->fresh()->slot);
        $this->assertEquals(2026, $doks[2026]->fresh()->tahun_eviden);

        // Assert: 2025 dan 2024 masuk slot NULL (Berkas Lainnya)
        $this->assertNull($doks[2025]->fresh()->slot);
        $this->assertEquals(2025, $doks[2025]->fresh()->tahun_eviden);

        $this->assertNull($doks[2024]->fresh()->slot);
        $this->assertEquals(2024, $doks[2024]->fresh()->tahun_eviden);

        // Cek pengelompokan
        $kelompok = SlotEvidenService::kelompokkanDokumenPerSlot($klaim);
        $this->assertCount(1, $kelompok['per_slot']['anggaran_t0']);
        $this->assertCount(2, $kelompok['lainnya']);
    }

    /**
     * Skenario (b): Bimtek Bintang 3 (9 slot: kegiatan 1..3).
     * 3 berkas terdistribusi ke Kegiatan 1, 2, 3 (tidak menumpuk di Kegiatan 1).
     */
    public function test_skenario_b_bimtek_bintang_3_terdistribusi_ke_kegiatan_1_2_3(): void
    {
        $indikator = Indikator::create([
            'nomor_urut' => 4,
            'nama' => 'Bimtek Inovasi',
            'bobot' => 3,
            'tahun_berlaku' => 2026,
            'wajib' => false,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $paramB3 = Parameter::create([
            'id_indikator' => $indikator->id,
            'level_bintang' => 3,
            'kriteria_teks' => 'Bimtek Inovasi dilakukan 3 kali atau lebih',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [
                ['kode' => 'bimtek_1_sk', 'label' => 'SK/ST Kegiatan 1', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'bimtek_1_hadir', 'label' => 'Daftar Hadir Kegiatan 1', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'bimtek_1_undang', 'label' => 'Undangan Kegiatan 1', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'bimtek_2_sk', 'label' => 'SK/ST Kegiatan 2', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'bimtek_2_hadir', 'label' => 'Daftar Hadir Kegiatan 2', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'bimtek_2_undang', 'label' => 'Undangan Kegiatan 2', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'bimtek_3_sk', 'label' => 'SK/ST Kegiatan 3', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'bimtek_3_hadir', 'label' => 'Daftar Hadir Kegiatan 3', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'bimtek_3_undang', 'label' => 'Undangan Kegiatan 3', 'format' => ['pdf'], 'min' => 1],
            ],
        ]);

        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $indikator->id,
            'id_parameter' => $paramB3->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi->id,
            'id_pengguna' => $this->inovator->id,
            'nama_berkas' => 'laporan.pdf',
            'status' => 'selesai',
            'path_privat' => 'test.pdf',
            'hash_sha256' => 'hash_b',
        ]);

        $baris = ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 4,
            'id_indikator_terpetakan' => $indikator->id,
            'bintang_terdeteksi' => 3,
            'dikonfirmasi' => true,
            'nama_indikator_laporan' => 'Bimtek Inovasi',
            'status_pemetaan' => 'otomatis',
        ]);

        $years = [2026, 2025, 2024];
        $doks = [];
        foreach ($years as $idx => $y) {
            $bukti = ImporBukti::create([
                'id_impor_baris' => $baris->id,
                'label_bukti' => "Bimtek Inovasi Peningkatan Kapasitas dan Kompetensi Pelaksana Inovasi Daerah {$y}",
                'url_bukti' => "https://indeks.inovasi.bskdn.kemendagri.go.id/storage/bimtek_{$y}.pdf",
                'status_unduh' => 'berhasil',
            ]);

            $dok = DokumenEviden::create([
                'id_klaim' => $klaim->id,
                'nama_berkas' => "bimtek_{$y}.pdf",
                'path_penyimpanan' => "eviden/bimtek_{$y}.pdf",
                'mime_type' => 'application/pdf',
                'ukuran_byte' => 1024,
                'hash_sha256' => "hash_bimtek_{$y}",
                'tahun_eviden' => null,
                'slot' => null,
                'is_diimpor' => true,
                'id_impor_baris' => $baris->id,
            ]);

            $bukti->update(['id_dokumen' => $dok->id]);
            $doks[] = $dok;
        }

        // Alokasikan slot
        SlotEvidenService::alokasikanSlotKlaim($klaim);

        // Dokumen ke-1 masuk Kegiatan 1 (bimtek_1_sk)
        $this->assertEquals('bimtek_1_sk', $doks[0]->fresh()->slot);
        // Dokumen ke-2 masuk Kegiatan 2 (bimtek_2_sk)
        $this->assertEquals('bimtek_2_sk', $doks[1]->fresh()->slot);
        // Dokumen ke-3 masuk Kegiatan 3 (bimtek_3_sk)
        $this->assertEquals('bimtek_3_sk', $doks[2]->fresh()->slot);

        // Pastikan tidak ada yang menumpuk di bimtek_1
        $kelompok = SlotEvidenService::kelompokkanDokumenPerSlot($klaim);
        $this->assertCount(1, $kelompok['per_slot']['bimtek_1_sk']);
        $this->assertCount(1, $kelompok['per_slot']['bimtek_2_sk']);
        $this->assertCount(1, $kelompok['per_slot']['bimtek_3_sk']);
        $this->assertCount(0, $kelompok['lainnya']);
    }

    /**
     * Skenario (c): Replikasi Bintang 1 (slot replikasi_1).
     * 9 berkas -> hanya berkas 1 masuk slot Daerah 1, 8 lainnya masuk Berkas Lainnya (slot NULL).
     */
    public function test_skenario_c_replikasi_bintang_1_hanya_1_masuk_slot_8_ke_lainnya(): void
    {
        $indikator = Indikator::create([
            'nomor_urut' => 14,
            'nama' => 'Replikasi',
            'bobot' => 3,
            'tahun_berlaku' => 2026,
            'wajib' => false,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $paramB1 = Parameter::create([
            'id_indikator' => $indikator->id,
            'level_bintang' => 1,
            'kriteria_teks' => 'Replikasi oleh 1 daerah lain',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [
                ['kode' => 'replikasi_1', 'label' => 'PKS/MoU Daerah 1', 'format' => ['pdf'], 'min' => 1],
            ],
        ]);

        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $indikator->id,
            'id_parameter' => $paramB1->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi->id,
            'id_pengguna' => $this->inovator->id,
            'nama_berkas' => 'laporan.pdf',
            'status' => 'selesai',
            'path_privat' => 'test.pdf',
            'hash_sha256' => 'hash_c',
        ]);

        $baris = ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 14,
            'id_indikator_terpetakan' => $indikator->id,
            'bintang_terdeteksi' => 1,
            'dikonfirmasi' => true,
            'nama_indikator_laporan' => 'Replikasi',
            'status_pemetaan' => 'otomatis',
        ]);

        $doks = [];
        for ($i = 1; $i <= 9; $i++) {
            $bukti = ImporBukti::create([
                'id_impor_baris' => $baris->id,
                'label_bukti' => "SURAT REPLIKASI DAERAH {$i}",
                'url_bukti' => "https://indeks.inovasi.bskdn.kemendagri.go.id/storage/replikasi_{$i}.pdf",
                'status_unduh' => 'berhasil',
            ]);

            $dok = DokumenEviden::create([
                'id_klaim' => $klaim->id,
                'nama_berkas' => "replikasi_{$i}.pdf",
                'path_penyimpanan' => "eviden/replikasi_{$i}.pdf",
                'mime_type' => 'application/pdf',
                'ukuran_byte' => 1024,
                'hash_sha256' => "hash_rep_{$i}",
                'tahun_eviden' => null,
                'slot' => null,
                'is_diimpor' => true,
                'id_impor_baris' => $baris->id,
            ]);

            $bukti->update(['id_dokumen' => $dok->id]);
            $doks[] = $dok;
        }

        SlotEvidenService::alokasikanSlotKlaim($klaim);

        // Hanya berkas ke-1 masuk replikasi_1
        $this->assertEquals('replikasi_1', $doks[0]->fresh()->slot);

        // Berkas ke-2 sampai ke-9 masuk slot NULL
        for ($i = 1; $i < 9; $i++) {
            $this->assertNull($doks[$i]->fresh()->slot, "Berkas index {$i} seharusnya null");
        }

        $kelompok = SlotEvidenService::kelompokkanDokumenPerSlot($klaim);
        $this->assertCount(1, $kelompok['per_slot']['replikasi_1']);
        $this->assertCount(8, $kelompok['lainnya']);
    }

    /**
     * Skenario (d): Penanda manual (is_dipindah_manual = true) tidak pernah ditimpa
     * oleh alokasi otomatis maupun command perbaiki-slot.
     */
    public function test_skenario_d_penanda_manual_tidak_pernah_ditimpa(): void
    {
        $indikator = Indikator::create([
            'nomor_urut' => 14,
            'nama' => 'Replikasi',
            'bobot' => 3,
            'tahun_berlaku' => 2026,
            'wajib' => false,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $paramB1 = Parameter::create([
            'id_indikator' => $indikator->id,
            'level_bintang' => 1,
            'kriteria_teks' => 'Replikasi',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [
                ['kode' => 'replikasi_1', 'label' => 'PKS/MoU Daerah 1', 'format' => ['pdf'], 'min' => 1],
            ],
        ]);

        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $indikator->id,
            'id_parameter' => $paramB1->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        // Berkas manual yang dipindah oleh inovator ke slot khusus
        $dokManual = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'berkas_manual.pdf',
            'path_penyimpanan' => 'eviden/manual.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_manual_test',
            'slot' => 'replikasi_1',
            'is_dipindah_manual' => true,
            'is_diimpor' => true,
        ]);

        // Coba jalankan alokasi otomatis
        SlotEvidenService::alokasikanSlotKlaim($klaim);
        $this->assertEquals('replikasi_1', $dokManual->fresh()->slot);
        $this->assertTrue($dokManual->fresh()->is_dipindah_manual);

        // Coba jalankan command perbaiki-slot
        $this->artisan('impor:perbaiki-slot', ['--dry-run' => true])->assertExitCode(0);
        $this->assertEquals('replikasi_1', $dokManual->fresh()->slot);

        // Pindah manual ke slot null (Berkas Lainnya) lewat endpoint
        $this->actingAs($this->inovator)
            ->post(route('inovator.klaim.pindah-slot', $klaim), [
                'id_dokumen' => $dokManual->id,
                'slot_tujuan' => null,
            ]);

        $this->assertNull($dokManual->fresh()->slot);
        $this->assertTrue($dokManual->fresh()->is_dipindah_manual);

        // Jalankan alokasi otomatis kembali, slot tetap harus null (tidak ditimpa ke replikasi_1)
        SlotEvidenService::alokasikanSlotKlaim($klaim);
        $this->assertNull($dokManual->fresh()->slot);
    }

    /**
     * Skenario (e): Command dry-run menampilkan rencana perbaikan tanpa mengubah DB,
     * dan mengabaikan klaim yang sudah memiliki keputusan Verifikator.
     */
    public function test_skenario_e_command_dry_run_dan_abaikan_klaim_dengan_keputusan(): void
    {
        $indikator = Indikator::create([
            'nomor_urut' => 1,
            'nama' => 'Regulasi Inovasi Daerah',
            'bobot' => 3,
            'tahun_berlaku' => 2026,
            'wajib' => true,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $param = Parameter::create([
            'id_indikator' => $indikator->id,
            'level_bintang' => 3,
            'kriteria_teks' => 'Perda',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [
                ['kode' => 'regulasi', 'label' => 'Perda', 'format' => ['pdf'], 'min' => 1],
            ],
        ]);

        // Klaim 1: Belum diputuskan
        $klaimAktif = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $indikator->id,
            'id_parameter' => $param->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        $dokAktif = DokumenEviden::create([
            'id_klaim' => $klaimAktif->id,
            'nama_berkas' => 'perda.pdf',
            'path_penyimpanan' => 'eviden/perda.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_aktif',
            'slot' => null, // perlu perbaikan
            'is_diimpor' => true,
        ]);

        $inovasiPutus = Inovasi::create([
            'nama_inovasi' => 'Inovasi Sudah Putus',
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

        // Klaim 2: Sudah diputuskan oleh verifikator
        $klaimPutus = KlaimIndikator::create([
            'id_inovasi' => $inovasiPutus->id,
            'id_indikator' => $indikator->id,
            'id_parameter' => $param->id,
            'status_klaim' => 'Sesuai',
        ]);

        KeputusanVerifikasi::create([
            'id_klaim' => $klaimPutus->id,
            'id_verifikator' => $this->verifikator->id,
            'keputusan' => 'Sesuai',
            'catatan' => 'Sesuai kriteria',
            'waktu_keputusan' => now(),
        ]);

        $dokPutus = DokumenEviden::create([
            'id_klaim' => $klaimPutus->id,
            'nama_berkas' => 'perda_putus.pdf',
            'path_penyimpanan' => 'eviden/perda_putus.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_putus',
            'slot' => null, // seharusnya diabaikan oleh command
            'is_diimpor' => true,
        ]);

        // 1. Dry run
        $this->artisan('impor:perbaiki-slot', ['--dry-run' => true])
            ->expectsOutputToContain("Klaim #{$klaimAktif->id}")
            ->doesntExpectOutputToContain("Klaim #{$klaimPutus->id}")
            ->assertExitCode(0);

        // Pastikan dry run tidak mengubah apapun
        $this->assertNull($dokAktif->fresh()->slot);
        $this->assertNull($dokPutus->fresh()->slot);

        // 2. Jalankan command sungguhan
        $this->artisan('impor:perbaiki-slot')
            ->assertExitCode(0);

        // Klaim aktif diperbaiki
        $this->assertEquals('regulasi', $dokAktif->fresh()->slot);
        // Klaim yang sudah diputuskan TETAP diabaikan
        $this->assertNull($dokPutus->fresh()->slot);
    }

    /**
     * Skenario (f): Tampilan badge pada min = 0 menampilkan format 'n berkas' bukan 'n/0 berkas'.
     */
    public function test_skenario_f_tampilan_badge_min_0_menampilkan_n_berkas(): void
    {
        $indikator = Indikator::create([
            'nomor_urut' => 3,
            'nama' => 'Dukungan Anggaran',
            'bobot' => 3,
            'tahun_berlaku' => 2026,
            'wajib' => true,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $paramB1 = Parameter::create([
            'id_indikator' => $indikator->id,
            'level_bintang' => 1,
            'kriteria_teks' => 'Anggaran T-0',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 0,
            'slot_eviden' => [
                ['kode' => 'anggaran_t0', 'label' => 'Dokumen Anggaran', 'format' => ['pdf'], 'min' => 0],
            ],
        ]);

        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $indikator->id,
            'id_parameter' => $paramB1->id,
            'status_klaim' => 'Dalam Verifikasi',
        ]);

        DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'anggaran_2026.pdf',
            'path_penyimpanan' => 'eviden/anggaran_2026.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_2026_test',
            'tahun_eviden' => 2026,
            'slot' => 'anggaran_t0',
        ]);

        $response = $this->actingAs($this->verifikator)
            ->get(route('verifikator.klaim.show', $klaim));

        $response->assertStatus(200);
        // Harus ada '1 berkas'
        $response->assertSee('1 berkas');
        // Tidak boleh ada '1/0 berkas' atau '/0 berkas'
        $response->assertDontSee('1/0 berkas');
        $response->assertDontSee('/0 berkas');
    }

    /**
     * TUGAS A3d Test (a): Slot tunggal (kategori c) menyimpan SEMUA berkas valid,
     * aturan "satu berkas per slot" telah dihapus sehingga berkas ganda diperbolehkan.
     */
    public function test_a3d_slot_tunggal_menyimpan_semua_berkas_tanpa_dibatasi(): void
    {
        $indikator = Indikator::create([
            'nomor_urut' => 1,
            'nama' => 'Regulasi Inovasi Daerah',
            'bobot' => 3,
            'tahun_berlaku' => 2026,
            'wajib' => true,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $paramB1 = Parameter::create([
            'id_indikator' => $indikator->id,
            'level_bintang' => 1,
            'kriteria_teks' => 'SK Kepala OPD tentang Inovasi',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [
                ['kode' => 'regulasi', 'label' => 'Perda/Perkada/SK', 'format' => ['pdf'], 'min' => 1],
            ],
        ]);

        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $indikator->id,
            'id_parameter' => $paramB1->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        // 3 berkas regulasi yang diimpor
        $dok1 = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'sk-penetapan-inovasi-tahun-2025.pdf',
            'path_penyimpanan' => 'eviden/sk2025.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_r1',
            'slot' => 'regulasi',
            'is_diimpor' => true,
        ]);

        $dok2 = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'sk-penetapan-inovasi-tahun-2026.pdf',
            'path_penyimpanan' => 'eviden/sk2026.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_r2',
            'slot' => 'regulasi',
            'is_diimpor' => true,
        ]);

        $dok3 = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'perda-kota-makassar-tentang-inovasi-daerah.pdf',
            'path_penyimpanan' => 'eviden/perda.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_r3',
            'slot' => 'regulasi',
            'is_diimpor' => true,
        ]);

        // Alokasikan slot: SEMUA berkas harus tetap di slot regulasi
        SlotEvidenService::alokasikanSlotKlaim($klaim);

        $this->assertEquals('regulasi', $dok1->fresh()->slot);
        $this->assertEquals('regulasi', $dok2->fresh()->slot);
        $this->assertEquals('regulasi', $dok3->fresh()->slot);

        $kelompok = SlotEvidenService::kelompokkanDokumenPerSlot($klaim);
        $this->assertCount(3, $kelompok['per_slot']['regulasi']);
        $this->assertCount(0, $kelompok['lainnya']);
    }

    /**
     * TUGAS A3d Test (b): Replikasi B3 dan Bimtek B3 terdistribusi 1/2/3 atas SEMUA berkas.
     */
    public function test_a3d_distribusi_bernomor_replikasi_b3_dan_bimtek_b3(): void
    {
        // 1. Replikasi B3
        $indReplikasi = Indikator::create([
            'nomor_urut' => 14,
            'nama' => 'Replikasi',
            'bobot' => 3,
            'tahun_berlaku' => 2026,
            'wajib' => false,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $paramRepB3 = Parameter::create([
            'id_indikator' => $indReplikasi->id,
            'level_bintang' => 3,
            'kriteria_teks' => 'Replikasi oleh 3 daerah lain',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [
                ['kode' => 'replikasi_1', 'label' => 'PKS/MoU Daerah 1', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'replikasi_2', 'label' => 'PKS/MoU Daerah 2', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'replikasi_3', 'label' => 'PKS/MoU Daerah 3', 'format' => ['pdf'], 'min' => 1],
            ],
        ]);

        $klaimRep = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $indReplikasi->id,
            'id_parameter' => $paramRepB3->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        $repDoks = [];
        for ($i = 1; $i <= 5; $i++) {
            $repDoks[] = DokumenEviden::create([
                'id_klaim' => $klaimRep->id,
                'nama_berkas' => "surat_replikasi_daerah_{$i}.pdf",
                'path_penyimpanan' => "eviden/rep_{$i}.pdf",
                'mime_type' => 'application/pdf',
                'ukuran_byte' => 1024,
                'hash_sha256' => "hash_rep_b3_{$i}",
                'slot' => null,
                'is_diimpor' => true,
            ]);
        }

        SlotEvidenService::alokasikanSlotKlaim($klaimRep);

        // Berkas 1 -> replikasi_1, 2 -> replikasi_2, 3 -> replikasi_3
        $this->assertEquals('replikasi_1', $repDoks[0]->fresh()->slot);
        $this->assertEquals('replikasi_2', $repDoks[1]->fresh()->slot);
        $this->assertEquals('replikasi_3', $repDoks[2]->fresh()->slot);
        // Berkas 4 & 5 -> NULL (Berkas Lainnya)
        $this->assertNull($repDoks[3]->fresh()->slot);
        $this->assertNull($repDoks[4]->fresh()->slot);

        $kelompokRep = SlotEvidenService::kelompokkanDokumenPerSlot($klaimRep);
        $this->assertCount(1, $kelompokRep['per_slot']['replikasi_1']);
        $this->assertCount(1, $kelompokRep['per_slot']['replikasi_2']);
        $this->assertCount(1, $kelompokRep['per_slot']['replikasi_3']);
        $this->assertCount(2, $kelompokRep['lainnya']);
    }

    /**
     * TUGAS A3d Test (c): Berkas yang SUDAH berada di slot valid TIDAK PERNAH dipindah oleh kata kunci.
     * Contoh: "Penyelesaian Layanan Pengaduan 100%" tetap di slot rekap (tidak dipindah ke foto).
     */
    public function test_a3d_berkas_di_slot_valid_tidak_dipindah_oleh_kata_kunci(): void
    {
        $indPengaduan = Indikator::create([
            'nomor_urut' => 18,
            'nama' => 'Penyelesaian Layanan Pengaduan',
            'bobot' => 3,
            'tahun_berlaku' => 2026,
            'wajib' => false,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $paramPengaduan = Parameter::create([
            'id_indikator' => $indPengaduan->id,
            'level_bintang' => 1,
            'kriteria_teks' => 'Pengaduan selesai 100%',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [
                ['kode' => 'pengaduan_foto', 'label' => 'Foto/Screenshot', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'pengaduan_rekap', 'label' => 'Rekapitulasi & Rasio', 'format' => ['pdf'], 'min' => 1],
            ],
        ]);

        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $indPengaduan->id,
            'id_parameter' => $paramPengaduan->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        $dok = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'penyelesaian-layanan-pengaduan-100.pdf',
            'path_penyimpanan' => 'eviden/pengaduan.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_pengaduan',
            'slot' => 'pengaduan_rekap', // Sudah berada di slot valid
            'is_diimpor' => true,
        ]);

        SlotEvidenService::alokasikanSlotKlaim($klaim);

        // Dokumen TETAP di pengaduan_rekap (tidak dipindah ke pengaduan_foto)
        $this->assertEquals('pengaduan_rekap', $dok->fresh()->slot);

        // Uji juga via command dry-run: tidak ada perubahan
        $this->artisan('impor:perbaiki-slot', ['--dry-run' => true])
            ->doesntExpectOutputToContain('pengaduan_rekap -> pengaduan_foto')
            ->assertExitCode(0);
    }

    /**
     * TUGAS A3d Test (d): Keluaran dry-run memuat keadaan akhir (label slot, berkas di dalamnya,
     * Berkas Lainnya, dan penanda berkas yang berubah).
     */
    public function test_a3d_keluaran_dry_run_memuat_keadaan_akhir(): void
    {
        $indikator = Indikator::create([
            'nomor_urut' => 3,
            'nama' => 'Dukungan Anggaran',
            'bobot' => 3,
            'tahun_berlaku' => 2026,
            'wajib' => true,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $param = Parameter::create([
            'id_indikator' => $indikator->id,
            'level_bintang' => 1,
            'kriteria_teks' => 'Anggaran T-0',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 0,
            'slot_eviden' => [
                ['kode' => 'anggaran_t0', 'label' => 'Dokumen Anggaran', 'format' => ['pdf'], 'min' => 0],
            ],
        ]);

        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $indikator->id,
            'id_parameter' => $param->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'anggaran-2026.pdf',
            'path_penyimpanan' => 'eviden/anggaran2026.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_dry_1',
            'tahun_eviden' => 2026,
            'slot' => 'anggaran_t0',
            'is_diimpor' => true,
        ]);

        DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'anggaran-2025.pdf',
            'path_penyimpanan' => 'eviden/anggaran2025.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_dry_2',
            'tahun_eviden' => 2025,
            'slot' => 'anggaran_t0', // salah slot, harusnya ke Lainnya
            'is_diimpor' => true,
        ]);

        $this->artisan('impor:perbaiki-slot', ['--dry-run' => true])
            ->expectsOutputToContain('Slot [anggaran_t0]: Dokumen Anggaran')
            ->expectsOutputToContain('Berkas Lainnya (Tanpa Slot):')
            ->expectsOutputToContain('* [DIUBAH] anggaran-2025.pdf')
            ->expectsOutputToContain('Mode DRY-RUN selesai')
            ->assertExitCode(0);
    }
}
