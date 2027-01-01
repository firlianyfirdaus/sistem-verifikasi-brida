<?php

namespace Tests\Unit;

use App\Services\DeteksiBintangService;
use App\Models\Indikator;
use App\Models\Parameter;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DeteksiBintangServiceTest extends TestCase
{
    use RefreshDatabase;

    protected DeteksiBintangService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DeteksiBintangService();

        // Siapkan master data indikator dan parameter (tahun ukur 2026)
        
        // 1. SDM
        $indSDM = Indikator::create(['nomor_urut' => 2, 'nama' => 'SDM', 'bobot' => 2, 'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        Parameter::create(['id_indikator' => $indSDM->id, 'level_bintang' => 3, 'kriteria_teks' => 'Lebih dari 30', 'aturan_keras' => '>30', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        Parameter::create(['id_indikator' => $indSDM->id, 'level_bintang' => 2, 'kriteria_teks' => '11-30', 'aturan_keras' => '>=11,<=30', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        Parameter::create(['id_indikator' => $indSDM->id, 'level_bintang' => 1, 'kriteria_teks' => '1-10', 'aturan_keras' => '>=1,<=10', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);

        // 2. Jejaring
        $indJejaring = Indikator::create(['nomor_urut' => 14, 'nama' => 'Jejaring', 'bobot' => 2, 'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        Parameter::create(['id_indikator' => $indJejaring->id, 'level_bintang' => 3, 'kriteria_teks' => 'Melibatkan 5 PD atau lebih', 'aturan_keras' => '>=5', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        Parameter::create(['id_indikator' => $indJejaring->id, 'level_bintang' => 2, 'kriteria_teks' => 'Melibatkan 3-4 PD', 'aturan_keras' => '>=3,<=4', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        Parameter::create(['id_indikator' => $indJejaring->id, 'level_bintang' => 1, 'kriteria_teks' => 'Melibatkan 1-2 PD', 'aturan_keras' => '>=1,<=2', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);

        // 3. Pengaduan
        $indPengaduan = Indikator::create(['nomor_urut' => 17, 'nama' => 'Pengaduan', 'bobot' => 2, 'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        Parameter::create(['id_indikator' => $indPengaduan->id, 'level_bintang' => 3, 'kriteria_teks' => '>=86%', 'aturan_keras' => '>=86', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        Parameter::create(['id_indikator' => $indPengaduan->id, 'level_bintang' => 2, 'kriteria_teks' => '51-85%', 'aturan_keras' => '>=51,<=85', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        Parameter::create(['id_indikator' => $indPengaduan->id, 'level_bintang' => 1, 'kriteria_teks' => '0-50%', 'aturan_keras' => '>=0,<=50', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);

        // 4. Kemanfaatan
        $indKemanfaatan = Indikator::create(['nomor_urut' => 8, 'nama' => 'Kemanfaatan', 'bobot' => 2, 'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        Parameter::create(['id_indikator' => $indKemanfaatan->id, 'level_bintang' => 3, 'kriteria_teks' => 'Lebih dari 201 orang', 'aturan_keras' => '>=201', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        Parameter::create(['id_indikator' => $indKemanfaatan->id, 'level_bintang' => 2, 'kriteria_teks' => '101-200 orang', 'aturan_keras' => '>=101,<=200', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        Parameter::create(['id_indikator' => $indKemanfaatan->id, 'level_bintang' => 1, 'kriteria_teks' => '1-100 orang', 'aturan_keras' => '>=1,<=100', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);

        // 5. Bimtek
        $indBimtek = Indikator::create(['nomor_urut' => 5, 'nama' => 'Bimtek', 'bobot' => 2, 'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        Parameter::create(['id_indikator' => $indBimtek->id, 'level_bintang' => 3, 'kriteria_teks' => '3 kali atau lebih', 'aturan_keras' => '>=3', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        Parameter::create(['id_indikator' => $indBimtek->id, 'level_bintang' => 2, 'kriteria_teks' => '2 kali', 'aturan_keras' => '>=2,<=2', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);
        Parameter::create(['id_indikator' => $indBimtek->id, 'level_bintang' => 1, 'kriteria_teks' => '1 kali', 'aturan_keras' => '>=1,<=1', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);

        // 6. Kemudahan Proses
        $indKemudahan = Indikator::create(['nomor_urut' => 20, 'nama' => 'Kemudahan Proses', 'bobot' => 2, 'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        Parameter::create(['id_indikator' => $indKemudahan->id, 'level_bintang' => 3, 'kriteria_teks' => 'Hasil inovasi diperoleh dalam waktu 1 hari', 'aturan_keras' => '<=1', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);

        // 7. Kecepatan Penciptaan Inovasi
        $indKecepatan = Indikator::create(['nomor_urut' => 7, 'nama' => 'Kecepatan', 'bobot' => 2, 'tahun_berlaku' => 2026, 'wajib' => false, 'sumber_data' => 'opd', 'is_active' => true]);
        Parameter::create(['id_indikator' => $indKecepatan->id, 'level_bintang' => 3, 'kriteria_teks' => 'Inovasi dapat diciptakan dalam waktu 1-4 bulan', 'aturan_keras' => '>=1,<=4', 'tahun_berlaku' => 2026, 'jenis_eviden' => 'dokumen', 'jumlah_eviden_minimum' => 1]);

    }

    public function test_sdm_batas_angka()
    {
        $this->assertEquals(1, $this->service->deteksi('10 orang', 2, 2026)['bintang']);
        $this->assertEquals(2, $this->service->deteksi('11 orang', 2, 2026)['bintang']);
        $this->assertEquals(2, $this->service->deteksi('30 orang', 2, 2026)['bintang']);
        $this->assertEquals(3, $this->service->deteksi('31 orang', 2, 2026)['bintang']);
    }

    public function test_jejaring_batas_angka()
    {
        $this->assertEquals(1, $this->service->deteksi('Melibatkan 2 PD', 14, 2026)['bintang']);
        $this->assertEquals(2, $this->service->deteksi('Melibatkan 4 PD', 14, 2026)['bintang']);
        $this->assertEquals(3, $this->service->deteksi('Melibatkan 5 PD', 14, 2026)['bintang']);
        $this->assertEquals(3, $this->service->deteksi('Melibatkan 6 PD', 14, 2026)['bintang']);
    }

    public function test_kemanfaatan_batas_angka()
    {
        $this->assertEquals(1, $this->service->deteksi('100 orang', 8, 2026)['bintang']);
        $this->assertEquals(2, $this->service->deteksi('200 orang', 8, 2026)['bintang']);
        $this->assertEquals(3, $this->service->deteksi('201 orang', 8, 2026)['bintang']);
        $this->assertEquals(3, $this->service->deteksi('202 orang', 8, 2026)['bintang']);
    }

    public function test_pengaduan_batas_angka()
    {
        $this->assertEquals(1, $this->service->deteksi('50%', 17, 2026)['bintang']);
        $this->assertEquals(2, $this->service->deteksi('85%', 17, 2026)['bintang']);
        $this->assertEquals(3, $this->service->deteksi('86%', 17, 2026)['bintang']);
        $this->assertEquals(3, $this->service->deteksi('87%', 17, 2026)['bintang']);
    }

    public function test_bimtek_batas_angka()
    {
        $this->assertEquals(1, $this->service->deteksi('Pernah 1 kali bimtek', 5, 2026)['bintang']);
        $this->assertEquals(2, $this->service->deteksi('Pernah 2 kali bimtek', 5, 2026)['bintang']);
        $this->assertEquals(3, $this->service->deteksi('Pernah 3 kali bimtek', 5, 2026)['bintang']);
        $this->assertEquals(3, $this->service->deteksi('Pernah 4 kali bimtek', 5, 2026)['bintang']);
    }

    public function test_kemudahan_proses_waktu()
    {
        $this->assertEquals(3, $this->service->deteksi('Hasil inovasi diperoleh dalam waktu 1 hari', 20, 2026)['bintang']);
    }

    public function test_kecepatan_waktu()
    {
        $this->assertEquals(3, $this->service->deteksi('Inovasi dapat diciptakan dalam waktu 4 bulan', 7, 2026)['bintang']);
    }

    public function test_kemanfaatan_501_orang_terdeteksi_bintang_3()
    {
        $res = $this->service->deteksi('Cakupan penerima manfaat 501 orang atau lebih', 16, 2026);
        $this->assertEquals(3, $res['bintang']);
        $this->assertEquals('otomatis', $res['status']);
    }

    public function test_video_5_unsur_terdeteksi_bintang_3()
    {
        $res = $this->service->deteksi('Memenuhi 5 unsur substansi', 20, 2026);
        $this->assertEquals(3, $res['bintang']);
        $this->assertEquals('otomatis', $res['status']);
    }

    public function test_monev_eksternal_terdeteksi_bintang_3()
    {
        $res = $this->service->deteksi('Hasil laporan monev eksternal berdasarkan kajian', 19, 2026);
        $this->assertEquals(3, $res['bintang']);
        $this->assertEquals('otomatis', $res['status']);
    }

    public function test_regulasi_perda_terdeteksi_bintang_3()
    {
        $res = $this->service->deteksi('Peraturan Daerah Kota Makassar tentang Inovasi', 1, 2026);
        $this->assertEquals(3, $res['bintang']);
        $this->assertEquals('otomatis', $res['status']);
    }

    public function test_sosialisasi_media_berita_terdeteksi_bintang_3()
    {
        $res = $this->service->deteksi('Media Berita (Bukan milik pemerintah daerah)', 9, 2026);
        $this->assertEquals(3, $res['bintang']);
        $this->assertEquals('otomatis', $res['status']);
    }

    public function test_layanan_terintegrasi_teks_singkat_ragu_kosongkan_bintang()
    {
        // Kasus baris 15: "1" pada layanan terintegrasi -> harus perlu_konfirmasi, bintang null
        $res = $this->service->deteksi('1', 13, 2026);
        $this->assertNull($res['bintang']);
        $this->assertEquals('perlu_konfirmasi', $res['status']);
    }

    public function test_kosong_atau_strip_tidak_memilih_bintang()
    {
        $res1 = $this->service->deteksi('-', 16, 2026);
        $this->assertNull($res1['bintang']);
        $this->assertEquals('perlu_konfirmasi', $res1['status']);

        $res2 = $this->service->deteksi('Tidak Tersedia', 16, 2026);
        $this->assertNull($res2['bintang']);
        $this->assertEquals('perlu_konfirmasi', $res2['status']);
    }

    public function test_tidak_pernah_memilih_skor_1_diam_diam_bila_tidak_cocok()
    {
        $res = $this->service->deteksi('Teks acak yang sama sekali tidak berhubungan dengan kriteria apapun', 1, 2026);
        $this->assertNull($res['bintang']);
        $this->assertEquals('perlu_konfirmasi', $res['status']);
    }

    public function test_bimtek_rumusan_tiga_tahun_bskdn_2026()
    {
        // BSKDN 2026 (Lampiran II hal. 40): "Dalam 3 tahun (T-2,T-1,T-0) terakhir pernah 3 kali atau lebih bimtek".
        $this->assertEquals(3, $this->service->deteksi('Dalam 3 tahun (T 2,T-1,T-0) terakhir pernah 3 kali bimtek', 4, 2026)['bintang']);
        $this->assertEquals(2, $this->service->deteksi('Dalam 3 tahun (T-2,T-1,T-0) terakhir pernah 2 kali bimtek', 4, 2026)['bintang']);
        $this->assertEquals(1, $this->service->deteksi('Dalam 3 tahun (T-2,T-1,T-0) terakhir pernah 1 kali bimtek', 4, 2026)['bintang']);
    }

    public function test_aktor_lima_atau_lebih_bintang_3()
    {
        // BSKDN 2026 (hal. 41): bintang 3 = 5 aktor atau lebih.
        $this->assertEquals(3, $this->service->deteksi('Inovasi melibatkan 5 Aktor atau lebih', 6, 2026)['bintang']);
        $this->assertEquals(2, $this->service->deteksi('Inovasi melibatkan 4 Aktor', 6, 2026)['bintang']);
    }

    public function test_pelaksana_rumusan_bintang_3_bskdn_2026()
    {
        // BSKDN 2026 (Lampiran II hal. 42): parameter 3 = SK/Surat Penugasan/Surat Perintah Kepala Daerah
        // dan/atau SK Kepala Perangkat Daerah atas nama Kepala Daerah. Kalimat ini bintang 3, bukan 2.
        $res = $this->service->deteksi('Ada pelaksana dan ditetapkan dengan SK/Surat Penugasan/Surat Perintah Kepala Daerah dan/atau SK Kepala Perangkat Daerah atas nama Kepala Daerah', 7, 2026);
        $this->assertEquals(3, $res['bintang']);
        $this->assertEquals('otomatis', $res['status']);

        $this->assertEquals(2, $this->service->deteksi('Ada pelaksana dan ditetapkan dengan SK Kepala Perangkat Daerah', 7, 2026)['bintang']);
    }

    public function test_teks_dengan_tanda_kriteria_laporan_berbeda_jangan_pilih_otomatis()
    {
        $res = $this->service->deteksi('[kriteria laporan berbeda dari 2026] Lebih dari 30', 2, 2026);
        $this->assertNull($res['bintang']);
        $this->assertEquals('perlu_konfirmasi', $res['status']);
    }
}
