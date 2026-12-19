<?php

namespace Tests\Feature\Screening;

use App\Models\HasilEkstraksi;
use App\Models\HasilScreening;
use App\Models\Inovasi;
use App\Services\RekapScreeningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

class RekapScreeningTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    private function siapkan(): Inovasi
    {
        $inovasi = $this->buatInovasiScreening();

        [$ind1, $par1] = $this->buatIndikatorScreening(1, 'Regulasi Inovasi Daerah', 3, true);
        $k1 = $this->buatKlaimScreening($inovasi, $ind1, $par1[3]);
        $d1 = $this->buatDokumenScreening($k1, 'eviden/1.pdf');
        // Percobaan lama (versi prompt lama) lalu percobaan terbaru.
        HasilEkstraksi::create(['id_dokumen' => $d1->id, 'jalur' => HasilEkstraksi::JALUR_TEKS, 'status' => HasilEkstraksi::STATUS_SELESAI, 'token_masuk' => 1000, 'token_keluar' => 100, 'waktu_proses_ms' => 2000]);
        HasilEkstraksi::create(['id_dokumen' => $d1->id, 'jalur' => HasilEkstraksi::JALUR_TEKS, 'status' => HasilEkstraksi::STATUS_SELESAI, 'token_masuk' => 1200, 'token_keluar' => 150, 'waktu_proses_ms' => 3000]);
        HasilScreening::create(['id_klaim' => $k1->id, 'bintang_klaim' => 3, 'bintang_sistem' => 1, 'poin_klaim' => 9, 'poin_sistem' => 3,
            'status_screening' => HasilScreening::TIDAK_COCOK, 'alasan' => 'SK Kepala Perangkat Daerah.', 'waktu_proses_ms' => 40]);

        [$ind2, $par2] = $this->buatIndikatorScreening(15, 'Alat Kerja', 2);
        $k2 = $this->buatKlaimScreening($inovasi, $ind2, $par2[3]);
        $d2 = $this->buatDokumenScreening($k2, 'eviden/15.png', 'image/png');
        HasilEkstraksi::create(['id_dokumen' => $d2->id, 'jalur' => HasilEkstraksi::JALUR_BERKAS, 'status' => HasilEkstraksi::STATUS_SELESAI, 'token_masuk' => 800, 'token_keluar' => 90, 'waktu_proses_ms' => 1500, 'dikirim_tanpa_samaran' => true]);
        HasilScreening::create(['id_klaim' => $k2->id, 'bintang_klaim' => 3, 'bintang_sistem' => 3, 'poin_klaim' => 6, 'poin_sistem' => 6,
            'status_screening' => HasilScreening::COCOK, 'alasan' => 'Sistem daring.', 'waktu_proses_ms' => 20]);

        return $inovasi;
    }

    public function test_rekap_menjumlah_hasil_terakhir_dan_semua_percobaan(): void
    {
        $r = app(RekapScreeningService::class)->rekap($this->siapkan());
        $t = $r['total'];

        $this->assertSame(2, $t['klaim']);
        $this->assertSame(2, $t['dokumen']);
        $this->assertSame(2, $t['dokumen_ke_gemini']);
        $this->assertSame(1, $t['dokumen_tanpa_samaran']);
        $this->assertSame(2000, $t['token_masuk'], 'hanya percobaan terbaru: 1200 + 800');
        $this->assertSame(240, $t['token_keluar']);
        $this->assertSame(3000, $t['token_masuk_semua']);
        $this->assertSame(3, $t['percobaan']);
        $this->assertSame(4500, $t['ms_ekstraksi']);
        $this->assertSame(60, $t['ms_penilaian']);
        $this->assertEquals(15, $t['poin_klaim']);
        $this->assertEquals(9, $t['poin_sistem']);
        $this->assertSame(['tidak_cocok' => 1, 'cocok' => 1], $t['per_status']);
        $this->assertSame('teks 1, berkas 1', $t['jalur']);
        $this->assertSame([1, 15], array_column($r['baris'], 'nomor'));
    }

    public function test_perintah_rekap_tampil_dan_simpan_csv(): void
    {
        Storage::fake('local');
        $inovasi = $this->siapkan();

        $this->artisan('screening:rekap', ['--inovasi' => $inovasi->id, '--csv' => true])
            ->expectsOutputToContain('Rekap screening: Genting')
            ->expectsOutputToContain('Beda Bintang')
            ->expectsOutputToContain('Selisih dan tinjauan')

            ->assertSuccessful();

        Artisan::call('screening:rekap', ['--inovasi' => $inovasi->id]);
        $keluaran = Artisan::output();
        $this->assertStringContainsString('3 -> 1', $keluaran);
        $this->assertStringContainsString('60 ms', $keluaran);

        $csv = Storage::disk('local')->get("rekap/screening-inovasi-{$inovasi->id}.csv");
        $this->assertStringContainsString('"1";"Regulasi Inovasi Daerah"', $csv);
        $this->assertStringContainsString('"Beda Bintang"', $csv);
    }

    public function test_inovasi_tidak_ada_ditolak(): void
    {
        $this->artisan('screening:rekap', ['--inovasi' => 999])->assertExitCode(2);
    }
}
