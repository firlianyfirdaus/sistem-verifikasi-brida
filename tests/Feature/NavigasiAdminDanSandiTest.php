<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tahap 8H: tombol lihat sandi di setiap kolom kata sandi, dan navigasi indikator yang kembali
 * ke halaman asal (daftar atau detail) dengan jejak halaman yang jelas.
 */
class NavigasiAdminDanSandiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Indikator $indikator;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['Admin', 'Inovator', 'Verifikator'] as $r) {
            Role::firstOrCreate(['name' => $r]);
        }
        $opd = Opd::create(['nama_opd' => 'OPD Uji', 'singkatan' => 'UJI']);
        $this->admin = User::factory()->create(['id_opd' => $opd->id]);
        $this->admin->assignRole('Admin');
        $this->indikator = Indikator::create([
            'nomor_urut' => 1, 'nama' => 'Regulasi Inovasi Daerah', 'bobot' => 3,
            'wajib' => true, 'tahun_berlaku' => 2026,
        ]);
    }

    private function dataUbah(array $tambah = []): array
    {
        return $tambah + [
            'nomor_urut' => 1, 'nama' => 'Regulasi Inovasi Daerah', 'bobot' => 3,
            'wajib' => 1, 'tahun_berlaku' => 2026,
        ];
    }

    public function test_halaman_dengan_kata_sandi_memuat_tombol_lihat_sandi(): void
    {
        $this->actingAs($this->admin)->get(route('admin.akun.create'))
            ->assertOk()
            ->assertSee('Tampilkan kata sandi', false)
            ->assertSee('input[type="password"]', false);

        auth()->logout();
        $this->get(route('login'))->assertOk()->assertSee('Tampilkan kata sandi', false);
    }

    public function test_edit_dari_daftar_kembali_ke_daftar(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.indikator.edit', ['indikator' => $this->indikator, 'dari' => 'daftar']))
            ->assertOk()
            ->assertSee('Kelola Indikator')
            ->assertSee('name="dari" value="daftar"', false);

        $this->actingAs($this->admin)
            ->put(route('admin.indikator.update', $this->indikator), $this->dataUbah(['dari' => 'daftar']))
            ->assertRedirect(route('admin.indikator.index', ['tahun' => 2026]));
    }

    public function test_edit_dari_detail_kembali_ke_detail(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.indikator.edit', $this->indikator))
            ->assertOk()
            ->assertSee('name="dari" value="detail"', false)
            ->assertSee('Jejak halaman', false);

        $this->actingAs($this->admin)
            ->put(route('admin.indikator.update', $this->indikator), $this->dataUbah())
            ->assertRedirect(route('admin.indikator.show', $this->indikator));
    }

    public function test_daftar_indikator_membuka_edit_dengan_penanda_asal(): void
    {
        $this->actingAs($this->admin)->get(route('admin.indikator.index'))
            ->assertOk()
            ->assertSee('dari=daftar', false);
    }
}
