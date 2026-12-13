<?php

namespace Tests\Feature;

use App\Models\DokumenEviden;
use App\Models\Indikator;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Models\Opd;
use App\Models\Parameter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SinkronAturan2026Test extends TestCase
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
        Role::firstOrCreate(['name' => 'Admin']);

        $this->opd = Opd::create(['nama_opd' => 'Bappeda Kota']);

        $this->inovator = User::create([
            'name' => 'Inovator User',
            'email' => 'inovator@test.com',
            'password' => bcrypt('password'),
            'id_opd' => $this->opd->id,
        ]);
        $this->inovator->assignRole('Inovator');

        $this->verifikator = User::create([
            'name' => 'Verifikator User',
            'email' => 'verifikator@test.com',
            'password' => bcrypt('password'),
            'id_opd' => $this->opd->id,
        ]);
        $this->verifikator->assignRole('Verifikator');

        $this->inovasi = Inovasi::create([
            'nama_inovasi' => 'Inovasi Tes 2026',
            'id_pengguna' => $this->inovator->id,
            'opd_pengusul' => $this->opd->id,
            'id_opd' => $this->opd->id,
            'tahun_ukur' => 2026,
            'tahapan' => 'Implementasi',
        ]);
    }

    /**
     * Helper untuk membuat indikator dan 3 parameter dengan konfigurasi lama.
     */
    protected function buatIndikatorLama(int $nomorUrut, string $nama, array $slotsPerBintang = []): Indikator
    {
        $indikator = Indikator::create([
            'nomor_urut' => $nomorUrut,
            'nama' => $nama,
            'bobot' => 2,
            'tahun_berlaku' => 2026,
            'wajib' => false,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        foreach ([1, 2, 3] as $b) {
            Parameter::create([
                'id_indikator' => $indikator->id,
                'level_bintang' => $b,
                'kriteria_teks' => "Kriteria Bintang {$b}",
                'tahun_berlaku' => 2026,
                'jenis_eviden' => 'dokumen',
                'jumlah_eviden_minimum' => 1,
                'slot_eviden' => $slotsPerBintang[$b] ?? [],
            ]);
        }

        return $indikator;
    }

    public function test_a_dry_run_tidak_mengubah_data()
    {
        // Setup Indikator 3 Dukungan Anggaran dengan B1 min=0 dan B3 min=1
        $ind3 = Indikator::create([
            'nomor_urut' => 3,
            'nama' => 'Dukungan Anggaran',
            'bobot' => 2,
            'tahun_berlaku' => 2026,
            'wajib' => true,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $paramB1 = Parameter::create([
            'id_indikator' => $ind3->id,
            'level_bintang' => 1,
            'kriteria_teks' => 'Kriteria B1',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 0,
            'slot_eviden' => [['kode' => 'anggaran_t0', 'label' => 'Dokumen Anggaran', 'format' => ['pdf'], 'min' => 0]],
        ]);

        $paramB3 = Parameter::create([
            'id_indikator' => $ind3->id,
            'level_bintang' => 3,
            'kriteria_teks' => 'Kriteria B3',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [['kode' => 'anggaran_t0_t1_t2', 'label' => 'Dokumen Anggaran', 'format' => ['pdf'], 'min' => 1]],
        ]);

        $this->artisan('master:sinkron-aturan-2026 --dry-run')
            ->expectsOutputToContain('DRY-RUN')
            ->expectsOutputToContain('[PERLU DISINKRONKAN]')
            ->assertExitCode(0);

        // Pastikan nilai di database TIDAK berubah
        $paramB1->refresh();
        $this->assertEquals(0, $paramB1->jumlah_eviden_minimum);
        $this->assertEquals(0, $paramB1->slot_eviden[0]['min']);

        $paramB3->refresh();
        $this->assertEquals(1, $paramB3->jumlah_eviden_minimum);
        $this->assertEquals(1, $paramB3->slot_eviden[0]['min']);
    }

    public function test_b_command_mengubah_sesuai_tabel_dan_aman_dijalankan_dua_kali()
    {
        // Siapkan ke-7 indikator dengan nilai lama
        $this->buatIndikatorLama(3, 'Dukungan Anggaran', [
            1 => [['kode' => 'anggaran_t0', 'label' => 'Dokumen Anggaran', 'format' => ['pdf'], 'min' => 0]],
            2 => [['kode' => 'anggaran_t1_t2', 'label' => 'Dokumen Anggaran', 'format' => ['pdf'], 'min' => 1]],
            3 => [['kode' => 'anggaran_t0_t1_t2', 'label' => 'Dokumen Anggaran', 'format' => ['pdf'], 'min' => 1]],
        ]);

        $this->buatIndikatorLama(5, 'Integrasi Program Dan Kegiatan Inovasi Dalam RKPD', [
            1 => [['kode' => 'rkpd_t1_t2', 'label' => 'Dokumen RKPD', 'format' => ['pdf'], 'min' => 1]],
            2 => [['kode' => 'rkpd_t1_t2_both', 'label' => 'Dokumen RKPD', 'format' => ['pdf'], 'min' => 1]],
            3 => [['kode' => 'rkpd_t0_t1_t2', 'label' => 'Dokumen RKPD', 'format' => ['pdf'], 'min' => 1]],
        ]);

        $this->buatIndikatorLama(11, 'Kuantitas / Jumlah Media Informasi Layanan', [
            1 => [['kode' => 'media_tatapmuka', 'label' => 'Tatap Muka', 'format' => ['pdf'], 'min' => 0]],
            2 => [['kode' => 'media_tatapmuka', 'label' => 'Tatap Muka', 'format' => ['pdf'], 'min' => 0]],
            3 => [['kode' => 'media_tatapmuka', 'label' => 'Tatap Muka', 'format' => ['pdf'], 'min' => 0]],
        ]);

        $this->buatIndikatorLama(13, 'Integrasi Layanan', [1 => [], 2 => [], 3 => []]);
        $this->buatIndikatorLama(14, 'Replikasi', [
            1 => [['kode' => 'replikasi_1', 'label' => 'PKS/MoU Daerah 1', 'format' => ['pdf'], 'min' => 1]],
            2 => [
                ['kode' => 'replikasi_1', 'label' => 'PKS/MoU Daerah 1', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'replikasi_2', 'label' => 'PKS/MoU Daerah 2', 'format' => ['pdf'], 'min' => 1],
            ],
            3 => [
                ['kode' => 'replikasi_1', 'label' => 'PKS/MoU Daerah 1', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'replikasi_2', 'label' => 'PKS/MoU Daerah 2', 'format' => ['pdf'], 'min' => 1],
                ['kode' => 'replikasi_3', 'label' => 'PKS/MoU Daerah 3', 'format' => ['pdf'], 'min' => 1],
            ],
        ]);
        $this->buatIndikatorLama(16, 'Kemanfaatan Inovasi Daerah', [1 => [], 2 => [], 3 => []]);
        $this->buatIndikatorLama(17, 'Kecepatan Penciptaan Inovasi Daerah', [
            1 => [['kode' => 'kecepatan_dok', 'label' => 'Dokumen/Laporan/Proposal Tahapan', 'format' => ['pdf'], 'min' => 1]],
            2 => [['kode' => 'kecepatan_dok', 'label' => 'Dokumen/Laporan/Proposal Tahapan', 'format' => ['pdf'], 'min' => 1]],
            3 => [['kode' => 'kecepatan_dok', 'label' => 'Dokumen/Laporan/Proposal Tahapan', 'format' => ['pdf'], 'min' => 1]],
        ]);

        // Eksekusi pertama (LIVE)
        $this->artisan('master:sinkron-aturan-2026')
            ->assertExitCode(0);

        // Verifikasi hasil sinkronisasi
        // 1. Indikator 3: B1=1, B2=1, B3=3; slot min mengikuti
        $p3b1 = Parameter::whereHas('indikator', fn($q) => $q->where('nomor_urut', 3))->where('level_bintang', 1)->first();
        $this->assertEquals(1, $p3b1->jumlah_eviden_minimum);
        $this->assertEquals(1, $p3b1->slot_eviden[0]['min']);

        $p3b3 = Parameter::whereHas('indikator', fn($q) => $q->where('nomor_urut', 3))->where('level_bintang', 3)->first();
        $this->assertEquals(3, $p3b3->jumlah_eviden_minimum);
        $this->assertEquals(3, $p3b3->slot_eviden[0]['min']);

        // 2. Indikator 5: min B1=1, B2=2, B3=3
        $p5b2 = Parameter::whereHas('indikator', fn($q) => $q->where('nomor_urut', 5))->where('level_bintang', 2)->first();
        $this->assertEquals(2, $p5b2->jumlah_eviden_minimum);
        $this->assertEquals(2, $p5b2->slot_eviden[0]['min']);

        // 3. Indikator 14: min B1=1, B2=2, B3=3
        $p14b2 = Parameter::whereHas('indikator', fn($q) => $q->where('nomor_urut', 14))->where('level_bintang', 2)->first();
        $this->assertEquals(2, $p14b2->jumlah_eviden_minimum);

        // 4. Indikator 11: min B1=1, B2=2, B3=3
        $p11b2 = Parameter::whereHas('indikator', fn($q) => $q->where('nomor_urut', 11))->where('level_bintang', 2)->first();
        $this->assertEquals(2, $p11b2->jumlah_eviden_minimum);

        // 5. Indikator 13: 2 slot (integrasi_daring min 0, integrasi_luring min 0), param min 1
        $p13b1 = Parameter::whereHas('indikator', fn($q) => $q->where('nomor_urut', 13))->where('level_bintang', 1)->first();
        $this->assertEquals(1, $p13b1->jumlah_eviden_minimum);
        $this->assertCount(2, $p13b1->slot_eviden);
        $this->assertEquals('integrasi_daring', $p13b1->slot_eviden[0]['kode']);
        $this->assertEquals(0, $p13b1->slot_eviden[0]['min']);
        $this->assertEquals('integrasi_luring', $p13b1->slot_eviden[1]['kode']);
        $this->assertEquals(0, $p13b1->slot_eviden[1]['min']);

        // 6. Indikator 16: slot kemanfaatan_bukti min 1, param min 1
        $p16b1 = Parameter::whereHas('indikator', fn($q) => $q->where('nomor_urut', 16))->where('level_bintang', 1)->first();
        $this->assertEquals(1, $p16b1->jumlah_eviden_minimum);
        $this->assertCount(1, $p16b1->slot_eviden);
        $this->assertEquals('kemanfaatan_bukti', $p16b1->slot_eviden[0]['kode']);
        $this->assertEquals(1, $p16b1->slot_eviden[0]['min']);

        // 7. Indikator 17: label slot kecepatan_dok
        $p17b1 = Parameter::whereHas('indikator', fn($q) => $q->where('nomor_urut', 17))->where('level_bintang', 1)->first();
        $this->assertEquals('Dokumen/laporan/proposal inovasi (tahapan dan durasi penciptaan)', $p17b1->slot_eviden[0]['label']);

        // Eksekusi kedua (IDEMPOTEN)
        $this->artisan('master:sinkron-aturan-2026')
            ->expectsOutputToContain('Parameter perlu diperbarui : 0')
            ->assertExitCode(0);
    }

    public function test_c_parameter_yang_diubah_admin_dilewati()
    {
        $ind5 = Indikator::create([
            'nomor_urut' => 5,
            'nama' => 'Integrasi Program Dan Kegiatan Inovasi Dalam RKPD',
            'bobot' => 2,
            'tahun_berlaku' => 2026,
            'wajib' => false,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        // Admin sengaja mengubah jumlah_eviden_minimum menjadi 5
        $param = Parameter::create([
            'id_indikator' => $ind5->id,
            'level_bintang' => 2,
            'kriteria_teks' => 'Kriteria B2 khusus admin',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 5,
            'slot_eviden' => [['kode' => 'rkpd_t1_t2_both', 'label' => 'Dokumen RKPD', 'format' => ['pdf'], 'min' => 1]],
        ]);

        $this->artisan('master:sinkron-aturan-2026')
            ->expectsOutputToContain('[DILEWATI - DIUBAH ADMIN]')
            ->assertExitCode(0);

        $param->refresh();
        $this->assertEquals(5, $param->jumlah_eviden_minimum);
    }

    public function test_d_kuantitas_media_b2_dengan_1_slot_terisi_tidak_siap_kirim_dengan_2_slot_terisi_siap_kirim()
    {
        $ind11 = Indikator::create([
            'nomor_urut' => 11,
            'nama' => 'Kuantitas / Jumlah Media Informasi Layanan',
            'bobot' => 1,
            'tahun_berlaku' => 2026,
            'wajib' => false,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $paramB2 = Parameter::create([
            'id_indikator' => $ind11->id,
            'level_bintang' => 2,
            'kriteria_teks' => 'Layanan melalui 2 dari 4 media',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 2,
            'slot_eviden' => [
                ['kode' => 'media_tatapmuka', 'label' => 'Tatap Muka', 'format' => ['pdf'], 'min' => 0],
                ['kode' => 'media_hotline', 'label' => 'Hotline', 'format' => ['pdf'], 'min' => 0],
                ['kode' => 'media_medsos', 'label' => 'Media Sosial', 'format' => ['pdf'], 'min' => 0],
                ['kode' => 'media_daring', 'label' => 'Layanan Daring', 'format' => ['pdf'], 'min' => 0],
            ],
        ]);

        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $ind11->id,
            'id_parameter' => $paramB2->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        // Cek 0 berkas terisi
        $this->assertFalse($klaim->isSiapKirim());
        $this->assertEquals('Belum ada bukti dukung diunggah', $klaim->alasanTidakBisaKirim());

        // Unggah 2 berkas pada slot yang SAMA (media_tatapmuka)
        DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'foto_ruang_layanan_1.pdf',
            'path_penyimpanan' => 'eviden/foto1.pdf',
            'mime_type' => 'pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_media_1',
            'status_proses' => 'Selesai',
            'waktu_unggah' => now(),
            'slot' => 'media_tatapmuka',
        ]);

        DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'buku_tamu.pdf',
            'path_penyimpanan' => 'eviden/foto2.pdf',
            'mime_type' => 'pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_media_2',
            'status_proses' => 'Selesai',
            'waktu_unggah' => now(),
            'slot' => 'media_tatapmuka',
        ]);

        // Meskipun ada 2 berkas, hanya 1 slot berbeda terisi -> TIDAK SIAP KIRIM
        $this->assertFalse($klaim->isSiapKirim());
        $this->assertStringContainsString('terisi 1 dari min. 2 slot berbeda', $klaim->alasanTidakBisaKirim());

        // Unggah berkas ke slot KEDUA (media_hotline)
        DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'screenshot_call_center.pdf',
            'path_penyimpanan' => 'eviden/foto3.pdf',
            'mime_type' => 'pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_media_3',
            'status_proses' => 'Selesai',
            'waktu_unggah' => now(),
            'slot' => 'media_hotline',
        ]);

        // Sekarang ada 2 slot berbeda terisi -> SIAP KIRIM!
        $this->assertTrue($klaim->isSiapKirim());
        $this->assertNull($klaim->alasanTidakBisaKirim());
    }

    public function test_e_klaim_kemanfaatan_dan_integrasi_layanan_menampilkan_slot_barunya_di_tampilan_inovator_dan_verifikator()
    {
        // 1. Kemanfaatan (Indikator 16)
        $ind16 = Indikator::create([
            'nomor_urut' => 16,
            'nama' => 'Kemanfaatan Inovasi Daerah',
            'bobot' => 3,
            'tahun_berlaku' => 2026,
            'wajib' => true,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $param16 = Parameter::create([
            'id_indikator' => $ind16->id,
            'level_bintang' => 3,
            'kriteria_teks' => '201 Orang Keatas',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [
                ['kode' => 'kemanfaatan_bukti', 'label' => 'Daftar penerima manfaat / laporan belanja / rekapitulasi / laporan keuangan', 'format' => ['pdf'], 'min' => 1],
            ],
        ]);

        $klaim16 = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $ind16->id,
            'id_parameter' => $param16->id,
            'status_klaim' => 'Dalam Verifikasi',
        ]);

        DokumenEviden::create([
            'id_klaim' => $klaim16->id,
            'nama_berkas' => 'laporan_manfaat.pdf',
            'path_penyimpanan' => 'eviden/manfaat.pdf',
            'mime_type' => 'pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_manfaat_1',
            'status_proses' => 'Selesai',
            'waktu_unggah' => now(),
            'slot' => 'kemanfaatan_bukti',
        ]);

        // 2. Integrasi Layanan (Indikator 13)
        $ind13 = Indikator::create([
            'nomor_urut' => 13,
            'nama' => 'Integrasi Layanan',
            'bobot' => 2,
            'tahun_berlaku' => 2026,
            'wajib' => false,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $param13 = Parameter::create([
            'id_indikator' => $ind13->id,
            'level_bintang' => 2,
            'kriteria_teks' => 'Layanan terintegrasi dalam satu unit',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [
                ['kode' => 'integrasi_daring', 'label' => 'Picscreen dukungan aplikasi/medsos terintegrasi', 'format' => ['pdf'], 'min' => 0],
                ['kode' => 'integrasi_luring', 'label' => 'Dokumen program/data terintegrasi', 'format' => ['pdf'], 'min' => 0],
            ],
        ]);

        $klaim13 = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $ind13->id,
            'id_parameter' => $param13->id,
            'status_klaim' => 'Dalam Verifikasi',
        ]);

        DokumenEviden::create([
            'id_klaim' => $klaim13->id,
            'nama_berkas' => 'integrasi_screen.pdf',
            'path_penyimpanan' => 'eviden/integrasi.pdf',
            'mime_type' => 'pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_integrasi_1',
            'status_proses' => 'Selesai',
            'waktu_unggah' => now(),
            'slot' => 'integrasi_daring',
        ]);

        // Uji Tampilan Inovator
        $resInov16 = $this->actingAs($this->inovator)->get(route('inovator.inovasi.klaim', [$this->inovasi->id, $ind16->id]));
        $resInov16->assertStatus(200);
        $resInov16->assertSee('kemanfaatan_bukti');
        $resInov16->assertSee('Daftar penerima manfaat');

        $resInov13 = $this->actingAs($this->inovator)->get(route('inovator.inovasi.klaim', [$this->inovasi->id, $ind13->id]));
        $resInov13->assertStatus(200);
        $resInov13->assertSee('integrasi_daring');
        $resInov13->assertSee('integrasi_luring');

        // Uji Tampilan Verifikator
        $resVerif16 = $this->actingAs($this->verifikator)->get(route('verifikator.klaim.show', $klaim16->id));
        $resVerif16->assertStatus(200);
        $resVerif16->assertSee('Daftar penerima manfaat / laporan belanja / rekapitulasi / laporan keuangan');

        $resVerif13 = $this->actingAs($this->verifikator)->get(route('verifikator.klaim.show', $klaim13->id));
        $resVerif13->assertStatus(200);
        $resVerif13->assertSee('Picscreen dukungan aplikasi/medsos terintegrasi');
        $resVerif13->assertSee('Dokumen program/data terintegrasi');
    }

    public function test_f_tampilan_n_min_verifikator_mengikuti_min_baru()
    {
        // Setup Indikator 3 Dukungan Anggaran B3 (min 3)
        $ind3 = Indikator::create([
            'nomor_urut' => 3,
            'nama' => 'Dukungan Anggaran',
            'bobot' => 2,
            'tahun_berlaku' => 2026,
            'wajib' => true,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $paramB3 = Parameter::create([
            'id_indikator' => $ind3->id,
            'level_bintang' => 3,
            'kriteria_teks' => 'Anggaran di T-0, T-1 dan T-2',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 3,
            'slot_eviden' => [
                ['kode' => 'anggaran_t0_t1_t2', 'label' => 'Dokumen Anggaran', 'format' => ['pdf'], 'min' => 3, 'per_tahun' => true],
            ],
        ]);

        $klaim3 = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $ind3->id,
            'id_parameter' => $paramB3->id,
            'status_klaim' => 'Dalam Verifikasi',
        ]);

        // Cek tampilan saat 0 berkas di slot: slot menampilkan 0/3 berkas dan ketentuan berkas Min. 3 dokumen
        // Note: jika 0 berkas pada seluruh klaim, view menampilkan "Belum ada berkas yang diunggah"
        // Tambahkan 1 berkas pada slot anggaran
        DokumenEviden::create([
            'id_klaim' => $klaim3->id,
            'nama_berkas' => 'anggaran-2026.pdf',
            'path_penyimpanan' => 'eviden/anggaran.pdf',
            'mime_type' => 'pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_anggaran_1',
            'status_proses' => 'Selesai',
            'waktu_unggah' => now(),
            'slot' => 'anggaran_t0_t1_t2',
            'tahun_eviden' => 2026,
        ]);

        $res = $this->actingAs($this->verifikator)->get(route('verifikator.klaim.show', $klaim3->id));
        $res->assertStatus(200);
        $res->assertSee('Min. 3 dokumen');
        $res->assertSee('1/3 berkas');

        // Setup Indikator 5 Integrasi RKPD B2 (min 2)
        $ind5 = Indikator::create([
            'nomor_urut' => 5,
            'nama' => 'Integrasi Program Dan Kegiatan Inovasi Dalam RKPD',
            'bobot' => 2,
            'tahun_berlaku' => 2026,
            'wajib' => false,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $param5B2 = Parameter::create([
            'id_indikator' => $ind5->id,
            'level_bintang' => 2,
            'kriteria_teks' => 'RKPD T-1 dan T-2',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 2,
            'slot_eviden' => [
                ['kode' => 'rkpd_t1_t2_both', 'label' => 'Dokumen RKPD', 'format' => ['pdf'], 'min' => 2, 'per_tahun' => true],
            ],
        ]);

        $klaim5 = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $ind5->id,
            'id_parameter' => $param5B2->id,
            'status_klaim' => 'Dalam Verifikasi',
        ]);

        DokumenEviden::create([
            'id_klaim' => $klaim5->id,
            'nama_berkas' => 'rkpd-2025.pdf',
            'path_penyimpanan' => 'eviden/rkpd.pdf',
            'mime_type' => 'pdf',
            'ukuran_byte' => 1024,
            'hash_sha256' => 'hash_rkpd_1',
            'status_proses' => 'Selesai',
            'waktu_unggah' => now(),
            'slot' => 'rkpd_t1_t2_both',
            'tahun_eviden' => 2025,
        ]);

        $res5 = $this->actingAs($this->verifikator)->get(route('verifikator.klaim.show', $klaim5->id));
        $res5->assertStatus(200);
        $res5->assertSee('Min. 2 dokumen');
        $res5->assertSee('1/2 berkas');
    }
}
