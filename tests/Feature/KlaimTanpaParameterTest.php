<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Inovasi;
use App\Models\KeputusanVerifikasi;
use App\Models\KlaimIndikator;
use App\Models\Notifikasi;
use App\Models\Opd;
use App\Models\Parameter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class KlaimTanpaParameterTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $inovator;

    protected User $verifikator;

    protected Opd $opd;

    protected Inovasi $inovasi;

    protected Indikator $indikatorWajib;

    protected Indikator $indikatorOpsional;

    protected Parameter $parameterWajib;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Inovator']);
        Role::firstOrCreate(['name' => 'Verifikator']);

        $this->opd = Opd::create([
            'nama_opd' => 'Dinas Pendidikan Kota Makassar',
            'singkatan' => 'DISDIK',
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'id_opd' => $this->opd->id,
        ]);
        $this->admin->assignRole('Admin');

        $this->inovator = User::factory()->create([
            'name' => 'Inovator Test',
            'email' => 'inovator@test.com',
            'id_opd' => $this->opd->id,
        ]);
        $this->inovator->assignRole('Inovator');

        $this->verifikator = User::factory()->create([
            'name' => 'Verifikator Test',
            'email' => 'verifikator@test.com',
            'id_opd' => $this->opd->id,
        ]);
        $this->verifikator->assignRole('Verifikator');

        $this->inovasi = Inovasi::create([
            'nama_inovasi' => 'Aplikasi Uji Alur B',
            'tahapan' => 'Implementasi',
            'inisiator' => 'OPD',
            'jenis_inovasi' => 'Digital',
            'bentuk_inovasi' => 'Inovasi Pelayanan Publik',
            'rancang_bangun' => 'Deskripsi rancang bangun sistem',
            'tujuan' => 'Tujuan inovasi',
            'manfaat' => 'Manfaat inovasi',
            'hasil' => 'Hasil inovasi',
            'waktu_uji_coba' => '2025-01-01',
            'waktu_penerapan' => '2025-06-01',
            'id_pengguna' => $this->inovator->id,
            'opd_pengusul' => $this->opd->id,
            'id_opd' => $this->opd->id,
            'tahun_ukur' => 2026,
            'status' => 'Draft',
        ]);

        $this->indikatorWajib = Indikator::create([
            'nomor_urut' => 1,
            'nama' => 'Regulasi Inovasi Daerah',
            'bobot' => 3,
            'tahun_berlaku' => 2026,
            'wajib' => true,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $this->indikatorOpsional = Indikator::create([
            'nomor_urut' => 2,
            'nama' => 'Ketersediaan SDM',
            'bobot' => 2,
            'tahun_berlaku' => 2026,
            'wajib' => false,
            'sumber_data' => 'opd',
            'is_active' => true,
        ]);

        $this->parameterWajib = Parameter::create([
            'id_indikator' => $this->indikatorWajib->id,
            'level_bintang' => 3,
            'kriteria_teks' => 'Peraturan Daerah tentang Inovasi',
            'tahun_berlaku' => 2026,
            'jenis_eviden' => 'dokumen',
            'jumlah_eviden_minimum' => 1,
            'slot_eviden' => [
                ['kode' => 'perda', 'label' => 'Salinan Perda', 'format' => ['pdf'], 'min' => 1],
            ],
        ]);
    }

    /**
     * Uji 1: Inovator dapat membuka dashboard, menunggu-eviden, notifikasi, detail inovasi,
     * dan form klaim ketika ada klaim tanpa parameter (Alur B draft).
     */
    public function test_inovator_bisa_akses_halaman_dengan_klaim_tanpa_parameter(): void
    {
        $klaimDraft = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikatorWajib->id,
            'id_parameter' => null,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        Notifikasi::create([
            'id_pengguna' => $this->inovator->id,
            'id_klaim' => $klaimDraft->id,
            'kanal' => 'in_app',
            'isi' => 'Klaim Siap Dilengkapi untuk Regulasi Inovasi Daerah',
            'sudah_dibaca' => false,
            'status_kirim' => 'Terkirim',
            'waktu' => now(),
        ]);

        // Dashboard Inovator
        $this->actingAs($this->inovator)
            ->get(route('dashboard'))
            ->assertStatus(200);

        // Halaman Menunggu Eviden (sidebar inovator)
        $this->actingAs($this->inovator)
            ->get(route('inovator.menunggu-eviden'))
            ->assertStatus(200)
            ->assertSee($this->indikatorWajib->nama);

        // Halaman Notifikasi Inovator
        $this->actingAs($this->inovator)
            ->get(route('inovator.notifikasi.index'))
            ->assertStatus(200)
            ->assertSee('Klaim Siap Dilengkapi');

        // Halaman Detail Inovasi
        $this->actingAs($this->inovator)
            ->get(route('inovator.inovasi.show', $this->inovasi))
            ->assertStatus(200)
            ->assertSee($this->indikatorWajib->nama);

        // Halaman Form Klaim Indikator
        $this->actingAs($this->inovator)
            ->get(route('inovator.inovasi.klaim', [
                'inovasi' => $this->inovasi->id,
                'indikator' => $this->indikatorWajib->id,
            ]))
            ->assertStatus(200)
            ->assertSee($this->indikatorWajib->nama);
    }

    /**
     * Uji 2: Klaim tanpa parameter tidak dapat dikirim ke verifikator.
     */
    public function test_klaim_tanpa_parameter_tidak_bisa_dikirim_oleh_inovator(): void
    {
        $klaimDraft = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikatorWajib->id,
            'id_parameter' => null,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        $this->assertFalse($klaimDraft->isBintangDipilih());
        $this->assertFalse($klaimDraft->isSiapKirim());
        $this->assertEquals('Bintang belum dipilih', $klaimDraft->alasanTidakBisaKirim());

        // Kirim klaim tunggal harus ditolak
        $response = $this->actingAs($this->inovator)
            ->post(route('inovator.klaim.kirim', $klaimDraft));

        $response->assertSessionHas('error');
        $this->assertEquals('Menunggu Eviden', $klaimDraft->fresh()->status_klaim);

        // Kirim semua klaim juga tidak boleh mengubah status klaim tanpa parameter
        $responseAll = $this->actingAs($this->inovator)
            ->post(route('inovator.inovasi.kirim-semua-klaim', $this->inovasi));

        $responseAll->assertSessionHas('error');
        $this->assertEquals('Menunggu Eviden', $klaimDraft->fresh()->status_klaim);
    }

    /**
     * Uji 3: Verifikator dapat mengakses antrean klaim, detail klaim, riwayat,
     * dan laporan rekapitulasi untuk klaim yang sudah dikirim dengan parameter valid.
     */
    public function test_verifikator_bisa_akses_antrean_detail_riwayat_laporan_dengan_klaim_terkirim(): void
    {
        $klaimTerkirim = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikatorWajib->id,
            'id_parameter' => $this->parameterWajib->id,
            'status_klaim' => 'Dalam Verifikasi',
        ]);

        // 1. Antrean Verifikator (per inovasi), lalu daftar indikator inovasi
        $this->actingAs($this->verifikator)
            ->get(route('verifikator.klaim.index'))
            ->assertStatus(200)
            ->assertSee($this->inovasi->nama_inovasi);
        $this->actingAs($this->verifikator)
            ->get(route('verifikator.inovasi.show', $this->inovasi))
            ->assertStatus(200)
            ->assertSee($this->indikatorWajib->nama)
            ->assertSee('Bintang 3');

        // 2. Detail Klaim Verifikator
        $this->actingAs($this->verifikator)
            ->get(route('verifikator.klaim.show', $klaimTerkirim))
            ->assertStatus(200)
            ->assertSee($this->indikatorWajib->nama)
            ->assertSee('Bintang 3');

        // 3. Putuskan klaim untuk membuat data riwayat
        KeputusanVerifikasi::create([
            'id_klaim' => $klaimTerkirim->id,
            'id_verifikator' => $this->verifikator->id,
            'keputusan' => 'Sesuai',
            'catatan' => 'Eviden lengkap dan sah.',
            'waktu_keputusan' => now(),
        ]);
        $klaimTerkirim->update(['status_klaim' => 'Sesuai']);

        // 4. Riwayat Verifikator
        $this->actingAs($this->verifikator)
            ->get(route('verifikator.riwayat.index'))
            ->assertStatus(200)
            ->assertSee($this->indikatorWajib->nama);

        // 5. Laporan / Rekapitulasi Verifikator
        $this->actingAs($this->verifikator)
            ->get(route('verifikator.laporan.index'))
            ->assertStatus(200)
            ->assertSee($this->indikatorWajib->nama);
    }

    /**
     * Uji 4: Halaman Verifikator tahan terhadap klaim yang id_parameter-nya null (resilient, no crash).
     */
    public function test_halaman_verifikator_tahan_null_jika_ada_klaim_tanpa_parameter(): void
    {
        $klaimTanpaParam = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikatorWajib->id,
            'id_parameter' => null,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        // Verifikator detail klaim tidak crash jika diakses langsung
        $this->actingAs($this->verifikator)
            ->get(route('verifikator.klaim.show', $klaimTanpaParam))
            ->assertStatus(200)
            ->assertSee('Bintang Belum Dipilih')
            ->assertSee($this->indikatorWajib->nama);

        // Laporan Verifikator tetap berjalan dan mengikutsertakan indikator bersangkutan
        $this->actingAs($this->verifikator)
            ->get(route('verifikator.laporan.index'))
            ->assertStatus(200)
            ->assertSee($this->indikatorWajib->nama);
    }

    /**
     * Uji 5: Halaman Admin yang menampilkan indikator render 200, dan Indikator tidak dapat
     * dihapus jika memiliki klaim indikator (bahkan bila klaim tersebut belum punya parameter).
     */
    public function test_admin_halaman_indikator_render_200_dan_proteksi_hapus_klaim_tanpa_parameter(): void
    {
        $klaimTanpaParam = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikatorOpsional->id,
            'id_parameter' => null,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        // Halaman Daftar Indikator Admin
        $this->actingAs($this->admin)
            ->get(route('admin.indikator.index'))
            ->assertStatus(200)
            ->assertSee($this->indikatorOpsional->nama);

        // Halaman Detail Indikator Admin
        $this->actingAs($this->admin)
            ->get(route('admin.indikator.show', $this->indikatorOpsional))
            ->assertStatus(200)
            ->assertSee($this->indikatorOpsional->nama);

        // Percobaan Hapus Indikator yang memiliki klaim tanpa parameter harus diblokir
        $response = $this->actingAs($this->admin)
            ->delete(route('admin.indikator.destroy', $this->indikatorOpsional));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('indikators', ['id' => $this->indikatorOpsional->id]);
    }

    /**
     * Uji 6: Relasi dan agregat pada model Inovasi & Indikator aman menangani klaim tanpa parameter.
     */
    public function test_relasi_dan_agregat_model_aman_dengan_klaim_tanpa_parameter(): void
    {
        $klaimTanpaParam = KlaimIndikator::create([
            'id_inovasi' => $this->inovasi->id,
            'id_indikator' => $this->indikatorWajib->id,
            'id_parameter' => null,
            'status_klaim' => 'Menunggu Eviden',
        ]);

        // Relasi langsung Indikator -> KlaimIndikator
        $this->assertTrue($this->indikatorWajib->klaimIndikators()->where('id', $klaimTanpaParam->id)->exists());

        // Cek semuaWajibSelesai pada Inovasi: tidak melempar pengecualian / error
        $statusWajib = $this->inovasi->semuaWajibSelesai();
        $this->assertIsBool($statusWajib);
        $this->assertFalse($statusWajib); // Karena klaim wajib berstatus 'Menunggu Eviden', belum selesai
    }
}
