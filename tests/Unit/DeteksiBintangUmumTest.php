<?php

namespace Tests\Unit;

use App\Services\DeteksiBintangService;
use Tests\TestCase;

/**
 * Rumusan kolom "Informasi" dari laporan BSKDN beberapa daerah (Prov. Riau, Kab. Magelang,
 * Kab. Banggai Kepulauan), supaya deteksi bintang klaim tidak hanya cocok untuk satu inovasi.
 */
class DeteksiBintangUmumTest extends TestCase
{
    private function bintang(string $informasi, int $nomor): ?int
    {
        return (new DeteksiBintangService)->deteksi($informasi, $nomor, 2026)['bintang'];
    }

    public function test_layanan_terintegrasi_rumusan_daring_dan_luring(): void
    {
        $this->assertSame(3, $this->bintang('Ada dukungan melalui web aplikasi atau aplikasi mobile (android atau ios) yang layanan sudah terintegrasi dengan unit organisasi lain', 13));
        $this->assertSame(3, $this->bintang('Layanan telah terintegrasi dengan layanan lain pada program atau kegiatan pada unit organisasi lain atau dalam lebih dari satu urusan pemerintahan.', 13));
        $this->assertSame(2, $this->bintang('Ada dukungan melalui informasi website, sosial media, web aplikasi/mobile yang telah terintegrasi dalam satu portal pada unit organisasi bersangkutan', 13));
        $this->assertSame(2, $this->bintang('Layanan telah terintegrasi dengan layanan lain pada program atau kegiatan lain pada satu unit organisasi atau dalam satu urusan pemerintahan', 13));
        $this->assertSame(1, $this->bintang('Layanan inovasi berjalan secara tersendiri (mandiri/independen)', 13));
        $this->assertNull($this->bintang('0', 13), 'angka saja tidak bisa diartikan');
    }

    public function test_kemanfaatan_varian_persentase(): void
    {
        $this->assertSame(3, $this->bintang('Persentase peningkatan Jumlah Unit > 50%', 16));
        $this->assertSame(2, $this->bintang('Persentase peningkatan jumlah unit 35%', 16));
        $this->assertSame(1, $this->bintang('Persentase peningkatan jumlah unit 10%', 16));
        $this->assertSame(3, $this->bintang('Efisiensi belanja sebesar 25%', 16));
        $this->assertSame(2, $this->bintang('Efisiensi belanja sebesar 15%', 16));
        $this->assertSame(2, $this->bintang('Peningkatan pendapatan sebesar 60%', 16));
        $this->assertSame(3, $this->bintang('Cakupan penerima manfaat 501 orang atau lebih', 16), 'varian orang tetap jalan');
    }

    public function test_rumusan_umum_daerah_lain_tetap_terdeteksi(): void
    {
        $this->assertSame(2, $this->bintang('SK Kepala Daerah atau Keputusan yang ditandatangani oleh Kepala Perangkat Daerah atas nama Kepala Daerah', 1));
        $this->assertSame(3, $this->bintang('Dalam 2 tahun terakhir pernah lebih dari 2 kali bimtek (bimtek,training dan TOT)', 4));
        $this->assertSame(1, $this->bintang('Pernah 1 Kali direplikasi di daerah lain', 14));
        $this->assertSame(2, $this->bintang('Inovasi dapat diciptakan dalam waktu 5-8 bulan', 17));
        $this->assertSame(3, $this->bintang('Media Berita (Bukan milik pemerintah daerah)', 9));
    }

    public function test_rumusan_di_luar_tingkat_iid_tetap_dipilih_inovator(): void
    {
        // "5 aktor" tidak punya tingkat di IID 2026 (3 = lebih dari 5, 2 = 4 aktor).
        $this->assertNull($this->bintang('Inovasi melibatkan 5 Aktor atau lebih', 6));
        // Rumusan lama 3 tahun: IID 2026 menghitung 2 tahun terakhir.
        $this->assertNull($this->bintang('Dalam 3 tahun (T 2,T-1,T-0) terakhir pernah 1 kali bimtek (bimtek/training/TOT)', 4));
    }
}
