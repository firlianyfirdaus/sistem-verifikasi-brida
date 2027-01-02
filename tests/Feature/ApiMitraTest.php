<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\HasilScreening;
use App\Models\Inovasi;
use App\Models\KeputusanVerifikasi;
use App\Models\LogAudit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

/**
 * Tahap 8C: API baca-saja untuk sistem mitra dan ekspor hasil verifikasi (SRS UC-13).
 */
class ApiMitraTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    private User $admin;

    private Inovasi $inovasi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inovasi = $this->buatInovasiScreening('Inovasi Contoh API');
        $this->admin = User::factory()->create(['id_opd' => $this->inovasi->id_opd]);
        $this->admin->assignRole('Admin');

        [$ind1, $p1] = $this->buatIndikatorScreening(1, 'Regulasi Inovasi Daerah', 3, true);
        [$ind2, $p2] = $this->buatIndikatorScreening(2, 'Ketersediaan dan Peran SDM terhadap Inovasi Daerah', 2, true);
        [$ind3, $p3] = $this->buatIndikatorScreening(3, 'Dukungan Anggaran', 2);

        $sesuai = $this->buatKlaimScreening($this->inovasi, $ind1, $p1[3], 'Sesuai');
        HasilScreening::create(['id_klaim' => $sesuai->id, 'bintang_klaim' => 3, 'bintang_sistem' => 3, 'status_screening' => HasilScreening::COCOK, 'alasan' => 'uji']);
        KeputusanVerifikasi::create(['id_klaim' => $sesuai->id, 'id_verifikator' => $this->admin->id, 'keputusan' => 'Sesuai', 'bintang_disetujui' => 3,
            'catatan' => 'Lengkap', 'waktu_keputusan' => now()]);
        $this->buatKlaimScreening($this->inovasi, $ind2, $p2[3], 'Dalam Verifikasi');
        $this->buatKlaimScreening($this->inovasi, $ind3, $p3[2], 'Menunggu Eviden');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function token(?int $hari = 30): string
    {
        return ApiToken::terbitkan('Sistem Mitra Contoh', $hari, $this->admin->id)[1];
    }

    public function test_admin_menerbitkan_token_yang_hanya_tampil_sekali_dan_tersimpan_sebagai_hash(): void
    {
        $respons = $this->actingAs($this->admin)->post(route('admin.api-token.store'), ['nama' => 'Sistem Mitra Contoh', 'hari_berlaku' => 90]);
        $respons->assertRedirect(route('admin.api-token.index'));
        $teks = session('token_baru');

        $this->assertStringStartsWith('svb_', $teks);
        $token = ApiToken::first();
        $this->assertSame(hash('sha256', $teks), $token->token_hash);
        $this->assertNotSame($teks, $token->token_hash);
        $this->assertTrue($token->berlaku_sampai->between(now()->addDays(89), now()->addDays(91)));
        $this->assertTrue(LogAudit::where('aksi', 'terbitkan_token_api')->exists());

        $this->actingAs($this->admin)->get(route('admin.api-token.index'))->assertOk()->assertSee('Sistem Mitra Contoh')->assertSee('Aktif');
    }

    public function test_hasil_verifikasi_json_berversi_tanpa_klaim_menunggu_eviden_dan_tercatat(): void
    {
        $r = $this->withToken($this->token())->getJson('/api/v1/hasil-verifikasi?tahun=2026');

        $r->assertOk()->assertJsonPath('versi', '1.0')->assertJsonPath('meta.total', 2)->assertJsonCount(2, 'data');
        $baris = collect($r->json('data'))->firstWhere('indikator.nomor', 1);
        $this->assertSame('Inovasi Contoh API', $baris['inovasi']['nama']);
        $this->assertSame(3, $baris['bintang_klaim']);
        $this->assertSame('Sesuai', $baris['keputusan']['keputusan']);
        $this->assertSame(3, $baris['screening']['bintang_sistem']);
        $this->assertArrayNotHasKey('id_verifikator', $baris['keputusan']);

        $this->withToken($this->token())->getJson('/api/v1/hasil-verifikasi?hanya_diputuskan=1')->assertJsonPath('meta.total', 1);
        $this->withToken($this->token())->getJson('/api/v1/hasil-verifikasi?tahun=2025')->assertJsonPath('meta.total', 0);
        $this->withToken($this->token())->getJson('/api/v1/hasil-verifikasi?per_halaman=1&halaman=2')
            ->assertJsonPath('meta.halaman', 2)->assertJsonPath('meta.halaman_terakhir', 2)->assertJsonCount(1, 'data');
        $this->withToken($this->token())->getJson('/api/v1/hasil-verifikasi?tahun=abc')->assertStatus(422);

        $log = LogAudit::where('aksi', 'panggilan_api')->where('status_sesudah', '200')->first();
        $this->assertNotNull($log);
        $this->assertSame('/api/v1/hasil-verifikasi', $log->metadata['endpoint']);
        $this->assertSame(2, $log->metadata['jumlah_data']);
        $this->actingAs($this->admin)->get(route('admin.log-audit.index'))->assertOk()->assertSee('panggilan_api');
    }

    public function test_status_dan_rekap(): void
    {
        $t = $this->token();
        $this->withToken($t)->getJson('/api/v1/status')->assertOk()->assertJsonPath('data.token.nama', 'Sistem Mitra Contoh');
        $this->withToken($t)->getJson('/api/v1/rekap?tahun=2026')->assertOk()
            ->assertJsonPath('data.total_klaim', 3)->assertJsonPath('data.per_status.Sesuai', 1)->assertJsonMissingPath('data.per_inovasi');
        $this->assertNotNull(ApiToken::first()->terakhir_dipakai);
    }

    public function test_token_tidak_ada_salah_dicabut_atau_kedaluwarsa_ditolak_tegas(): void
    {
        $this->getJson('/api/v1/status')->assertStatus(401)->assertJsonPath('galat.kode', 'token_tidak_ada');
        $this->withToken('svb_salah')->getJson('/api/v1/status')->assertStatus(401)->assertJsonPath('galat.kode', 'token_tidak_dikenal');

        $t = $this->token();
        $this->actingAs($this->admin)->delete(route('admin.api-token.destroy', ApiToken::first()))->assertRedirect();
        $this->withToken($t)->getJson('/api/v1/status')->assertStatus(401)->assertJsonPath('galat.kode', 'token_dicabut');
        $this->assertTrue(LogAudit::where('aksi', 'cabut_token_api')->exists());

        $lama = $this->token(1);
        Carbon::setTestNow(now()->addDays(2));
        $this->withToken($lama)->getJson('/api/v1/status')->assertStatus(401)->assertJsonPath('galat.kode', 'token_kedaluwarsa');
    }

    public function test_batas_laju_per_token(): void
    {
        config(['api_mitra.batas_per_menit' => 2]);
        $t = $this->token();
        RateLimiter::clear('api-mitra:'.ApiToken::first()->id);

        $this->withToken($t)->getJson('/api/v1/status')->assertOk();
        $this->withToken($t)->getJson('/api/v1/status')->assertOk();
        $this->withToken($t)->getJson('/api/v1/status')->assertStatus(429)->assertJsonPath('galat.kode', 'batas_laju')->assertHeader('Retry-After');
    }

    public function test_ekspor_csv_dan_json_serta_hak_akses(): void
    {
        $csv = $this->actingAs($this->admin)->get(route('admin.ekspor-hasil', ['tahun' => 2026, 'format' => 'csv']));
        $csv->assertOk();
        $isi = $csv->streamedContent();
        $this->assertStringContainsString('id_klaim,nomor_registrasi_bskdn', $isi);
        $this->assertStringContainsString('Inovasi Contoh API', $isi);
        $this->assertSame(3, substr_count(trim($isi), "\n") + 1, 'judul + 2 klaim');

        $json = $this->actingAs($this->admin)->get(route('admin.ekspor-hasil', ['tahun' => 2026, 'format' => 'json']));
        $data = json_decode($json->streamedContent(), true);
        $this->assertSame('1.0', $data['versi']);
        $this->assertCount(2, $data['data']);

        $verifikator = User::factory()->create(['id_opd' => $this->inovasi->id_opd]);
        $verifikator->assignRole('Verifikator');
        $this->actingAs($verifikator)->get(route('admin.api-token.index'))->assertForbidden();
        $this->actingAs($verifikator)->post(route('admin.api-token.store'), ['nama' => 'X'])->assertForbidden();
    }
}
