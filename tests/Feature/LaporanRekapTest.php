<?php

namespace Tests\Feature;

use App\Models\Inovasi;
use App\Models\KeputusanVerifikasi;
use App\Models\LogAudit;
use App\Models\Opd;
use App\Models\User;
use App\Services\RekapVerifikasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;
use ZipArchive;

/**
 * Tahap 8B: Laporan & Rekapitulasi (SRS UC-11) - filter tahun ukur dan OPD, rekap per status,
 * indikator, inovasi, OPD, progres, rata-rata waktu tinjauan, daftar kelengkapan, ekspor Excel, cetak.
 */
class LaporanRekapTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    private User $verifikator;

    private Inovasi $inovasiA;

    private Opd $opdLain;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-09-10 08:00:00');

        $this->inovasiA = $this->buatInovasiScreening('Inovasi Contoh A'); // tahun ukur 2026
        $this->verifikator = User::factory()->create(['id_opd' => $this->inovasiA->id_opd]);
        $this->verifikator->assignRole('Verifikator');

        [$ind1, $p1] = $this->buatIndikatorScreening(1, 'Regulasi Inovasi Daerah', 3, true);
        [$ind2, $p2] = $this->buatIndikatorScreening(2, 'Ketersediaan dan Peran SDM terhadap Inovasi Daerah', 2, true);
        [$ind3, $p3] = $this->buatIndikatorScreening(3, 'Dukungan Anggaran', 2);

        // Inovasi A (OPD pertama, 2026): 1 Sesuai (diputuskan 6 jam setelah dikirim), 1 Dalam Verifikasi, 1 Menunggu Eviden tanpa berkas.
        $sesuai = $this->buatKlaimScreening($this->inovasiA, $ind1, $p1[3], 'Sesuai');
        $this->buatDokumenScreening($sesuai, 'eviden/a1.pdf');
        LogAudit::create(['entitas' => 'KlaimIndikator', 'id_entitas' => $sesuai->id, 'aksi' => 'kirim_klaim', 'waktu' => '2026-09-01 08:00:00', 'metadata' => []]);
        KeputusanVerifikasi::create(['id_klaim' => $sesuai->id, 'id_verifikator' => $this->verifikator->id, 'keputusan' => 'Sesuai', 'waktu_keputusan' => '2026-09-01 14:00:00']);
        $antri = $this->buatKlaimScreening($this->inovasiA, $ind2, $p2[3], 'Dalam Verifikasi');
        $this->buatDokumenScreening($antri, 'eviden/a2.pdf');
        $this->buatKlaimScreening($this->inovasiA, $ind3, $p3[2], 'Menunggu Eviden');

        // Inovasi B (OPD lain, 2026): 1 Tidak Sesuai, 1 Perlu Revisi.
        $this->opdLain = Opd::create(['nama_opd' => 'Unit Contoh Lain']);
        $inovasiB = Inovasi::create(['nama_inovasi' => 'Inovasi Contoh B', 'id_pengguna' => $this->verifikator->id, 'opd_pengusul' => $this->opdLain->id,
            'id_opd' => $this->opdLain->id, 'tahun_ukur' => 2026, 'tahapan' => 'Implementasi', 'jenis_inovasi' => 'Digital']);
        $this->buatDokumenScreening($this->buatKlaimScreening($inovasiB, $ind1, $p1[1], 'Tidak Sesuai'), 'eviden/b1.pdf');
        $this->buatDokumenScreening($this->buatKlaimScreening($inovasiB, $ind2, $p2[1], 'Perlu Revisi'), 'eviden/b2.pdf');

        // Inovasi C (tahun ukur lain): tidak boleh ikut terhitung untuk 2026.
        $inovasiC = Inovasi::create(['nama_inovasi' => 'Inovasi Tahun Lalu', 'id_pengguna' => $this->verifikator->id, 'opd_pengusul' => $this->opdLain->id,
            'id_opd' => $this->opdLain->id, 'tahun_ukur' => 2025, 'tahapan' => 'Implementasi']);
        $this->buatKlaimScreening($inovasiC, $ind1, $p1[2], 'Sesuai');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_rekap_tahun_ukur_per_status_progres_waktu_dan_kelengkapan(): void
    {
        $d = app(RekapVerifikasiService::class)->susun(2026);

        $this->assertSame(5, $d['total_klaim'], 'klaim tahun ukur lain tidak ikut');
        $this->assertSame(['Menunggu Eviden' => 1, 'Dalam Verifikasi' => 1, 'Perlu Revisi' => 1, 'Sesuai' => 1, 'Tidak Sesuai' => 1], $d['per_status']);
        $this->assertSame(['diajukan' => 4, 'selesai' => 2, 'sisa' => 2, 'persen' => 50], $d['progres']);
        $this->assertSame(['jumlah' => 1, 'rata_jam' => 6.0], $d['waktu_tinjauan']);

        $a = collect($d['per_inovasi'])->firstWhere('nama', 'Inovasi Contoh A');
        $this->assertSame([3], $a['tanpa_eviden']);
        $this->assertSame([2], $a['belum_diverifikasi']);
        $this->assertSame(50, $a['persen']);

        $ind1 = collect($d['per_indikator'])->firstWhere('nomor', 1);
        $this->assertSame(2, $ind1['total']);
        $this->assertSame(1, $ind1['Sesuai']);
        $this->assertSame(1, $ind1['Tidak Sesuai']);

        $this->assertCount(2, $d['per_opd']);
        $this->assertSame(2025, app(RekapVerifikasiService::class)->daftarTahun()[1]);
    }

    public function test_filter_opd_dan_halaman_laporan(): void
    {
        $d = app(RekapVerifikasiService::class)->susun(2026, $this->opdLain->id);
        $this->assertSame(2, $d['total_klaim']);
        $this->assertSame('Unit Contoh Lain', $d['nama_opd']);

        $this->actingAs($this->verifikator)
            ->get(route('verifikator.laporan.index', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Inovasi Contoh A')
            ->assertSee('Tanpa eviden: 3')
            ->assertSee('Belum diverifikasi: 2')
            ->assertSee('6 jam')
            ->assertDontSee('Inovasi Tahun Lalu');

        $this->actingAs($this->verifikator)
            ->get(route('verifikator.laporan.index', ['tahun' => 2026, 'opd' => $this->opdLain->id]))
            ->assertOk()
            ->assertSee('Inovasi Contoh B')
            ->assertDontSee('Inovasi Contoh A');

        $this->actingAs($this->verifikator)->get(route('verifikator.laporan.index', ['tahun' => 'abc']))->assertSessionHasErrors('tahun');
    }

    public function test_ekspor_excel_berisi_empat_lembar_dan_tercatat_di_audit(): void
    {
        $respons = $this->actingAs($this->verifikator)->get(route('verifikator.laporan.excel', ['tahun' => 2026]));

        $respons->assertOk();
        $this->assertStringContainsString('spreadsheetml', $respons->headers->get('Content-Type'));
        $this->assertStringContainsString('rekap-verifikasi-2026.xlsx', $respons->headers->get('Content-Disposition'));

        $path = $respons->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $workbook = $zip->getFromName('xl/workbook.xml');
        foreach (['Ringkasan', 'Per Indikator', 'Per Inovasi', 'Per OPD'] as $lembar) {
            $this->assertStringContainsString('name="'.$lembar.'"', $workbook);
        }
        $this->assertStringContainsString('Inovasi Contoh B', $zip->getFromName('xl/worksheets/sheet3.xml'));
        $this->assertStringNotContainsString('Inovasi Tahun Lalu', $zip->getFromName('xl/worksheets/sheet3.xml'));
        $zip->close();

        $this->assertTrue(LogAudit::where('aksi', 'ekspor_rekap')->exists());
    }

    public function test_halaman_cetak_dan_hak_akses_per_peran(): void
    {
        $this->actingAs($this->verifikator)
            ->get(route('verifikator.laporan.cetak', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Rekapitulasi Hasil Verifikasi')
            ->assertSee('Inovasi Contoh A');

        $admin = User::factory()->create(['id_opd' => $this->inovasiA->id_opd]);
        $admin->assignRole('Admin');
        $this->actingAs($admin)->get(route('admin.laporan.index', ['tahun' => 2026]))->assertOk()->assertSee('Inovasi Contoh B');
        $this->actingAs($admin)->get(route('admin.laporan.excel', ['tahun' => 2026]))->assertOk();

        $inovator = User::factory()->create(['id_opd' => $this->inovasiA->id_opd]);
        $inovator->assignRole('Inovator');
        $this->actingAs($inovator)->get(route('verifikator.laporan.index'))->assertForbidden();
        $this->actingAs($inovator)->get(route('admin.laporan.excel'))->assertForbidden();
    }
}
