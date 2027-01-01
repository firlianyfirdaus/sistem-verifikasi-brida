<?php

namespace Tests\Feature;

use App\Models\ImporBaris;
use App\Models\ImporLaporan;
use App\Models\Indikator;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Models\LogAudit;
use App\Models\Opd;
use App\Models\Parameter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Bintang klaim di halaman konfirmasi impor dipilih sendiri oleh inovator,
 * tidak diisi otomatis dari hasil baca teks laporan.
 */
class PilihBintangKlaimImporTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Inovasi $inovasi;

    private ImporLaporan $impor;

    private ImporBaris $baris;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();

        \Spatie\Permission\Models\Role::create(['name' => 'Inovator']);
        $opd = Opd::create(['nama_opd' => 'OPD Uji']);
        $this->user = User::create(['name' => 'Inovator Uji', 'email' => 'inov@test.com', 'password' => bcrypt('password'), 'id_opd' => $opd->id]);
        $this->user->assignRole('Inovator');
        $this->inovasi = Inovasi::create(['nama_inovasi' => 'Inovasi Uji', 'id_pengguna' => $this->user->id, 'opd_pengusul' => $opd->id, 'id_opd' => $opd->id, 'tahun_ukur' => 2026, 'tahapan' => 'Implementasi']);

        $indikator = Indikator::create(['nomor_urut' => 1, 'nama' => 'Regulasi Inovasi Daerah', 'bobot' => 3, 'tahun_berlaku' => 2026, 'wajib' => true, 'sumber_data' => 'opd', 'is_active' => true]);
        foreach ([1, 2, 3] as $level) {
            Parameter::create(['id_indikator' => $indikator->id, 'level_bintang' => $level, 'kriteria_teks' => "Kriteria $level", 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        }

        $this->impor = ImporLaporan::create([
            'id_inovasi' => $this->inovasi->id,
            'id_pengguna' => $this->user->id,
            'nama_berkas' => 'laporan.pdf',
            'status' => 'menunggu_konfirmasi',
            'path_privat' => 'uji/laporan.pdf',
            'hash_sha256' => 'hashuji',
        ]);

        $this->baris = ImporBaris::create([
            'id_impor' => $this->impor->id,
            'nomor_baris' => 1,
            'nama_indikator_laporan' => 'Regulasi Inovasi Daerah',
            'id_indikator_terpetakan' => $indikator->id,
            'bintang_terdeteksi' => 3,
            'status_pemetaan' => 'otomatis',
            'dikonfirmasi' => false,
            'teks_informasi' => 'Peraturan Daerah',
        ]);
    }

    public function test_halaman_konfirmasi_tidak_memilihkan_bintang(): void
    {
        $respons = $this->actingAs($this->user)->get(route('inovator.impor-laporan.konfirmasi', $this->impor->id));

        $respons->assertOk();
        $respons->assertSee('Bintang klaim');
        $respons->assertSee('Pilih bintang sesuai bukti yang Anda miliki');
        $this->assertDoesNotMatchRegularExpression('/<option value="3"\s+selected/', $respons->getContent());
    }

    public function test_baris_dicentang_tanpa_bintang_ditolak(): void
    {
        $respons = $this->actingAs($this->user)
            ->from(route('inovator.impor-laporan.konfirmasi', $this->impor->id))
            ->post(route('inovator.impor-laporan.proses', $this->impor->id), [
                'baris' => [['id' => $this->baris->id, 'pilih' => 1, 'indikator_id_terpetakan' => '1']],
            ]);

        $respons->assertRedirect(route('inovator.impor-laporan.konfirmasi', $this->impor->id));
        $respons->assertSessionHasErrors('bintang');
        $this->assertSame('menunggu_konfirmasi', $this->impor->fresh()->status);
        $this->assertSame(0, KlaimIndikator::where('id_inovasi', $this->inovasi->id)->count());
    }

    public function test_bintang_pilihan_inovator_dipakai_dan_perbedaan_dicatat(): void
    {
        $respons = $this->actingAs($this->user)->post(route('inovator.impor-laporan.proses', $this->impor->id), [
            'baris' => [['id' => $this->baris->id, 'pilih' => 1, 'indikator_id_terpetakan' => '1', 'parameter_bintang_terpetakan' => 2]],
        ]);

        $respons->assertRedirect(route('inovator.impor-laporan.show', $this->impor->id));
        $this->assertSame(2, (int) $this->baris->fresh()->bintang_terdeteksi);

        $klaim = KlaimIndikator::where('id_inovasi', $this->inovasi->id)->firstOrFail();
        $this->assertSame(2, (int) Parameter::find($klaim->id_parameter)->level_bintang);

        $log = LogAudit::where('aksi', 'pilih_bintang_klaim')->where('id_entitas', $this->baris->id)->firstOrFail();
        $this->assertSame('3', $log->status_sebelum);
        $this->assertSame('2', $log->status_sesudah);
    }

    public function test_bintang_di_luar_1_sampai_3_ditolak(): void
    {
        $respons = $this->actingAs($this->user)->post(route('inovator.impor-laporan.proses', $this->impor->id), [
            'baris' => [['id' => $this->baris->id, 'pilih' => 1, 'indikator_id_terpetakan' => '1', 'parameter_bintang_terpetakan' => 5]],
        ]);

        $respons->assertSessionHasErrors('baris.0.parameter_bintang_terpetakan');
        $this->assertSame('menunggu_konfirmasi', $this->impor->fresh()->status);
    }
}
