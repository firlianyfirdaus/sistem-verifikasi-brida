<?php

namespace Tests\Feature;

use App\Models\Inovasi;
use App\Models\User;
use App\Models\Opd;
use App\Models\ImporLaporan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Carbon\Carbon;

class CleanupImporLaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_pembersihan_temp_impor_laporan_kedaluwarsa()
    {
        Storage::fake('local');
        Storage::disk('local')->put('test.pdf', 'dummy');

        $opd = Opd::create(['nama_opd' => 'OPD 1']);
        $user = User::create(['name' => 'User 1', 'email' => 'u@t.c', 'password' => bcrypt('password'), 'id_opd' => $opd->id]);
        $inovasi = Inovasi::create(['nama_inovasi' => 'I1', 'id_pengguna' => $user->id, 'opd_pengusul' => $opd->id, 'id_opd' => $opd->id, 'tahun_ukur' => 2024, 'tahapan' => 'Implementasi']);

        // Impor yang sudah lama (> 24 jam) dan masih gagal/menunggu
        $imporLama = ImporLaporan::create([
            'id_inovasi' => $inovasi->id,
            'id_pengguna' => $user->id,
            'nama_berkas' => 'test.pdf',
            'status' => 'menunggu_konfirmasi',
            'path_privat' => 'test.pdf',
            'hash_sha256' => 'testhash',
            'created_at' => Carbon::now()->subHours(25)
        ]);

        // Impor yang baru
        $imporBaru = ImporLaporan::create([
            'id_inovasi' => $inovasi->id,
            'id_pengguna' => $user->id,
            'nama_berkas' => 'test2.pdf',
            'status' => 'menunggu_konfirmasi',
            'path_privat' => 'test2.pdf',
            'hash_sha256' => 'testhash2',
            'created_at' => Carbon::now()->subHours(10)
        ]);

        // Override timestamps
        $imporLama->created_at = Carbon::now()->subHours(25);
        $imporLama->save(['timestamps' => false]);

        $this->assertDatabaseHas('impor_laporans', ['id' => $imporLama->id]);
        $this->assertDatabaseHas('impor_laporans', ['id' => $imporBaru->id]);

        // Run schedule
        Artisan::call('impor:cleanup');

        $this->assertDatabaseMissing('impor_laporans', ['id' => $imporLama->id]);
        $this->assertDatabaseHas('impor_laporans', ['id' => $imporBaru->id]);
    }

    public function test_berkas_laporan_dihapus_setelah_proses_selesai()
    {
        Storage::fake('local');
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('laporan.pdf', '%PDF-1.4 mock');
        
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Inovator']);
        
        $opd = Opd::create(['nama_opd' => 'OPD 1']);
        $user = User::create(['name' => 'User 1', 'email' => 'u2@t.c', 'password' => bcrypt('password'), 'id_opd' => $opd->id]);
        $user->assignRole('Inovator');
        $inovasi = Inovasi::create(['nama_inovasi' => 'I1', 'id_pengguna' => $user->id, 'opd_pengusul' => $opd->id, 'id_opd' => $opd->id, 'tahun_ukur' => 2024, 'tahapan' => 'Implementasi']);
        
        $this->actingAs($user);
        
        $impor = ImporLaporan::create([
            'id_inovasi' => $inovasi->id,
            'id_pengguna' => $user->id,
            'nama_berkas' => 'test.pdf',
            'status' => 'menunggu_konfirmasi',
            'path_privat' => 'impor_laporan_privat/test.pdf',
            'hash_sha256' => 'testhash',
        ]);
        
        Storage::disk('local')->put('impor_laporan_privat/test.pdf', 'dummy');
        $this->assertTrue(Storage::disk('local')->exists('impor_laporan_privat/test.pdf'));

        $baris = \App\Models\ImporBaris::create([
            'id_impor' => $impor->id,
            'nomor_baris' => 1,
            'nama_indikator_laporan' => 'Test',
            'status_pemetaan' => 'tidak_tersedia', // will be skipped, but finishes import
        ]);

        $response = $this->post(route('inovator.impor-laporan.proses', $impor->id), [
            'baris' => [
                [
                    'id' => $baris->id,
                    'pilih' => 0
                ]
            ]
        ]);

        $response->assertRedirect();
        
        $impor->refresh();
        $this->assertEquals('selesai', $impor->status);
        $this->assertFalse(Storage::disk('local')->exists('impor_laporan_privat/test.pdf'));
    }

    public function test_berkas_laporan_dihapus_jika_gagal_parsing()
    {
        Storage::fake('local');
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('laporan.pdf', '%PDF-1.4 mock');
        
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Inovator']);
        
        $opd = Opd::create(['nama_opd' => 'OPD 1']);
        $user = User::create(['name' => 'User 1', 'email' => 'u3@t.c', 'password' => bcrypt('password'), 'id_opd' => $opd->id]);
        $user->assignRole('Inovator');
        $inovasi = Inovasi::create(['nama_inovasi' => 'I1', 'id_pengguna' => $user->id, 'opd_pengusul' => $opd->id, 'id_opd' => $opd->id, 'tahun_ukur' => 2024, 'tahapan' => 'Implementasi']);
        
        $this->actingAs($user);
        
        // When we hit store, the file is uploaded. But it will fail python parser (because it's just dummy).
        $response = $this->post(route('inovator.inovasi.impor.store', $inovasi->id), [
            'laporan_pdf' => $file
        ]);

        $impor = ImporLaporan::first();
        $this->assertEquals('gagal', $impor->status);
        
        // Assert file is deleted
        $this->assertFalse(Storage::disk('local')->exists($impor->path_privat));
    }
}
