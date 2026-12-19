<?php

namespace Tests\Feature;

use App\Models\DokumenEviden;
use App\Models\Indikator;
use App\Models\Inovasi;
use App\Models\KlaimIndikator;
use App\Models\Opd;
use App\Models\Parameter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Satu berkas eviden yang memuat bukti beberapa slot (berkas gabungan). */
class BerkasGabunganSlotTest extends TestCase
{
    use RefreshDatabase;

    private User $inovator;

    private KlaimIndikator $klaim;

    private Inovasi $inovasi;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => 'Inovator']);
        Role::firstOrCreate(['name' => 'Verifikator']);

        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $this->inovator = User::create(['name' => 'Inovator', 'email' => 'ino@test.com', 'password' => bcrypt('x'), 'id_opd' => $opd->id]);
        $this->inovator->assignRole('Inovator');

        $inovasi = $this->inovasi = Inovasi::create([
            'nama_inovasi' => 'Inovasi Gabungan', 'id_pengguna' => $this->inovator->id,
            'opd_pengusul' => $opd->id, 'id_opd' => $opd->id, 'tahun_ukur' => 2026, 'tahapan' => 'Implementasi',
        ]);
        $ind = Indikator::create([
            'nomor_urut' => 11, 'nama' => 'Kuantitas Media Informasi Layanan', 'bobot' => 1,
            'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true,
        ]);
        $param = Parameter::create([
            'id_indikator' => $ind->id, 'level_bintang' => 3, 'kriteria_teks' => '3 media atau lebih',
            'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 3,
            'aturan_keras' => ['format_diizinkan' => ['pdf'], 'ukuran_maks_mb' => 2],
            'slot_eviden' => [
                ['kode' => 'media_tatapmuka', 'label' => 'Tatap Muka', 'format' => ['pdf'], 'min' => 0],
                ['kode' => 'media_hotline', 'label' => 'Hotline', 'format' => ['pdf'], 'min' => 0],
                ['kode' => 'media_medsos', 'label' => 'Media Sosial', 'format' => ['pdf'], 'min' => 0],
                ['kode' => 'media_daring', 'label' => 'Layanan Daring', 'format' => ['pdf'], 'min' => 0],
            ],
        ]);
        $this->klaim = KlaimIndikator::create([
            'id_inovasi' => $inovasi->id, 'id_indikator' => $ind->id, 'id_parameter' => $param->id, 'status_klaim' => 'Menunggu Eviden',
        ]);
    }

    private function berkas(string $nama, string $slot): DokumenEviden
    {
        return DokumenEviden::create([
            'id_klaim' => $this->klaim->id, 'nama_berkas' => $nama, 'path_penyimpanan' => "eviden/{$nama}",
            'mime_type' => 'pdf', 'ukuran_byte' => 1024, 'hash_sha256' => md5($nama),
            'status_proses' => 'Selesai', 'waktu_unggah' => now(), 'slot' => $slot,
        ]);
    }

    public function test_berkas_gabungan_menghitung_slot_tambahan_untuk_syarat_kirim(): void
    {
        $gabungan = $this->berkas('manual-dan-hotline.pdf', 'media_tatapmuka');
        $this->berkas('medsos.pdf', 'media_medsos');
        $this->assertFalse($this->klaim->isSiapKirim());

        $this->actingAs($this->inovator)
            ->postJson(route('inovator.klaim.slot-tambahan', $this->klaim), [
                'id_dokumen' => $gabungan->id,
                'slot_tambahan' => ['media_hotline', 'media_tatapmuka', 'bukan_slot'],
            ])
            ->assertOk()
            ->assertJson(['status' => 'success', 'slot_tambahan' => ['media_hotline'], 'siap_kirim' => true]);

        $gabungan->refresh();
        $this->assertSame(['media_hotline'], $gabungan->slot_tambahan);
        $this->assertSame(3, $this->klaim->fresh()->hitungSlotBerbedaTerisi());
        $this->assertTrue($this->klaim->fresh()->isSiapKirim());
        $this->assertDatabaseHas('log_audits', ['entitas' => 'DokumenEviden', 'id_entitas' => $gabungan->id, 'aksi' => 'slot_tambahan']);

        // Tampil di slot tambahan pada pengelompokan verifikator.
        $grup = $this->klaim->fresh()->kelompokkanDokumenPerSlot();
        $this->assertSame([$gabungan->id], $grup['per_slot']['media_hotline']->pluck('id')->all());
    }

    public function test_pindah_slot_utama_membuang_slot_tambahan_yang_sama(): void
    {
        $dok = $this->berkas('gabungan.pdf', 'media_tatapmuka');
        $dok->update(['slot_tambahan' => ['media_hotline', 'media_medsos']]);

        $this->actingAs($this->inovator)
            ->postJson(route('inovator.klaim.pindah-slot', $this->klaim), ['id_dokumen' => $dok->id, 'slot_tujuan' => 'media_hotline'])
            ->assertOk();

        $this->assertSame(['media_medsos'], $dok->fresh()->slot_tambahan);
    }

    public function test_klaim_terkirim_tidak_bisa_diubah(): void
    {
        $dok = $this->berkas('gabungan.pdf', 'media_tatapmuka');
        $this->klaim->update(['status_klaim' => 'Dalam Verifikasi']);

        $this->actingAs($this->inovator)
            ->postJson(route('inovator.klaim.slot-tambahan', $this->klaim), ['id_dokumen' => $dok->id, 'slot_tambahan' => ['media_hotline']])
            ->assertStatus(422);
        $this->assertNull($dok->fresh()->slot_tambahan);
    }

    public function test_daftar_berkas_mengatur_slot_utama_dan_tambahan_menurut_urutan_parameter(): void
    {
        $dok = $this->berkas('gabungan.pdf', 'media_medsos');

        $this->actingAs($this->inovator)
            ->postJson(route('inovator.klaim.atur-slot-berkas', $this->klaim), [
                'id_dokumen' => $dok->id,
                'slot_dimuat' => ['media_medsos', 'media_hotline', 'media_tatapmuka', 'palsu'],
            ])
            ->assertOk()
            ->assertJson(['slot' => 'media_tatapmuka', 'slot_tambahan' => ['media_hotline', 'media_medsos'], 'siap_kirim' => true]);

        $dok->refresh();
        $this->assertSame('media_tatapmuka', $dok->slot);
        $this->assertSame(['media_hotline', 'media_medsos'], $dok->slot_tambahan);
        $this->assertTrue($dok->is_dipindah_manual);

        // Semua centang dilepas: berkas belum ditempatkan.
        $this->actingAs($this->inovator)
            ->postJson(route('inovator.klaim.atur-slot-berkas', $this->klaim), ['id_dokumen' => $dok->id, 'slot_dimuat' => []])
            ->assertOk()->assertJson(['slot' => null, 'siap_kirim' => false]);
        $this->assertNull($dok->fresh()->slot);
        $this->assertNull($dok->fresh()->slot_tambahan);
    }

    public function test_unggah_berkas_baru_dengan_beberapa_jenis_sekaligus(): void
    {
        Storage::fake('public');
        $berkas = UploadedFile::fake()->createWithContent('media-gabungan.pdf', '%PDF-1.4 isi gabungan');

        $this->actingAs($this->inovator)
            ->postJson(route('inovator.inovasi.klaim.simpan', [$this->inovasi->id, $this->klaim->id_indikator]), [
                'id_parameter' => $this->klaim->id_parameter,
                'files' => [$berkas],
                'slot' => ['media_tatapmuka'],
                'slot_tambahan' => [['media_hotline', 'media_medsos', 'media_tatapmuka', 'palsu']],
            ])
            ->assertOk();

        $dok = DokumenEviden::where('id_klaim', $this->klaim->id)->sole();
        $this->assertSame('media_tatapmuka', $dok->slot);
        $this->assertSame(['media_hotline', 'media_medsos'], $dok->slot_tambahan);
        $this->assertSame(3, $this->klaim->fresh()->hitungSlotBerbedaTerisi());
    }

    public function test_halaman_klaim_memuat_tampilan_daftar_berkas(): void
    {
        $this->berkas('gabungan.pdf', 'media_tatapmuka');

        $this->actingAs($this->inovator)
            ->get(route('inovator.inovasi.klaim', [$this->inovasi->id, $this->klaim->id_indikator]))
            ->assertOk()
            ->assertSee('Berkas ini memuat:')
            ->assertSee('Tambah berkas');
    }
}
