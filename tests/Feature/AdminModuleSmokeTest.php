<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminModuleSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Inovator']);
        Role::firstOrCreate(['name' => 'Verifikator']);

        $opd = Opd::create(['nama_opd' => 'OPD Uji', 'singkatan' => 'UJI']);

        $this->admin = User::factory()->create(['id_opd' => $opd->id]);
        $this->admin->assignRole('Admin');

        $indikator = Indikator::create([
            'nomor_urut' => 1,
            'nama' => 'Regulasi Inovasi Daerah',
            'bobot' => 10,
            'wajib' => true,
            'tahun_berlaku' => 2026,
        ]);
        $indikator->parameters()->create([
            'level_bintang' => 1,
            'kriteria_teks' => 'Ada regulasi berupa SK',
            'jenis_eviden' => 'SK',
            'jumlah_eviden_minimum' => 1,
            'tahun_berlaku' => 2026,
        ]);
    }

    public function test_semua_halaman_admin_render_200(): void
    {
        $indikator = Indikator::first();

        $routes = [
            route('dashboard'),
            route('admin.master-data'),
            route('admin.kelola-akun'),
            route('admin.akun.create'),
            route('admin.opd.index'),
            route('admin.opd.create'),
            route('admin.indikator.index'),
            route('admin.indikator.create'),
            route('admin.indikator.show', $indikator),
            route('admin.indikator.edit', $indikator),
            route('admin.log-audit.index'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($this->admin)->get($url)->assertStatus(200);
        }
    }

    public function test_admin_dapat_membuat_opd_indikator_parameter_dan_akun(): void
    {
        // Buat OPD
        $this->actingAs($this->admin)->post(route('admin.opd.store'), [
            'nama_opd' => 'Dinas Baru',
            'singkatan' => 'DB',
        ])->assertRedirect(route('admin.opd.index'));
        $this->assertDatabaseHas('opds', ['nama_opd' => 'Dinas Baru']);

        // Buat Indikator
        $this->actingAs($this->admin)->post(route('admin.indikator.store'), [
            'nomor_urut' => 2,
            'nama' => 'SDM Inovasi',
            'bobot' => 8,
            'wajib' => 0,
            'tahun_berlaku' => 2026,
        ])->assertRedirect();
        $this->assertDatabaseHas('indikators', ['nama' => 'SDM Inovasi']);

        // Tambah parameter ke indikator baru
        $indikatorBaru = Indikator::where('nama', 'SDM Inovasi')->first();
        $this->actingAs($this->admin)->post(route('admin.indikator.parameter.store', $indikatorBaru), [
            'level_bintang' => 1,
            'kriteria_teks' => 'Ada minimal 1 SDM',
            'jenis_eviden' => 'SK',
            'jumlah_eviden_minimum' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('parameters', ['id_indikator' => $indikatorBaru->id, 'level_bintang' => 1]);

        // Buat Akun Inovator
        $opd = Opd::first();
        $this->actingAs($this->admin)->post(route('admin.akun.store'), [
            'name' => 'Inovator Baru',
            'email' => 'inovatorbaru@example.com',
            'peran' => 'Inovator',
            'id_opd' => $opd->id,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('admin.kelola-akun'));
        $this->assertDatabaseHas('users', ['email' => 'inovatorbaru@example.com']);

        $baru = User::where('email', 'inovatorbaru@example.com')->first();
        $this->assertTrue($baru->hasRole('Inovator'));

        // Toggle status
        $this->actingAs($this->admin)->patch(route('admin.akun.toggle-status', $baru))->assertRedirect();
        $this->assertFalse($baru->fresh()->status_aktif);
    }

    public function test_non_admin_tidak_bisa_akses(): void
    {
        $inovator = User::factory()->create();
        $inovator->assignRole('Inovator');

        $this->actingAs($inovator)->get(route('admin.master-data'))->assertForbidden();
    }
}
