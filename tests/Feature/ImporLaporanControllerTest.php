<?php

namespace Tests\Feature;

use App\Models\Inovasi;
use App\Models\User;
use App\Models\Opd;
use App\Models\ImporLaporan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ImporLaporanControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        \Spatie\Permission\Models\Role::create(['name' => 'Inovator']);
        
        // Setup dasar: OPD dan User
        $this->opd1 = Opd::create(['nama_opd' => 'OPD 1']);
        $this->opd2 = Opd::create(['nama_opd' => 'OPD 2']);
        
        $this->user1 = User::create(['name' => 'User 1', 'email' => 'u1@test.com', 'password' => bcrypt('password'), 'id_opd' => $this->opd1->id]);
        $this->user1->assignRole('Inovator');
        
        $this->user2 = User::create(['name' => 'User 2', 'email' => 'u2@test.com', 'password' => bcrypt('password'), 'id_opd' => $this->opd2->id]);
        $this->user2->assignRole('Inovator');
        
        $this->inovasi1 = Inovasi::create(['nama_inovasi' => 'Inovasi 1', 'id_pengguna' => $this->user1->id, 'opd_pengusul' => $this->opd1->id, 'id_opd' => $this->opd1->id, 'tahun_ukur' => 2024, 'tahapan' => 'Implementasi']);
    }

    public static function routeProvider()
    {
        return [
            ['GET', 'inovator.inovasi.impor.create', false],
            ['POST', 'inovator.inovasi.impor.store', false],
            ['GET', 'inovator.impor-laporan.konfirmasi', true],
            ['POST', 'inovator.impor-laporan.proses', true],
            ['GET', 'inovator.impor-laporan.show', true],
        ];
    }

    #[DataProvider('routeProvider')]
    public function test_otorisasi_per_rute($method, $routeName, $needsImporId)
    {
        $this->actingAs($this->user2);
        
        $param = $needsImporId ? 999 : $this->inovasi1->id;

        // Jika rute butuh impor ID, kita buat dummy impor milik inovasi1
        if ($needsImporId) {
            $impor = ImporLaporan::create([
                'id_inovasi' => $this->inovasi1->id,
                'id_pengguna' => $this->user1->id,
                'nama_berkas' => 'test.pdf',
                'status' => 'menunggu_konfirmasi',
                'path_privat' => 'test/test.pdf',
                'hash_sha256' => 'testhash'
            ]);
            $param = $impor->id;
        }

        if ($method === 'GET') {
            $response = $this->get(route($routeName, $param));
        } else {
            $response = $this->post(route($routeName, $param), []);
        }

        $response->assertStatus(403);
    }

    public function test_berkas_bukan_pdf_valid_ditolak()
    {
        $this->actingAs($this->user1);
        Storage::fake('local');

        // Berkas EXE dengan nama PDF
        $file = UploadedFile::fake()->createWithContent('laporan.pdf', 'MZ\x90\x00\x03\x00\x00\x00');
        
        $response = $this->post(route('inovator.inovasi.impor.store', $this->inovasi1->id), [
            'laporan_pdf' => $file
        ]);
        if ($response->status() !== 302) {
            $response->dump();
        }

        $response->assertSessionHasErrors(['laporan_pdf']);
        $this->assertDatabaseCount('impor_laporans', 0);
    }

    public function test_gagal_bila_python_tidak_ada()
    {
        $this->actingAs($this->user1);
        Storage::fake('local');
        $file = UploadedFile::fake()->createWithContent('laporan.pdf', '%PDF-1.4');

        // Override config python_bin
        config(['impor_laporan.python_bin' => 'invalid_python_binary_xyz']);

        $response = $this->post(route('inovator.inovasi.impor.store', $this->inovasi1->id), [
            'laporan_pdf' => $file
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('Gagal memproses PDF', session('error'));

        $impor = ImporLaporan::first();
        $this->assertEquals('gagal', $impor->status);
        $this->assertNotEmpty($impor->pesan_galat);
    }

    public function test_nomor_registrasi_berbeda_minta_persetujuan_di_layar_konfirmasi()
    {
        $this->actingAs($this->user1);
        $this->inovasi1->update(['nomor_registrasi_bskdn' => '12345']);

        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi1->id,
            'id_pengguna' => $this->user1->id,
            'nama_berkas' => 'test.pdf',
            'status' => 'menunggu_konfirmasi',
            'nomor_registrasi_laporan' => '99999',
            'path_privat' => 'test/test.pdf',
            'hash_sha256' => 'testhash'
        ]);

        $response = $this->get(route('inovator.impor-laporan.konfirmasi', $impor->id));
        $response->assertStatus(200);
        
        // Memeriksa variabel view ada nomor berbeda
        $response->assertViewHas('nomorBerbeda', true);
        $response->assertSee('99999');
    }

    public function test_batas_60_tautan_ditampilkan_di_konfirmasi()
    {
        $this->actingAs($this->user1);
        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi1->id,
            'id_pengguna' => $this->user1->id,
            'nama_berkas' => 'test.pdf',
            'status' => 'menunggu_konfirmasi',
            'path_privat' => 'test.pdf',
            'hash_sha256' => 'testhash'
        ]);

        $baris = \App\Models\ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 1,
            'nama_indikator_laporan' => 'Indikator Test',
            'status_pemetaan' => 'otomatis',
            'dikonfirmasi' => false,
        ]);

        for ($i = 0; $i < 65; $i++) {
            \App\Models\ImporBukti::create([
                'id_impor_baris' => $baris->id,
                'label_bukti' => 'Bukti ' . $i,
                'url_bukti' => 'https://test.com/' . $i,
                'status_unduh' => 'menunggu'
            ]);
        }

        $response = $this->get(route('inovator.impor-laporan.konfirmasi', $impor->id));
        $response->assertStatus(200);
        $response->assertViewHas('totalTautan', 65);
        $response->assertSee('Laporan Melebihi Batas Tautan');
        $response->assertSee('Sistem dibatasi hanya akan memproses');
    }

    public function test_gelombang_2_fungsionalitas()
    {
        $this->actingAs($this->user1);

        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi1->id,
            'id_pengguna' => $this->user1->id,
            'nama_berkas' => 'test.pdf',
            'status' => 'menunggu_konfirmasi',
            'nomor_registrasi_laporan' => '12345',
            'path_privat' => 'test/test.pdf',
            'hash_sha256' => 'testhash'
        ]);

        $indikator15 = \App\Models\Indikator::create(['nomor_urut' => 15, 'nama' => 'Alat Kerja', 'bobot' => 2, 'tahun_berlaku' => 2024, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        \App\Models\Parameter::create(['id_indikator' => $indikator15->id, 'level_bintang' => 1, 'kriteria_teks' => 'Terdapat manual book Alat Kerja', 'tahun_berlaku' => 2024, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        
        $barisTersedia = \App\Models\ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 1,
            'nama_indikator_laporan' => 'Alat Kerja',
            'id_indikator_terpetakan' => $indikator15->id,
            'status_pemetaan' => 'otomatis',
            'dikonfirmasi' => false,
            'teks_informasi' => 'Terdapat manual book Alat Kerja'
        ]);

        $buktiTersedia = \App\Models\ImporBukti::create([
            'id_impor_baris' => $barisTersedia->id,
            'label_bukti' => 'Bukti Alat',
            'url_bukti' => 'https://youtube.com/watch?v=123',
            'status_unduh' => 'menunggu',
            'tahun_diklaim' => '2024'
        ]);

        $barisTidakTersedia = \App\Models\ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 2,
            'nama_indikator_laporan' => 'Ketersediaan SDM',
            'status_pemetaan' => 'tidak_tersedia',
            'dikonfirmasi' => false,
            'teks_informasi' => 'Tidak Tersedia'
        ]);

        $response = $this->post(route('inovator.impor-laporan.proses', $impor->id), [
            'baris' => [
                [
                    'id' => $barisTersedia->id,
                    'pilih' => 1,
                    'indikator_id_terpetakan' => '15',
                    'parameter_bintang_terpetakan' => 1
                ],
                [
                    'id' => $barisTidakTersedia->id,
                    'pilih' => 1,
                    'indikator_id_terpetakan' => '2'
                ]
            ]
        ]);

        $response->assertRedirect(route('inovator.impor-laporan.show', $impor->id));
        
        $this->assertDatabaseHas('impor_barises', [
            'id' => $barisTersedia->id,
            'dikonfirmasi' => 1
        ]);
        
        $this->assertDatabaseHas('impor_barises', [
            'id' => $barisTidakTersedia->id,
            'dikonfirmasi' => 0
        ]);

        $klaimCount = \App\Models\KlaimIndikator::where('id_inovasi', $this->inovasi1->id)->count();
        $this->assertEquals(1, $klaimCount);
    }

    public function test_coba_lagi_mengembalikan_status_menunggu()
    {
        $this->actingAs($this->user1);
        \Illuminate\Support\Facades\Queue::fake();

        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi1->id,
            'id_pengguna' => $this->user1->id,
            'nama_berkas' => 'test.pdf',
            'status' => 'selesai',
            'path_privat' => 'test/test.pdf',
            'hash_sha256' => 'testhash'
        ]);

        $indikator = \App\Models\Indikator::create(['nomor_urut' => 1, 'nama' => 'Indikator Test', 'bobot' => 2, 'tahun_berlaku' => 2024, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        \App\Models\Parameter::create(['id_indikator' => $indikator->id, 'level_bintang' => 1, 'kriteria_teks' => 'test', 'tahun_berlaku' => 2024, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);

        $baris = \App\Models\ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 1,
            'nama_indikator_laporan' => 'Alat Kerja',
            'status_pemetaan' => 'otomatis',
            'id_indikator_terpetakan' => $indikator->id,
            'dikonfirmasi' => true,
        ]);

        $bukti = \App\Models\ImporBukti::create([
            'id_impor_baris' => $baris->id,
            'label_bukti' => 'Bukti Alat',
            'url_bukti' => 'https://test.com/fail.pdf',
            'status_unduh' => 'gagal',
            'pesan' => 'Koneksi timeout'
        ]);

        $response = $this->post(route('inovator.impor-laporan.retry-bukti', [$impor->id, $bukti->id]));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('impor_buktis', [
            'id' => $bukti->id,
            'status_unduh' => 'menunggu',
            'pesan' => null
        ]);
    }

    public function test_jumlah_bukti_db_sama_dengan_parser()
    {
        $this->actingAs($this->user1);

        // Generate synthetic PDF
        \Illuminate\Support\Facades\Process::run('python ' . base_path('tests/fixtures/generate_synthetic_pdf.py'));
        $path = base_path('tests/fixtures/sintetis.pdf');

        $file = new UploadedFile($path, 'sintetis.pdf', 'application/pdf', null, true);

        $response = $this->post(route('inovator.inovasi.impor.store', $this->inovasi1->id), [
            'laporan_pdf' => $file
        ]);

        $response->assertRedirect();
        
        $impor = ImporLaporan::latest()->first();
        $this->assertNotNull($impor);

        // Parse returns 47 unique URLs
        $dbBuktiCount = \App\Models\ImporBukti::whereHas('baris', function($q) use($impor) {
            $q->where('id_impor', $impor->id);
        })->distinct('url_bukti')->count('url_bukti');

        $this->assertEquals(47, $dbBuktiCount);
    }

    public function test_pemda_dibaca_dari_laporan_dan_laporan_pemda_lain_diberi_peringatan()
    {
        $this->actingAs($this->user1);
        config(['screening_aturan.pemda_asal' => 'Kota Makassar']);
        $file = new UploadedFile(base_path('tests/fixtures/laporan_format_lama.pdf'), 'format_lama.pdf', 'application/pdf', null, true);

        $this->post(route('inovator.inovasi.impor.store', $this->inovasi1->id), ['laporan_pdf' => $file])->assertRedirect();

        $impor = ImporLaporan::latest('id')->first();
        $this->assertSame('Kabupaten Contoh', $impor->pemda_laporan);
        $this->assertSame('Kabupaten Contoh', $this->inovasi1->fresh()->pemda);

        $this->get(route('inovator.impor-laporan.konfirmasi', $impor->id))
            ->assertOk()
            ->assertSee('Laporan dari Pemerintah Daerah Lain')
            ->assertSee('Kabupaten Contoh');
    }

    public function test_pemda_yang_sudah_ada_tidak_ditimpa_dan_pemda_sama_tanpa_peringatan()
    {
        $this->actingAs($this->user1);
        config(['screening_aturan.pemda_asal' => 'Pemerintah Kabupaten Contoh']);
        $this->inovasi1->update(['pemda' => 'Kota Lain']);
        $file = new UploadedFile(base_path('tests/fixtures/laporan_format_lama.pdf'), 'format_lama.pdf', 'application/pdf', null, true);

        $this->post(route('inovator.inovasi.impor.store', $this->inovasi1->id), ['laporan_pdf' => $file])->assertRedirect();

        $impor = ImporLaporan::latest('id')->first();
        $this->assertSame('Kota Lain', $this->inovasi1->fresh()->pemda);
        $this->get(route('inovator.impor-laporan.konfirmasi', $impor->id))
            ->assertOk()
            ->assertDontSee('Laporan dari Pemerintah Daerah Lain');
    }

    public function test_tahun_ukur_berbeda_dengan_tahun_iga_diberi_peringatan()
    {
        $this->actingAs($this->user1);
        config(['screening_aturan.tahun_iga' => 2026]);
        $file = new UploadedFile(base_path('tests/fixtures/laporan_format_lama.pdf'), 'format_lama.pdf', 'application/pdf', null, true);
        $this->post(route('inovator.inovasi.impor.store', $this->inovasi1->id), ['laporan_pdf' => $file])->assertRedirect();
        $impor = ImporLaporan::latest('id')->first();

        $this->get(route('inovator.impor-laporan.konfirmasi', $impor->id))
            ->assertOk()
            ->assertSee('Tahun Ukur Berbeda dengan Tahun Penilaian');

        $this->inovasi1->update(['tahun_ukur' => 2026]);
        $this->get(route('inovator.impor-laporan.konfirmasi', $impor->id))
            ->assertOk()
            ->assertDontSee('Tahun Ukur Berbeda dengan Tahun Penilaian');
    }

    public function test_ringkasan_dengan_hanya_duplikat_tanpa_tombol_coba_lagi()
    {
        $this->actingAs($this->user1);

        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi1->id,
            'id_pengguna' => $this->user1->id,
            'nama_berkas' => 'test_duplikat.pdf',
            'status' => 'selesai',
            'path_privat' => 'test/test_duplikat.pdf',
            'hash_sha256' => 'testhashduplikat'
        ]);

        $indikator = \App\Models\Indikator::create([
            'nomor_urut' => 10,
            'nama' => 'Indikator Duplikat',
            'bobot' => 2,
            'tahun_berlaku' => 2024,
            'wajib' => false,
            'sumber_data' => 'opd',
            'is_active' => true
        ]);

        $baris = \App\Models\ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 1,
            'nama_indikator_laporan' => 'Indikator Duplikat',
            'status_pemetaan' => 'otomatis',
            'id_indikator_terpetakan' => $indikator->id,
            'dikonfirmasi' => true,
        ]);

        \App\Models\ImporBukti::create([
            'id_impor_baris' => $baris->id,
            'label_bukti' => 'Bukti Duplikat',
            'url_bukti' => 'https://test.com/dup.pdf',
            'status_unduh' => 'duplikat',
            'pesan' => 'Berkas sama sudah ada di sistem'
        ]);

        $response = $this->get(route('inovator.impor-laporan.show', $impor->id));
        $response->assertStatus(200);

        // Verifikasi hitungan: Duplikat = 1, Ditolak/Gagal = 0
        $response->assertViewHas('totalBukti', 1);
        $response->assertViewHas('selesaiBukti', 1);
        $response->assertViewHas('statusCounts', function ($counts) {
            return $counts['duplikat'] === 1 && $counts['gagal'] === 0 && $counts['berhasil'] === 0;
        });

        // Verifikasi badge dan teks di halaman
        $response->assertSee('1 Duplikat');
        $response->assertSee('0 Ditolak/Gagal');
        $response->assertSee('Selesai');
        $response->assertDontSee('Coba Lagi Semua yang Gagal');
        $response->assertDontSee('berkas ditolak/gagal');
    }

    public function test_ringkasan_campuran_berhasil_gagal_duplikat()
    {
        $this->actingAs($this->user1);

        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi1->id,
            'id_pengguna' => $this->user1->id,
            'nama_berkas' => 'test_campuran.pdf',
            'status' => 'selesai',
            'path_privat' => 'test/test_campuran.pdf',
            'hash_sha256' => 'testhashcampuran'
        ]);

        $indikator = \App\Models\Indikator::create([
            'nomor_urut' => 11,
            'nama' => 'Indikator Campuran',
            'bobot' => 2,
            'tahun_berlaku' => 2024,
            'wajib' => false,
            'sumber_data' => 'opd',
            'is_active' => true
        ]);

        $baris = \App\Models\ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 1,
            'nama_indikator_laporan' => 'Indikator Campuran',
            'status_pemetaan' => 'otomatis',
            'id_indikator_terpetakan' => $indikator->id,
            'dikonfirmasi' => true,
        ]);

        // 2 Berhasil
        \App\Models\ImporBukti::create(['id_impor_baris' => $baris->id, 'label_bukti' => 'Bukti 1', 'url_bukti' => 'https://test.com/1.pdf', 'status_unduh' => 'berhasil']);
        \App\Models\ImporBukti::create(['id_impor_baris' => $baris->id, 'label_bukti' => 'Bukti 2', 'url_bukti' => 'https://test.com/2.pdf', 'status_unduh' => 'berhasil']);
        // 1 Tautan Saja
        \App\Models\ImporBukti::create(['id_impor_baris' => $baris->id, 'label_bukti' => 'Bukti 3', 'url_bukti' => 'https://youtube.com/watch?v=1', 'status_unduh' => 'tautan_saja']);
        // 1 Perlu Login
        \App\Models\ImporBukti::create(['id_impor_baris' => $baris->id, 'label_bukti' => 'Bukti 4', 'url_bukti' => 'https://test.com/login.pdf', 'status_unduh' => 'perlu_login']);
        // 1 Duplikat
        \App\Models\ImporBukti::create(['id_impor_baris' => $baris->id, 'label_bukti' => 'Bukti 5', 'url_bukti' => 'https://test.com/dup.pdf', 'status_unduh' => 'duplikat']);
        // 1 Gagal
        \App\Models\ImporBukti::create(['id_impor_baris' => $baris->id, 'label_bukti' => 'Bukti 6', 'url_bukti' => 'https://test.com/fail.pdf', 'status_unduh' => 'gagal']);
        // 1 Ditolak
        \App\Models\ImporBukti::create(['id_impor_baris' => $baris->id, 'label_bukti' => 'Bukti 7', 'url_bukti' => 'https://test.com/reject.exe', 'status_unduh' => 'ditolak']);

        $response = $this->get(route('inovator.impor-laporan.show', $impor->id));
        $response->assertStatus(200);

        // Verifikasi hitungan per kategori
        $response->assertViewHas('totalBukti', 7);
        $response->assertViewHas('selesaiBukti', 7);
        $response->assertViewHas('statusCounts', function ($counts) {
            $sum = $counts['berhasil'] + $counts['tautan_saja'] + $counts['perlu_login'] + $counts['duplikat'] + $counts['gagal'];
            return $counts['berhasil'] === 2
                && $counts['tautan_saja'] === 1
                && $counts['perlu_login'] === 1
                && $counts['duplikat'] === 1
                && $counts['gagal'] === 2 // 1 gagal + 1 ditolak
                && $sum === 7;
        });

        // Verifikasi elemen halaman
        $response->assertSee('2 Berhasil');
        $response->assertSee('1 Tautan Saja');
        $response->assertSee('1 Perlu Login');
        $response->assertSee('1 Duplikat');
        $response->assertSee('2 Ditolak/Gagal');

        // Tombol Coba Lagi muncul karena ada gagal/ditolak
        $response->assertSee('Coba Lagi Semua yang Gagal');

        // Banner Selesai menampilkan peringatan jumlah gagal secara jujur
        $response->assertSee('2 berkas ditolak/gagal');
    }
}
