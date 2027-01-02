<?php

namespace Tests\Feature;

use App\Models\DokumenEviden;
use App\Models\ImporBaris;
use App\Models\ImporLaporan;
use App\Models\Indikator;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Models\Opd;
use App\Models\Parameter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VerifikatorDetailKlaimTest extends TestCase
{
    use RefreshDatabase;

    protected User $verifikator;
    protected User $inovator;
    protected User $inovatorLain;
    protected User $admin;
    protected Opd $opd;
    protected Inovasi $inovasi;
    protected Inovasi $inovasiLain;
    protected Indikator $indikator;
    protected Parameter $parameter;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Inovator']);
        Role::firstOrCreate(['name' => 'Verifikator']);

        $this->opd = Opd::create([
            'nama_opd' => 'Dinas Komunikasi dan Informatika',
            'singkatan' => 'DISKOMINFO',
        ]);

        $this->verifikator = User::factory()->create([
            'name' => 'Verifikator Utama',
            'email' => 'verifikator@makassar.go.id',
            'id_opd' => $this->opd->id,
        ]);
        $this->verifikator->assignRole('Verifikator');

        $this->inovator = User::factory()->create([
            'name' => 'Inovator Asli',
            'email' => 'inovator@makassar.go.id',
            'id_opd' => $this->opd->id,
        ]);
        $this->inovator->assignRole('Inovator');

        $this->inovatorLain = User::factory()->create([
            'name' => 'Inovator Lain',
            'email' => 'inovatorlain@makassar.go.id',
            'id_opd' => $this->opd->id,
        ]);
        $this->inovatorLain->assignRole('Inovator');

        $this->admin = User::factory()->create([
            'name' => 'Admin Sistem',
            'email' => 'admin@makassar.go.id',
            'id_opd' => $this->opd->id,
        ]);
        $this->admin->assignRole('Admin');

        $this->inovasi = Inovasi::create([
            'nama_inovasi' => 'Sistem Verifikasi Inovasi',
            'tahapan' => 'Implementasi',
            'inisiator' => 'OPD',
            'jenis_inovasi' => 'Digital',
            'bentuk_inovasi' => 'Inovasi Pelayanan Publik',
            'rancang_bangun' => 'Rancang bangun sistem verifikasi',
            'tujuan' => 'Tujuan inovasi verifikasi',
            'manfaat' => 'Manfaat inovasi verifikasi',
            'hasil' => 'Hasil inovasi verifikasi',
            'waktu_uji_coba' => '2025-01-01',
            'waktu_penerapan' => '2025-06-01',
            'id_pengguna' => $this->inovator->id,
            'opd_pengusul' => $this->opd->id,
            'id_opd' => $this->opd->id,
            'tahun_ukur' => 2026,
            'status' => 'Draft',
        ]);

        $this->inovasiLain = Inovasi::create([
            'nama_inovasi' => 'Inovasi OPD Lain',
            'tahapan' => 'Implementasi',
            'inisiator' => 'OPD',
            'jenis_inovasi' => 'Digital',
            'bentuk_inovasi' => 'Inovasi Pelayanan Publik',
            'rancang_bangun' => 'Deskripsi inovasi lain',
            'tujuan' => 'Tujuan inovasi lain',
            'manfaat' => 'Manfaat inovasi lain',
            'hasil' => 'Hasil inovasi lain',
            'waktu_uji_coba' => '2025-01-01',
            'waktu_penerapan' => '2025-06-01',
            'id_pengguna' => $this->inovatorLain->id,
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

        $this->parameter = Parameter::create([
            'id_indikator' => $this->indikator->id,
            'level_bintang' => 3,
            'kriteria_teks' => 'Peraturan Daerah tentang Inovasi Daerah',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [
                ['kode' => 'perda', 'label' => 'Salinan Perda', 'format' => ['pdf'], 'min' => 1],
            ],
        ]);
    }

    /**
     * 5.a: Detail klaim hasil impor menampilkan asal "Impor laporan", tautan sumber (sebagai teks), dan SHA-256.
     */
    public function test_detail_klaim_hasil_impor_menampilkan_asal_tautan_sumber_dan_sha256(): void
    {
        $impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi->id,
            'id_pengguna' => $this->inovator->id,
            'nama_berkas' => 'laporan_genting.pdf',
            'status' => 'selesai',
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

        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => $this->parameter->id,
            'status_klaim' => 'Dalam Verifikasi',
        ]);

        $sha256 = 'abc123456789def0123456789abcdef0123456789abcdef0123456789abcdef0';
        $urlSumber = 'https://indeks.inovasi.bskdn.kemendagri.go.id/storage_bskdn/perda_2026.pdf';

        $dokumen = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'perda_makassar.pdf',
            'path_penyimpanan' => 'eviden/impor/perda_makassar.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 204800,
            'hash_sha256' => $sha256,
            'jumlah_halaman' => 1,
            'tahun_eviden' => 2026,
            'boleh_keluar_lingkungan' => false,
            'status_proses' => 'Selesai',
            'waktu_unggah' => now(),
            'sumber_eviden' => 'impor_laporan',
            'url_sumber' => $urlSumber,
            'id_impor' => $impor->id,
            'id_impor_baris' => $baris->id,
            'is_diimpor' => true,
            'slot' => 'perda',
        ]);

        $response = $this->actingAs($this->verifikator)
            ->get(route('verifikator.klaim.show', $klaim));

        $response->assertStatus(200);
        $response->assertSee('Impor laporan');
        $response->assertSee($urlSumber);
        // Tautan sumber tidak boleh berupa clickable link <a href="url">
        $response->assertDontSee('<a href="' . $urlSumber . '"', false);
        $response->assertSee('SHA-256');
        $response->assertSee(substr($sha256, 0, 12));
    }

    /**
     * 5.b: Detail klaim unggah manual menampilkan asal "Unggah manual".
     */
    public function test_detail_klaim_unggah_manual_menampilkan_asal_unggah_manual(): void
    {
        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => $this->parameter->id,
            'status_klaim' => 'Dalam Verifikasi',
        ]);

        $dokumen = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'perda_manual.pdf',
            'path_penyimpanan' => 'eviden/manual/perda_manual.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 153600,
            'hash_sha256' => 'fedcba9876543210fedcba9876543210fedcba9876543210fedcba9876543210',
            'jumlah_halaman' => 1,
            'tahun_eviden' => 2026,
            'boleh_keluar_lingkungan' => false,
            'status_proses' => 'Selesai',
            'waktu_unggah' => now(),
            'sumber_eviden' => 'unggah_manual',
            'is_diimpor' => false,
            'id_impor_baris' => null,
            'slot' => 'perda',
        ]);

        $response = $this->actingAs($this->verifikator)
            ->get(route('verifikator.klaim.show', $klaim));

        $response->assertStatus(200);
        $response->assertSee('Unggah manual');
    }

    /**
     * 5.c: Klaim tanpa parameter tetap 200 dan menampilkan "Bintang belum dipilih".
     */
    public function test_klaim_tanpa_parameter_tetap_200_dan_menampilkan_bintang_belum_dipilih(): void
    {
        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => null,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        $response = $this->actingAs($this->verifikator)
            ->get(route('verifikator.klaim.show', $klaim));

        $response->assertStatus(200);
        $response->assertSee('Bintang belum dipilih');
        $response->assertSee('Syarat bintang');
    }

    /**
     * 5.d: Panel screening berisi teks "Belum tersedia" dan tidak berisi kata "skor" maupun "keyakinan".
     */
    public function test_panel_screening_berisi_teks_belum_tersedia_dan_tidak_berisi_skor_maupun_keyakinan(): void
    {
        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => $this->parameter->id,
            'status_klaim' => 'Dalam Verifikasi',
        ]);

        $response = $this->actingAs($this->verifikator)
            ->get(route('verifikator.klaim.show', $klaim));

        $response->assertStatus(200);
        $response->assertSee('Hasil screening otomatis');
        $response->assertSee('Belum tersedia');
        $response->assertDontSee('skor');
        $response->assertDontSee('keyakinan');
    }

    /**
     * 5.e: Verifikator: pratinjau/unduh berkas klaim terkirim = 200; klaim draft = 403 atau 404.
     */
    public function test_verifikator_pratinjau_dan_unduh_berkas_klaim_terkirim_200_klaim_draft_403(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('eviden/terkirim.pdf', "%PDF-1.4\nTest PDF content terkirim");
        Storage::disk('public')->put('eviden/draft.pdf', "%PDF-1.4\nTest PDF content draft");

        // Klaim terkirim
        $klaimTerkirim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => $this->parameter->id,
            'status_klaim' => 'Dalam Verifikasi',
        ]);
        $dokTerkirim = DokumenEviden::create([
            'id_klaim' => $klaimTerkirim->id,
            'nama_berkas' => 'terkirim.pdf',
            'path_penyimpanan' => 'eviden/terkirim.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 100,
            'hash_sha256' => hash('sha256', 'terkirim'),
        ]);

        // Klaim draft
        $klaimDraft = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => null,
            'status_klaim' => 'Menunggu Eviden',
        ]);
        $dokDraft = DokumenEviden::create([
            'id_klaim' => $klaimDraft->id,
            'nama_berkas' => 'draft.pdf',
            'path_penyimpanan' => 'eviden/draft.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 100,
            'hash_sha256' => hash('sha256', 'draft'),
        ]);

        // Verifikator mengakses berkas klaim terkirim -> 200
        $this->actingAs($this->verifikator)
            ->get(route('verifikator.berkas.pratinjau', $dokTerkirim))
            ->assertStatus(200);

        $this->actingAs($this->verifikator)
            ->get(route('verifikator.berkas.unduh', $dokTerkirim))
            ->assertStatus(200);

        // Verifikator mengakses berkas klaim draft -> 403
        $this->actingAs($this->verifikator)
            ->get(route('verifikator.berkas.pratinjau', $dokDraft))
            ->assertStatus(403);

        $this->actingAs($this->verifikator)
            ->get(route('verifikator.berkas.unduh', $dokDraft))
            ->assertStatus(403);
    }

    /**
     * 5.f: Inovator lain = 403; pemilik berkas dan Admin = 200.
     */
    public function test_akses_berkas_oleh_inovator_lain_dan_role_lain_mendapat_403(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('eviden/private.pdf', "%PDF-1.4\nTest PDF content private");

        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => $this->parameter->id,
            'status_klaim' => 'Menunggu Eviden',
        ]);
        $dokumen = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'private.pdf',
            'path_penyimpanan' => 'eviden/private.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 100,
            'hash_sha256' => hash('sha256', 'private'),
        ]);

        // Inovator pemilik inovasi dapat mengakses berkasnya sendiri -> 200
        $this->actingAs($this->inovator)
            ->get(route('verifikator.berkas.pratinjau', $dokumen))
            ->assertStatus(200);

        // Inovator lain (bukan pemilik) -> 403
        $this->actingAs($this->inovatorLain)
            ->get(route('verifikator.berkas.pratinjau', $dokumen))
            ->assertStatus(403);

        $this->actingAs($this->inovatorLain)
            ->get(route('verifikator.berkas.unduh', $dokumen))
            ->assertStatus(403);

        // Admin -> 200: SRS Tabel 21, Admin melihat seluruh dokumen (baca saja; Tahap 8E).
        $this->actingAs($this->admin)
            ->get(route('verifikator.berkas.pratinjau', $dokumen))
            ->assertStatus(200);

        $this->actingAs($this->admin)
            ->get(route('verifikator.berkas.unduh', $dokumen))
            ->assertStatus(200);
    }

    /**
     * 5.g: Berkas bukan pdf/jpg/png disajikan sebagai attachment.
     */
    public function test_berkas_bukan_pdf_jpg_png_disajikan_sebagai_attachment(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('eviden/arsip.txt', "Teks biasa tanpa signature gambar/pdf");
        Storage::disk('public')->put('eviden/dokumen.pdf', "%PDF-1.4\nSignature valid PDF");

        $klaim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikator->id,
            'id_parameter' => $this->parameter->id,
            'status_klaim' => 'Dalam Verifikasi',
        ]);

        $dokumenTxt = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'arsip.txt',
            'path_penyimpanan' => 'eviden/arsip.txt',
            'mime_type' => 'text/plain',
            'ukuran_byte' => 50,
            'hash_sha256' => hash('sha256', 'arsip'),
        ]);

        $dokumenPdf = DokumenEviden::create([
            'id_klaim' => $klaim->id,
            'nama_berkas' => 'dokumen.pdf',
            'path_penyimpanan' => 'eviden/dokumen.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 50,
            'hash_sha256' => hash('sha256', 'pdf'),
        ]);

        // File TXT disajikan sebagai attachment
        $responseTxt = $this->actingAs($this->verifikator)
            ->get(route('verifikator.berkas.pratinjau', $dokumenTxt));

        $responseTxt->assertStatus(200);
        $responseTxt->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('attachment', (string)$responseTxt->headers->get('Content-Disposition'));

        // File PDF disajikan sebagai inline
        $responsePdf = $this->actingAs($this->verifikator)
            ->get(route('verifikator.berkas.pratinjau', $dokumenPdf));

        $responsePdf->assertStatus(200);
        $responsePdf->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', (string)$responsePdf->headers->get('Content-Disposition'));
    }
}
