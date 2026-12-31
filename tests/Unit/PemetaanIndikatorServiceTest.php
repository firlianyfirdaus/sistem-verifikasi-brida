<?php

namespace Tests\Unit;

use App\Models\Indikator;
use App\Services\PemetaanIndikatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PemetaanIndikatorServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PemetaanIndikatorService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PemetaanIndikatorService();

        // Create standard indiks
        Indikator::create(['nomor_urut' => 11, 'nama' => 'Kemudahan Informasi Layanan', 'bobot' => 2, 'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        Indikator::create(['nomor_urut' => 13, 'nama' => 'Layanan Terintegrasi', 'bobot' => 2, 'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        Indikator::create(['nomor_urut' => 15, 'nama' => 'Alat Kerja', 'bobot' => 2, 'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        Indikator::create(['nomor_urut' => 4, 'nama' => 'Bimtek Inovasi', 'bobot' => 2, 'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        Indikator::create(['nomor_urut' => 20, 'nama' => 'Video inovasi daerah', 'bobot' => 2, 'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        Indikator::create(['nomor_urut' => 2, 'nama' => 'Ketersediaan dan peran SDM terhadap inovasi daerah', 'bobot' => 2, 'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        Indikator::create(['nomor_urut' => 18, 'nama' => 'Penyelesaian Layanan Pengaduan', 'bobot' => 2, 'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
    }

    public static function indikatorDataProvider()
    {
        return [
            'Pemetaan dengan nama sama persis' => ['Kemudahan Informasi Layanan', 11, 'otomatis'],
            'Pemetaan nama beda case' => ['LAYANAN TERINTEGRASI', 13, 'otomatis'],
            'Pemetaan berdasarkan nama bukan nomor' => ['Alat Kerja', 15, 'otomatis'], // (di laporan mungkin ditulis "3. Alat Kerja" atau sekadar "Alat Kerja" dan terpetakan)
            'Pemetaan dengan imbuhan nomor di depan' => ['4. Bimtek Inovasi', 4, 'otomatis'],
            'Pemetaan dengan varian huruf besar kecil' => ['Video inovasi Daerah', 20, 'otomatis'],
            'Pemetaan nama versi lama' => ['Ketersediaan SDM', 2, 'perlu_konfirmasi'], // ini nama lama dari 'Ketersediaan dan peran SDM terhadap inovasi daerah' yang ada di config/pemetaan_indikator.json
            'Pemetaan nama tidak terduga tapi mirip' => ['Penyelesaian Pengaduan Layanan', 18, 'perlu_konfirmasi'],
            'Nama tak dikenal menghasilkan tidak terpetakan' => ['Inovasi Paling Bagus Sedunia', null, 'tidak_dapat_dipetakan'],
        ];
    }

    public function test_baris_dampak_laporan_dipetakan_ke_kemanfaatan_varian_dampak(): void
    {
        // Baris 26 laporan SIMAPAN (format BSKDN 2026).
        $hasil = $this->service->petakan('Dampak atau perubahan yang terukur melalui tren capaian yang positif dalam rentang waktu tertentu, sesuai dengan proses dan tahapan implementasi inovasi daerah yang dilaporkan', 2026);

        $this->assertEquals(16, $hasil['nomor_urut']);
        $this->assertSame('Dampak', $hasil['varian']);
        $this->assertSame('otomatis', $hasil['status']);
    }

    #[DataProvider('indikatorDataProvider')]
    public function test_pemetaan($namaLaporan, $expectedNomorUrut, $expectedStatus)
    {
        $hasil = $this->service->petakan($namaLaporan, 2026);
        $this->assertEquals($expectedStatus, $hasil['status']);
        
        if ($expectedNomorUrut !== null) {
            $this->assertEquals($expectedNomorUrut, $hasil['nomor_urut']);
        } else {
            $this->assertNull($hasil['nomor_urut']);
        }
    }
}
