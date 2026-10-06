<?php

namespace Tests\Feature;

use App\Models\Inovasi;
use App\Models\Indikator;
use App\Models\User;
use App\Models\Opd;
use App\Models\Parameter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DokumenEvidenManualTest extends TestCase
{
    use RefreshDatabase;

    public function test_unggah_manual_alur_a_tetap_berjalan()
    {
        Storage::fake('public');
        
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Inovator']);
        
        $opd = Opd::create(['nama_opd' => 'OPD 1']);
        $user = User::create(['name' => 'User 1', 'email' => 'u1@test.com', 'password' => bcrypt('password'), 'id_opd' => $opd->id]);
        $user->assignRole('Inovator');
        
        $inovasi = Inovasi::create(['nama_inovasi' => 'Inovasi 1', 'id_pengguna' => $user->id, 'opd_pengusul' => $opd->id, 'id_opd' => $opd->id, 'tahun_ukur' => 2024, 'tahapan' => 'Implementasi']);
        
        $indikator = Indikator::create(['nomor_urut' => 2, 'nama' => 'SDM', 'bobot' => 2, 'tahun_berlaku' => 2024, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        $param = Parameter::create(['id_indikator' => $indikator->id, 'level_bintang' => 2, 'kriteria_teks' => '11-30', 'aturan_keras' => ['format_diizinkan' => ['pdf'], 'ukuran_maks_mb' => 2], 'tahun_berlaku' => 2024, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        
        $this->actingAs($user);
        
        $file = UploadedFile::fake()->createWithContent('manual.pdf', '%PDF-1.4');
        
        $response = $this->postJson(route('inovator.inovasi.klaim.simpan', [$inovasi->id, $indikator->id]), [
            'id_parameter' => $param->id,
            'files' => [$file],
            'nama_berkas' => ['manual.pdf'],
            'tahun_eviden' => ['2024'],
            'slot' => ['slot-1']
        ]);
        
        $response->assertStatus(200);
        
        // Memastikan tersimpan di DB
        $this->assertDatabaseHas('klaim_indikators', [
            'id_inovasi' => $inovasi->id,
            'status_klaim' => 'Dalam Verifikasi'
        ]);
        
        $this->assertDatabaseHas('dokumen_evidens', [
            'nama_berkas' => 'manual.pdf'
        ]);
        
        $rec = \App\Models\DokumenEviden::where('nama_berkas', 'manual.pdf')->first();
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('dokumen_evidens', 'id_impor_baris'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('dokumen_evidens', 'is_diimpor'));
        
        $this->assertNull($rec->id_impor_baris);
        $this->assertFalse($rec->is_diimpor);
    }

    public function test_unggah_manual_file_tidak_diizinkan_ditolak()
    {
        Storage::fake('public');
        
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Inovator']);
        
        $opd = Opd::firstOrCreate(['nama_opd' => 'OPD 1']);
        $user = User::firstOrCreate(['email' => 'u1@test.com'], ['name' => 'User 1', 'password' => bcrypt('password'), 'id_opd' => $opd->id]);
        $user->assignRole('Inovator');
        
        $inovasi = Inovasi::firstOrCreate(['nama_inovasi' => 'Inovasi 1'], ['id_pengguna' => $user->id, 'opd_pengusul' => $opd->id, 'id_opd' => $opd->id, 'tahun_ukur' => 2024, 'tahapan' => 'Implementasi']);
        
        $indikator = Indikator::firstOrCreate(['nomor_urut' => 2], ['nama' => 'SDM', 'bobot' => 2, 'tahun_berlaku' => 2024, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        $param = Parameter::firstOrCreate(['id_indikator' => $indikator->id, 'level_bintang' => 2], ['kriteria_teks' => '11-30', 'aturan_keras' => ['format_diizinkan' => ['pdf'], 'ukuran_maks_mb' => 2], 'tahun_berlaku' => 2024, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        
        $this->actingAs($user);
        
        $file = UploadedFile::fake()->createWithContent('malware.exe', 'MZ...');
        
        $response = $this->postJson(route('inovator.inovasi.klaim.simpan', [$inovasi->id, $indikator->id]), [
            'id_parameter' => $param->id,
            'files' => [$file],
            'nama_berkas' => ['malware.exe'],
            'tahun_eviden' => ['2024'],
            'slot' => ['slot-1']
        ]);
        
        $response->assertStatus(422);
        $response->assertJsonFragment(['message' => 'Format file malware.exe tidak diizinkan.']);
        
        $this->assertDatabaseMissing('dokumen_evidens', [
            'nama_berkas' => 'malware.exe'
        ]);
    }

    public function test_unggah_manual_file_palsu_berekstensi_pdf_ditolak()
    {
        Storage::fake('public');
        
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Inovator']);
        
        $opd = Opd::firstOrCreate(['nama_opd' => 'OPD 1']);
        $user = User::firstOrCreate(['email' => 'u1@test.com'], ['name' => 'User 1', 'password' => bcrypt('password'), 'id_opd' => $opd->id]);
        $user->assignRole('Inovator');
        
        $inovasi = Inovasi::firstOrCreate(['nama_inovasi' => 'Inovasi 1'], ['id_pengguna' => $user->id, 'opd_pengusul' => $opd->id, 'id_opd' => $opd->id, 'tahun_ukur' => 2024, 'tahapan' => 'Implementasi']);
        $indikator = Indikator::firstOrCreate(['nomor_urut' => 2], ['nama' => 'SDM', 'bobot' => 2, 'tahun_berlaku' => 2024, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        $param = Parameter::firstOrCreate(['id_indikator' => $indikator->id, 'level_bintang' => 2], ['kriteria_teks' => '11-30', 'aturan_keras' => ['format_diizinkan' => ['pdf'], 'ukuran_maks_mb' => 2], 'tahun_berlaku' => 2024, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        
        $this->actingAs($user);
        
        $file = UploadedFile::fake()->createWithContent('malware.pdf', 'MZ...this is an exe');
        
        $response = $this->postJson(route('inovator.inovasi.klaim.simpan', [$inovasi->id, $indikator->id]), [
            'id_parameter' => $param->id,
            'files' => [$file],
            'nama_berkas' => ['malware.pdf'],
            'tahun_eviden' => ['2024'],
            'slot' => ['slot-1']
        ]);
        
        $response->assertStatus(422);
        
        $this->assertDatabaseMissing('dokumen_evidens', [
            'nama_berkas' => 'malware.pdf'
        ]);
    }
}
