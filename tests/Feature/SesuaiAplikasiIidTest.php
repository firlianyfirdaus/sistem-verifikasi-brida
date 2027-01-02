<?php

namespace Tests\Feature;

use App\Models\HasilEkstraksi;
use App\Models\HasilScreening;
use App\Models\ImporLaporan;
use App\Models\Indikator;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Models\Opd;
use App\Models\User;
use App\Services\PenilaianBintangService;
use Database\Seeders\IndikatorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Spatie\Permission\Models\Role;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

/**
 * Tahap 8A: aplikasi disesuaikan dengan aplikasi Indeks Inovasi Daerah (Kick Off IID 2026 hlm 13, 17;
 * Lampiran II bagian I no 7, bagian II no 30 dan 33): nama indikator 2026 dan jenis inovasi
 * Digital/Non Digital yang dipakai aturan Kemanfaatan dan Layanan Terintegrasi.
 */
class SesuaiAplikasiIidTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    private array $indikator = [];

    /* ---------------- Nama indikator 2026 ---------------- */

    public function test_seeder_memakai_nama_indikator_2026(): void
    {
        $this->seed(IndikatorSeeder::class);
        $nama = Indikator::orderBy('nomor_urut')->pluck('nama', 'nomor_urut');

        $this->assertSame('Ketersediaan dan Peran SDM terhadap Inovasi Daerah', $nama[2]);
        $this->assertSame('Kemudahan Informasi Layanan', $nama[11]);
        $this->assertSame('Layanan Terintegrasi', $nama[13]);
        $this->assertSame('Monitoring dan Evaluasi Inovasi Daerah', $nama[19]);
        $this->assertSame('Video Inovasi Daerah', $nama[20]);
    }

    public function test_sinkron_mengganti_nama_lama_dan_melewati_nama_ubahan_admin(): void
    {
        $this->seed(IndikatorSeeder::class);
        Indikator::where('nomor_urut', 20)->update(['nama' => 'Kualitas Inovasi Daerah']);
        Indikator::where('nomor_urut', 11)->update(['nama' => 'Kuantitas / Jumlah Media Informasi Layanan']);
        Indikator::where('nomor_urut', 13)->update(['nama' => 'Nama Kustom Admin']);

        $this->artisan('master:sinkron-aturan-2026 --dry-run')
            ->expectsOutputToContain('[PERLU DISINKRONKAN] Indikator 20 nama')
            ->assertExitCode(0);
        $this->assertSame('Kualitas Inovasi Daerah', Indikator::where('nomor_urut', 20)->value('nama'), 'dry-run tidak mengubah data');

        $this->artisan('master:sinkron-aturan-2026')->assertExitCode(0);

        $this->assertSame('Video Inovasi Daerah', Indikator::where('nomor_urut', 20)->value('nama'));
        $this->assertSame('Kemudahan Informasi Layanan', Indikator::where('nomor_urut', 11)->value('nama'));
        $this->assertSame('Nama Kustom Admin', Indikator::where('nomor_urut', 13)->value('nama'), 'ubahan admin tidak ditimpa');
    }

    /* ---------------- Jenis inovasi di profil ---------------- */

    public function test_normalisasi_tulisan_jenis_inovasi(): void
    {
        $this->assertSame('Non Digital', Inovasi::normalJenis('Non Digital'));
        $this->assertSame('Non Digital', Inovasi::normalJenis('NONDIGITAL'));
        $this->assertSame('Digital', Inovasi::normalJenis(' digital '));
        $this->assertNull(Inovasi::normalJenis(''));
        $this->assertNull(Inovasi::normalJenis('lainnya'));
    }

    private function inovator(): array
    {
        Role::firstOrCreate(['name' => 'Inovator']);
        $opd = Opd::create(['nama_opd' => 'Unit Contoh']);
        $user = User::create(['name' => 'Inovator Contoh', 'email' => 'inovator@contoh.test', 'password' => bcrypt('password'), 'id_opd' => $opd->id]);
        $user->assignRole('Inovator');

        return [$user, $opd];
    }

    public function test_inovator_mengisi_dan_mengubah_jenis_inovasi(): void
    {
        [$user] = $this->inovator();
        $this->actingAs($user);
        $this->get(route('inovator.inovasi.create'))->assertOk()->assertSee('name="jenis_inovasi"', false);

        $this->post(route('inovator.inovasi.store'), [
            'nama_inovasi' => 'Inovasi Contoh', 'tahun_ukur' => 2026, 'tahapan' => 'Implementasi', 'jenis_inovasi' => 'Digital',
        ])->assertRedirect();
        $inovasi = Inovasi::latest('id')->first();
        $this->assertSame('Digital', $inovasi->jenis_inovasi);
        $this->get(route('inovator.inovasi.edit', $inovasi))->assertOk()->assertSee('<option value="Digital" selected', false);

        $this->put(route('inovator.inovasi.update', $inovasi), [
            'nama_inovasi' => 'Inovasi Contoh', 'tahun_ukur' => 2026, 'tahapan' => 'Implementasi', 'jenis_inovasi' => 'Non Digital',
        ])->assertRedirect();
        $this->assertSame('Non Digital', $inovasi->fresh()->jenis_inovasi);

        $this->put(route('inovator.inovasi.update', $inovasi), [
            'nama_inovasi' => 'Inovasi Contoh', 'tahun_ukur' => 2026, 'tahapan' => 'Implementasi', 'jenis_inovasi' => 'Campuran',
        ])->assertSessionHasErrors('jenis_inovasi');
        $this->assertSame('Non Digital', $inovasi->fresh()->jenis_inovasi);

        $this->get(route('inovator.inovasi.show', $inovasi))->assertOk()->assertSee('Jenis Inovasi')->assertSee('Non Digital');
    }

    public function test_jenis_inovasi_dibaca_dari_laporan_bskdn_hanya_bila_kosong(): void
    {
        [$user, $opd] = $this->inovator();
        $this->actingAs($user);
        $laporan = base_path('tests/fixtures/eviden/laporan_jenis_nondigital.pdf');
        Process::run(['python', base_path('tests/fixtures/generate_laporan_format_lama.py'), 'Non Digital', $laporan]);
        $this->assertFileExists($laporan);

        $kosong = Inovasi::create(['nama_inovasi' => 'Inovasi A', 'id_pengguna' => $user->id, 'opd_pengusul' => $opd->id, 'id_opd' => $opd->id, 'tahun_ukur' => 2026, 'tahapan' => 'Implementasi']);
        $this->post(route('inovator.inovasi.impor.store', $kosong),
            ['laporan_pdf' => new UploadedFile($laporan, 'laporan.pdf', 'application/pdf', null, true)])->assertRedirect();
        $this->assertSame('Non Digital', $kosong->fresh()->jenis_inovasi);
        $this->assertSame('Non Digital', ImporLaporan::latest('id')->first()->jenis_inovasi_laporan);

        $terisi = Inovasi::create(['nama_inovasi' => 'Inovasi B', 'id_pengguna' => $user->id, 'opd_pengusul' => $opd->id, 'id_opd' => $opd->id, 'tahun_ukur' => 2026, 'tahapan' => 'Implementasi', 'jenis_inovasi' => 'Digital']);
        $this->post(route('inovator.inovasi.impor.store', $terisi),
            ['laporan_pdf' => new UploadedFile($laporan, 'laporan.pdf', 'application/pdf', null, true)])->assertRedirect();
        $this->assertSame('Digital', $terisi->fresh()->jenis_inovasi, 'isian inovator tidak ditimpa laporan');
    }

    /* ---------------- Aturan yang bergantung pada jenis inovasi ---------------- */

    private function klaim(int $nomor, ?string $jenis, array $daftarFakta, ?string $varian = null): KlaimIndikator
    {
        $nama = [13 => 'Layanan Terintegrasi', 16 => 'Kemanfaatan Inovasi Daerah'][$nomor];
        $this->indikator[$nomor] ??= $this->buatIndikatorScreening($nomor, $nama, $nomor === 16 ? 3 : 2, $nomor === 16);
        [$indikator, $parameter] = $this->indikator[$nomor];
        $inovasi = $this->buatInovasiScreening('Inovasi Contoh '.uniqid());
        $inovasi->forceFill(['jenis_inovasi' => $jenis])->save();
        $klaim = $this->buatKlaimScreening($inovasi, $indikator, $parameter[1]);
        if ($varian) {
            $klaim->update(['varian_dipilih' => $varian]);
        }
        foreach ($daftarFakta as $i => $fakta) {
            $dokumen = $this->buatDokumenScreening($klaim, "eviden/{$nomor}_{$i}.pdf");
            HasilEkstraksi::create([
                'id_dokumen' => $dokumen->id,
                'jalur' => HasilEkstraksi::JALUR_TEKS,
                'status' => HasilEkstraksi::STATUS_SELESAI,
                'versi_model' => 'gemini-uji',
                'fakta' => $fakta + ['jenis_dokumen' => 'lainnya', 'nama_inovasi_ditemukan' => true,
                    'kutipan' => [['fakta' => 'contoh', 'teks' => 'kutipan', 'halaman' => 1, 'terverifikasi' => true]]],
            ]);
        }

        return $klaim->fresh();
    }

    private function nilai(KlaimIndikator $klaim): HasilScreening
    {
        return app(PenilaianBintangService::class)->nilai($klaim->fresh());
    }

    private function aturan(HasilScreening $h, string $kode): ?array
    {
        return collect($h->aturan)->firstWhere('kode', $kode);
    }

    private function daftarTanpaTtd(): array
    {
        return ['fakta_indikator' => ['jumlah_orang_tertulis' => '250', 'bentuk_bukti_penerima' => 'daftar_penerima', 'ada_tanda_tangan_penerima' => 'tidak'],
            'sistem' => ['baris_daftar_nama' => 250, 'sumber_hitung_baris' => 'tabel_pdf']];
    }

    public function test_kemanfaatan_digital_tidak_mewajibkan_tanda_tangan_penerima(): void
    {
        $h = $this->nilai($this->klaim(16, 'Digital', [$this->daftarTanpaTtd()], 'Jumlah Penerima Manfaat'));

        $this->assertSame(2, $h->bintang_sistem, $h->alasan);
        $this->assertStringContainsString('inovasi digital', $h->alasan);
        $this->assertNull($this->aturan($h, 'ttd_penerima'));
        $this->assertNull($this->aturan($h, 'jenis_inovasi'));
    }

    public function test_kemanfaatan_nondigital_tanpa_tanda_tangan_tidak_dihitung(): void
    {
        $h = $this->nilai($this->klaim(16, 'Non Digital', [$this->daftarTanpaTtd()], 'Jumlah Penerima Manfaat'));

        $this->assertNull($h->bintang_sistem);
        $this->assertNotNull($this->aturan($h, 'ttd_penerima'));
        $this->assertNull($this->aturan($h, 'jenis_inovasi'));
    }

    public function test_jenis_kosong_memakai_aturan_nondigital_dengan_peringatan(): void
    {
        $h = $this->nilai($this->klaim(16, null, [$this->daftarTanpaTtd()], 'Jumlah Penerima Manfaat'));

        $this->assertNull($h->bintang_sistem);
        $this->assertNotNull($this->aturan($h, 'ttd_penerima'));
        $this->assertStringContainsString('belum diisi', $this->aturan($h, 'jenis_inovasi')['catatan'] ?? '');
    }

    public function test_layanan_terintegrasi_mencocokkan_bukti_dengan_sub_indikator_jenis_inovasi(): void
    {
        $foto = ['fakta_indikator' => ['cakupan_integrasi' => 'antar_unit', 'bukti_integrasi' => 'foto_kegiatan_bersama']];
        $layar = ['fakta_indikator' => ['cakupan_integrasi' => 'antar_unit', 'bukti_integrasi' => 'tangkapan_layar_aplikasi']];

        $h = $this->nilai($this->klaim(13, 'Digital', [$foto]));
        $this->assertSame(3, $h->bintang_sistem);
        $this->assertStringContainsString('tangkapan layar', $this->aturan($h, 'sub_indikator_integrasi')['catatan'] ?? '');

        $h = $this->nilai($this->klaim(13, 'Digital', [$layar]));
        $this->assertNull($this->aturan($h, 'sub_indikator_integrasi'));

        $h = $this->nilai($this->klaim(13, 'Non Digital', [$layar]));
        $this->assertStringContainsString('foto kegiatan', $this->aturan($h, 'sub_indikator_integrasi')['catatan'] ?? '');

        $h = $this->nilai($this->klaim(13, 'Non Digital', [$foto]));
        $this->assertNull($this->aturan($h, 'sub_indikator_integrasi'));

        $h = $this->nilai($this->klaim(13, null, [$foto]));
        $this->assertNotNull($this->aturan($h, 'jenis_inovasi'));
    }
}
