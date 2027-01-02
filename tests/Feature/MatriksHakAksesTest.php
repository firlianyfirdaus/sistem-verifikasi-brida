<?php

namespace Tests\Feature;

use App\Models\DokumenEviden;
use App\Models\HasilScreening;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

/**
 * Tahap 8E: matriks hak akses per peran sesuai SRS Tabel 21 (otorisasi di sisi server, bukan hanya
 * menyembunyikan menu).
 */
class MatriksHakAksesTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    private function peran(string $nama, int $idOpd): User
    {
        $u = User::factory()->create(['id_opd' => $idOpd]);
        $u->assignRole($nama);

        return $u;
    }

    public function test_matriks_hak_akses_srs_tabel_21(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('eviden/uji.pdf', "%PDF-1.4\nuji");
        $inovasi = $this->buatInovasiScreening('Inovasi Contoh Akses');
        [$ind, $par] = $this->buatIndikatorScreening(1, 'Regulasi Inovasi Daerah', 3, true);
        $klaim = $this->buatKlaimScreening($inovasi, $ind, $par[3], 'Dalam Verifikasi');
        $dokumen = DokumenEviden::create(['id_klaim' => $klaim->id, 'nama_berkas' => 'uji.pdf', 'path_penyimpanan' => 'eviden/uji.pdf',
            'mime_type' => 'application/pdf', 'ukuran_byte' => 10, 'hash_sha256' => hash('sha256', 'uji')]);
        HasilScreening::create(['id_klaim' => $klaim->id, 'bintang_klaim' => 3, 'bintang_sistem' => 2,
            'status_screening' => HasilScreening::TIDAK_COCOK, 'alasan' => 'Alasan usulan sistem untuk uji']);

        $pemilik = $inovasi->pengguna;
        $inovatorLain = $this->peran('Inovator', \App\Models\Opd::create(['nama_opd' => 'OPD Lain'])->id); // OPD lain
        $verifikator = $this->peran('Verifikator', $inovasi->id_opd);
        $admin = $this->peran('Admin', $inovasi->id_opd);

        // Melihat dokumen: Inovator hanya milik OPD-nya; Verifikator dan Admin seluruh dokumen.
        $this->actingAs($pemilik)->get(route('verifikator.berkas.pratinjau', $dokumen))->assertOk();
        $this->actingAs($inovatorLain)->get(route('verifikator.berkas.pratinjau', $dokumen))->assertForbidden();
        $this->actingAs($verifikator)->get(route('verifikator.berkas.pratinjau', $dokumen))->assertOk();
        $this->actingAs($admin)->get(route('verifikator.berkas.pratinjau', $dokumen))->assertOk();

        // Melihat skor & alasan AI: Inovator tidak; Verifikator dan Admin ya.
        $this->actingAs($pemilik)->get(route('verifikator.klaim.show', $klaim))->assertForbidden();
        $this->actingAs($verifikator)->get(route('verifikator.klaim.show', $klaim))->assertOk()->assertSee('Alasan usulan sistem untuk uji')->assertSee('id="form-keputusan"', false);
        $this->actingAs($admin)->get(route('verifikator.klaim.show', $klaim))->assertOk()->assertSee('Alasan usulan sistem untuk uji')
            ->assertSee('mode lihat saja')->assertDontSee('id="form-keputusan"', false);
        $this->actingAs($admin)->get(route('verifikator.klaim.index'))->assertOk();
        $this->actingAs($admin)->get(route('verifikator.inovasi.show', $inovasi))->assertOk()->assertDontSee('Jalankan ulang screening');
        $this->actingAs($admin)->get(route('verifikator.riwayat.index'))->assertOk();

        // Menetapkan keputusan akhir: hanya Verifikator.
        $this->actingAs($admin)->post(route('verifikator.klaim.putuskan', $klaim), ['keputusan' => 'Sesuai'])->assertForbidden();
        $this->actingAs($pemilik)->post(route('verifikator.klaim.putuskan', $klaim), ['keputusan' => 'Sesuai'])->assertForbidden();
        $this->actingAs($admin)->post(route('verifikator.inovasi.screening', $inovasi))->assertForbidden();
        $this->assertSame('Dalam Verifikasi', $klaim->fresh()->status_klaim);

        // Master data, akun, ambang (kalibrasi), token API: hanya Admin.
        foreach (['admin.indikator.index', 'admin.kelola-akun', 'admin.kalibrasi.index', 'admin.api-token.index', 'admin.log-audit.index'] as $rute) {
            $this->actingAs($verifikator)->get(route($rute))->assertForbidden();
            $this->actingAs($pemilik)->get(route($rute))->assertForbidden();
            $this->actingAs($admin)->get(route($rute))->assertOk();
        }

        // Rekapitulasi: Verifikator dan Admin; Inovator hanya lewat halaman inovasinya sendiri.
        $this->actingAs($verifikator)->get(route('verifikator.laporan.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.laporan.index'))->assertOk();
        $this->actingAs($pemilik)->get(route('verifikator.laporan.index'))->assertForbidden();
        $this->actingAs($pemilik)->get(route('inovator.inovasi.show', $inovasi))->assertOk();
        $this->actingAs($inovatorLain)->get(route('inovator.inovasi.show', $inovasi))->assertForbidden();

        // Menghapus jejak audit: tidak ada peran yang bisa (tidak ada rute ubah/hapus log audit).
        $ubahAudit = collect(Route::getRoutes())->filter(fn ($r) => str_contains($r->uri(), 'log-audit')
            && array_intersect($r->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']));
        $this->assertCount(0, $ubahAudit);
    }
}
