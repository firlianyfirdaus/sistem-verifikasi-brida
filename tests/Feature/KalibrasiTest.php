<?php

namespace Tests\Feature;

use App\Models\HasilScreening;
use App\Models\KeputusanVerifikasi;
use App\Models\KlaimIndikator;
use App\Models\User;
use App\Services\KalibrasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatDataScreening;
use Tests\TestCase;

/**
 * Tahap 8D: statistik kalibrasi (SRS UC-14) - kesepakatan usulan screening dan keputusan verifikator.
 */
class KalibrasiTest extends TestCase
{
    use MembuatDataScreening;
    use RefreshDatabase;

    private User $verifikator;

    private array $indikator = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->verifikator = User::factory()->create();
        $this->indikator[1] = $this->buatIndikatorScreening(1, 'Regulasi Inovasi Daerah', 3, true);
        $this->indikator[3] = $this->buatIndikatorScreening(3, 'Dukungan Anggaran', 2);
    }

    /** Klaim bintang $klaim dengan satu hasil screening dan satu keputusan verifikator. */
    private function pasangan(int $nomor, int $klaim, string $status, ?int $sistem, string $keputusan, ?int $disetujui, int $tahun = 2026): KlaimIndikator
    {
        $inovasi = $this->buatInovasiScreening('Inovasi Contoh '.uniqid());
        $inovasi->update(['tahun_ukur' => $tahun]);
        [$ind, $par] = $this->indikator[$nomor];
        $k = $this->buatKlaimScreening($inovasi, $ind, $par[$klaim], $keputusan);
        HasilScreening::create(['id_klaim' => $k->id, 'bintang_klaim' => $klaim, 'bintang_sistem' => $sistem,
            'status_screening' => $status, 'alasan' => 'uji']);
        KeputusanVerifikasi::create(['id_klaim' => $k->id, 'id_verifikator' => $this->verifikator->id, 'keputusan' => $keputusan,
            'bintang_disetujui' => $disetujui, 'waktu_keputusan' => now()->addMinute()]);

        return $k;
    }

    public function test_kesepakatan_per_indikator_per_usulan_dan_selisih(): void
    {
        $this->pasangan(1, 3, HasilScreening::COCOK, 3, 'Sesuai', 3);            // sama
        $this->pasangan(1, 3, HasilScreening::COCOK, 3, 'Sesuai', 2);            // beda bintang
        $this->pasangan(1, 2, HasilScreening::TIDAK_SESUAI, null, 'Tidak Sesuai', null); // sama
        $this->pasangan(3, 2, HasilScreening::TIDAK_COCOK, 3, 'Sesuai', 2);      // verifikator tetap bintang klaim -> beda
        $this->pasangan(3, 2, HasilScreening::PERLU_TINJAU_MANUAL, null, 'Sesuai', 2); // tanpa usulan
        $this->pasangan(3, 2, HasilScreening::COCOK, 2, 'Perlu Revisi', null);   // bukan keputusan akhir
        $this->pasangan(1, 3, HasilScreening::COCOK, 3, 'Sesuai', 3, 2025);      // tahun lain

        $d = app(KalibrasiService::class)->susun(2026);

        $this->assertSame(['pasangan' => 4, 'sama' => 2, 'persen' => 50, 'manual' => 1], $d['total']);
        $r1 = collect($d['per_indikator'])->firstWhere('nomor', 1);
        $this->assertSame([3, 2, 67, 0], [$r1['pasangan'], $r1['sama'], $r1['persen'], $r1['manual']]);
        $this->assertFalse($r1['cukup'], 'kurang dari 30 pasangan');
        $r3 = collect($d['per_indikator'])->firstWhere('nomor', 3);
        $this->assertSame([1, 0, 1], [$r3['pasangan'], $r3['sama'], $r3['manual']]);

        $cocok = collect($d['per_usulan'])->firstWhere('status', HasilScreening::COCOK);
        $this->assertSame([2, 1, 50], [$cocok['pasangan'], $cocok['sama'], $cocok['persen']]);
        $this->assertCount(2, $d['selisih']);
        $this->assertSame('Cocok (3 bintang)', collect($d['selisih'])->firstWhere('nomor', 1)['usulan']);
        $this->assertSame('Sesuai (2 bintang)', collect($d['selisih'])->firstWhere('nomor', 1)['keputusan']);

        $this->assertSame(5, app(KalibrasiService::class)->susun()['total']['pasangan'], 'tanpa filter tahun: semua tahun');
    }

    public function test_halaman_kalibrasi_hanya_untuk_admin(): void
    {
        $this->pasangan(1, 3, HasilScreening::COCOK, 3, 'Sesuai', 3);
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $this->actingAs($admin)->get(route('admin.kalibrasi.index', ['tahun' => 2026]))
            ->assertOk()->assertSee('Statistik Kalibrasi')->assertSee('Regulasi Inovasi Daerah')->assertSee('100%');

        $verifikator = User::factory()->create();
        $verifikator->assignRole('Verifikator');
        $this->actingAs($verifikator)->get(route('admin.kalibrasi.index'))->assertForbidden();
    }
}
