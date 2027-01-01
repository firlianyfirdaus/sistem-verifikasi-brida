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
        // BSKDN 2026: pendapatan >=20% bintang 3, 10-19,99% bintang 2, 0,01-9,99% bintang 1.
        $this->assertSame(3, $this->bintang('Peningkatan pendapatan sebesar 60%', 16));
        $this->assertSame(2, $this->bintang('Peningkatan pendapatan sebesar 10,00% - 19,99%', 16));
        $this->assertSame(1, $this->bintang('Peningkatan pendapatan sebesar 5%', 16));
        $this->assertSame(3, $this->bintang('Cakupan penerima manfaat 501 orang atau lebih', 16), 'varian orang tetap jalan');
        $this->assertSame(2, $this->bintang('Cakupan penerima manfaat 201-500 orang', 16));
        $this->assertSame(1, $this->bintang('Cakupan penerima manfaat 1-200 orang', 16));
    }

    public function test_rumusan_umum_daerah_lain_tetap_terdeteksi(): void
    {
        // BSKDN 2026: SK Kepala Daerah / Keputusan Kepala PD a.n. Kepala Daerah = bintang 1; Perkada 2; Perda 3.
        $this->assertSame(1, $this->bintang('SK Kepala Daerah atau Keputusan yang ditandatangani oleh Kepala Perangkat Daerah atas nama Kepala Daerah', 1));
        $this->assertSame(2, $this->bintang('Peraturan Kepala Daerah', 1));
        $this->assertSame(3, $this->bintang('Peraturan Daerah', 1));
        $this->assertSame(3, $this->bintang('Pengaduan diselesaikan 91%', 18));
        $this->assertSame(2, $this->bintang('Pengaduan diselesaikan 90%', 18));
        $this->assertSame(1, $this->bintang('Melibatkan 2 Perangkat Daerah', 8));
        $this->assertSame(2, $this->bintang('Dialokasikan dalam dua tahun anggaran berturut-turut (T-1 dan T-0)', 3));
        $this->assertSame(3, $this->bintang('Dalam 2 tahun terakhir pernah lebih dari 2 kali bimtek (bimtek,training dan TOT)', 4));
        $this->assertSame(1, $this->bintang('Pernah 1 Kali direplikasi di daerah lain', 14));
        $this->assertSame(2, $this->bintang('Inovasi dapat diciptakan dalam waktu 5-8 bulan', 17));
        $this->assertSame(3, $this->bintang('Media Berita (Bukan milik pemerintah daerah)', 9));
    }

    public function test_rumusan_bskdn_2026_aktor_dan_bimtek_terdeteksi(): void
    {
        // Pelaksana (laporan Genting 2026): rumusan bintang 3 menyebut juga "SK Kepala Perangkat Daerah atas nama".
        $this->assertSame(3, $this->bintang('Ada pelaksana dan ditetapkan dengan SK/Surat Penugasan/Surat Perintah Kepala Daerah dan/atau SK Kepala Perangkat Daerah atas nama Kepala Daerah', 7));
        $this->assertSame(2, $this->bintang('Ada pelaksana dan ditetapkan dengan Surat Penugasan atau Surat Perintah Kepala Perangkat Daerah atau yang setara', 7));
        $this->assertSame(1, $this->bintang('Ada pelaksana namun tidak ditetapkan dengan Surat Penugasan Kepala Perangkat Daerah atau SK Kepala Daerah', 7));
        $this->assertSame(1, $this->bintang('Dampak Inovasi telah menunjukkan tren kinerja positif dalam 1 (satu) periode waktu pengukuran', 16));
        $this->assertSame(3, $this->bintang('Dampak Inovasi telah menunjukkan tren kinerja positif dalam 3 (tiga) periode waktu pengukuran', 16));
        $this->assertSame(3, $this->bintang('Inovasi melibatkan 5 Aktor atau lebih', 6));
        $this->assertSame(1, $this->bintang('Dalam 3 tahun (T 2,T-1,T-0) terakhir pernah 1 kali bimtek (bimtek/training/TOT)', 4));
    }
}
