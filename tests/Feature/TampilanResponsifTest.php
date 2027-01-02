<?php

namespace Tests\Feature;

use App\Jobs\ProcessOcrJob;
use App\Models\HasilScreening;
use App\Models\User;
use App\Services\AntreanScreeningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

/**
 * Tahap 8F: menu hamburger untuk layar kecil, dialog konfirmasi bergaya aplikasi (bukan confirm()
 * bawaan peramban), dan status antrean screening yang diperbarui tanpa muat ulang manual.
 */
class TampilanResponsifTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    private function verifikator(int $idOpd): User
    {
        $u = User::factory()->create(['id_opd' => $idOpd]);
        $u->assignRole('Verifikator');

        return $u;
    }

    public function test_layout_punya_tombol_menu_dan_dialog_konfirmasi(): void
    {
        $inovasi = $this->buatInovasiScreening('Inovasi Contoh Tampilan');
        $html = $this->actingAs($this->verifikator($inovasi->id_opd))
            ->get(route('verifikator.klaim.index'))->assertOk()->getContent();

        $this->assertStringContainsString('aria-controls="sidebar-utama"', $html);
        $this->assertStringContainsString('id="sidebar-utama"', $html);
        $this->assertStringContainsString('window.konfirmasi', $html);
    }

    public function test_menu_samping_dapat_diciutkan_di_layar_lebar(): void
    {
        $inovasi = $this->buatInovasiScreening('Inovasi Contoh Tampilan');
        $html = $this->actingAs($this->verifikator($inovasi->id_opd))
            ->get(route('verifikator.klaim.index'))->assertOk()->getContent();

        // Tombol menu tampil di semua ukuran layar; di layar lebar menu menciut menjadi ikon saja.
        $this->assertMatchesRegularExpression('/<button[^>]*aria-controls="sidebar-utama"/s', $html);
        preg_match('/<button[^>]*?class="([^"]*)"[^>]*?aria-controls="sidebar-utama"/s', $html, $m);
        $this->assertStringNotContainsString('lg:hidden', $m[1] ?? '');
        $this->assertStringContainsString('window.ciutkanMenu', $html);
        $this->assertStringContainsString('html.menu-ciut #sidebar-utama', $html);
        $this->assertStringContainsString('<span class="label-menu truncate">Antrian Klaim</span>', $html);
    }

    public function test_tidak_ada_lagi_confirm_bawaan_peramban_di_tampilan(): void
    {
        $sisa = [];
        foreach (File::allFiles(resource_path('views')) as $berkas) {
            $isi = $berkas->getContents();
            if (preg_match('/onsubmit\s*=\s*"return\s+confirm\(|[^.\w]confirm\(\'/', $isi)) {
                $sisa[] = $berkas->getRelativePathname();
            }
        }
        $this->assertSame([], $sisa, 'Masih memakai confirm() bawaan: '.implode(', ', $sisa));
    }

    public function test_antrean_screening_dibaca_per_klaim(): void
    {
        config(['queue.default' => 'database', 'screening.antrean' => 'screening']);
        $inovasi = $this->buatInovasiScreening('Inovasi Contoh Antrean');
        [$ind1, $par1] = $this->buatIndikatorScreening(1, 'Regulasi Inovasi Daerah', 3, true);
        [$ind2, $par2] = $this->buatIndikatorScreening(2, 'Ketersediaan dan Peran SDM terhadap Inovasi Daerah', 2, true);
        $k1 = $this->buatKlaimScreening($inovasi, $ind1, $par1[3]);
        $k2 = $this->buatKlaimScreening($inovasi, $ind2, $par2[3]);

        ProcessOcrJob::dispatch($k2);
        $antrean = app(AntreanScreeningService::class);

        $this->assertSame([$k2->id], $antrean->klaimMenunggu([$k1->id, $k2->id]));
        $this->assertSame([], $antrean->klaimMenunggu([$k1->id]));

        HasilScreening::create(['id_klaim' => $k1->id, 'bintang_klaim' => 3, 'bintang_sistem' => 3,
            'status_screening' => HasilScreening::COCOK, 'alasan' => 'uji']);
        $status = $antrean->status([$k1->id, $k2->id]);
        $this->assertTrue($status['antrean_terbaca']);
        $this->assertSame([$k2->id], $status['menunggu']);
        $this->assertNotNull($status['terbaru'][(string) $k1->id]);
        $this->assertNull($status['terbaru'][(string) $k2->id]);
    }

    public function test_antrean_bukan_database_kembali_ke_perilaku_lama(): void
    {
        config(['queue.default' => 'sync']);
        $this->assertNull(app(AntreanScreeningService::class)->klaimMenunggu([1, 2]));
    }

    public function test_halaman_inovasi_menampilkan_sedang_diproses_dan_endpoint_status(): void
    {
        config(['queue.default' => 'database', 'screening.antrean' => 'screening']);
        $inovasi = $this->buatInovasiScreening('Inovasi Contoh Antrean');
        [$ind, $par] = $this->buatIndikatorScreening(1, 'Regulasi Inovasi Daerah', 3, true);
        $klaim = $this->buatKlaimScreening($inovasi, $ind, $par[3]);
        ProcessOcrJob::dispatch($klaim);
        $verif = $this->verifikator($inovasi->id_opd);

        $this->actingAs($verif)->get(route('verifikator.inovasi.show', $inovasi))
            ->assertOk()
            ->assertSee('Sedang diproses')
            ->assertSee('Screening berjalan: 1 klaim menunggu')
            ->assertDontSee('Jalankan ulang screening')
            ->assertSee('status-screening', false);

        $this->actingAs($verif)->get(route('verifikator.klaim.show', $klaim))
            ->assertOk()
            ->assertSee('Hasil screening akan muncul otomatis di sini');

        $this->actingAs($verif)->getJson(route('verifikator.inovasi.status-screening', $inovasi))
            ->assertOk()
            ->assertJson(['menunggu' => [$klaim->id], 'antrean_terbaca' => true]);

        // Inovator tidak boleh membaca status screening.
        $this->actingAs($inovasi->pengguna)->getJson(route('verifikator.inovasi.status-screening', $inovasi))
            ->assertForbidden();
    }

    public function test_jalankan_ulang_tidak_menggandakan_tugas_di_antrean(): void
    {
        config(['queue.default' => 'database', 'screening.antrean' => 'screening', 'screening.aktif' => true]);
        $inovasi = $this->buatInovasiScreening('Inovasi Contoh Antrean');
        [$ind1, $par1] = $this->buatIndikatorScreening(1, 'Regulasi Inovasi Daerah', 3, true);
        [$ind2, $par2] = $this->buatIndikatorScreening(2, 'Ketersediaan dan Peran SDM terhadap Inovasi Daerah', 2, true);
        $k1 = $this->buatKlaimScreening($inovasi, $ind1, $par1[3]);
        $this->buatKlaimScreening($inovasi, $ind2, $par2[3]);
        ProcessOcrJob::dispatch($k1);

        $this->actingAs($this->verifikator($inovasi->id_opd))
            ->post(route('verifikator.inovasi.screening', $inovasi))
            ->assertSessionHas('success', '1 klaim dimasukkan ke antrean screening. Hasil akan muncul otomatis di halaman ini.');

        $this->assertSame(2, \DB::table('jobs')->where('queue', 'screening')->count());
    }
}
