<?php

namespace Database\Seeders;

use App\Models\Indikator;
use App\Models\Parameter;
use Illuminate\Database\Seeder;

/**
 * IndikatorSeeder
 *
 * Menyemai 20 Indikator IID tahun 2026 beserta 3 level bintang (Parameter) masing-masing.
 * Data berdasarkan SRS "Sistem Verifikasi Dokumen BRIDA Kota Makassar" (Kelompok 3).
 *
 * 5 INDIKATOR WAJIB:
 *   No.  1 - Regulasi           (bobot 3)
 *   No.  3 - Dukungan Anggaran  (bobot 2)
 *   No.  8 - Jejaring           (bobot 1)
 *   No. 16 - Kemanfaatan        (bobot 3)
 *   No. 20 - Kualitas/Video     (bobot 4)
 *
 * TODO: Perbarui kriteria_teks dan jenis_eviden setiap level bintang
 *       dengan teks verbatim dari buku Panduan IID 2026.
 */
class IndikatorSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = 2026;

        $indikators = $this->dataMasterIndikator();

        foreach ($indikators as $data) {
            $indikator = Indikator::firstOrCreate(
                ['nomor_urut' => $data['nomor_urut'], 'tahun_berlaku' => $tahun],
                [
                    'nama'                 => $data['nama'],
                    'definisi_operasional' => $data['definisi_operasional'],
                    'bobot'                => $data['bobot'],
                    'wajib'                => $data['wajib'],
                    'arketipe_verifikasi'  => $data['arketipe_verifikasi'],
                ]
            );

            foreach ([1, 2, 3] as $bintang) {
                $this->buatParameter($indikator->id, $bintang, $data['nomor_urut'], $tahun, $data['arketipe_verifikasi']);
            }
        }
    }

    private function buatParameter(int $idIndikator, int $bintang, int $nomorUrut, int $tahun, string $arketipe): void
    {
        $aturanDefault   = $this->getAturanDefault($arketipe);
        $jenisEviden     = $this->jenisEvidenDefault($nomorUrut, $bintang);
        $kriteria        = $this->kriteriaDefault($nomorUrut, $bintang);
        $minEviden       = $this->minEvidenDefault($nomorUrut, $bintang);

        Parameter::firstOrCreate(
            ['id_indikator' => $idIndikator, 'level_bintang' => $bintang, 'tahun_berlaku' => $tahun],
            [
                'kriteria_teks'         => $kriteria,
                'jenis_eviden'          => $jenisEviden,
                'jumlah_eviden_minimum' => $minEviden,
                'aturan_keras'          => $aturanDefault,
            ]
        );
    }

    private function getAturanDefault(string $arketipe): array
    {
        if ($arketipe === 'video') {
            return [
                'format_diizinkan' => ['mp4', 'mov'],
                'ukuran_maks_mb'   => 200,
                'terima_tautan'    => true,
            ];
        }

        return [
            'format_diizinkan' => ['pdf', 'jpg', 'jpeg', 'png'],
            'ukuran_maks_mb'   => 25,
        ];
    }

    private function kriteriaDefault(int $nomor, int $bintang): string
    {
        $kriteria = [
            1 => [
                1 => 'SK KEPALA PERANGKAT DAERAH',
                2 => 'SK KEPALA DAERAH',
                3 => 'PERATURAN KEPALA DAERAH / PERATURAN DAERAH'
            ],
            2 => [
                1 => '1 - 10',
                2 => '11 - 30',
                3 => 'LEBIH DARI 30'
            ],
            3 => [
                1 => 'ANGGARAN DIALOKASIKAN PADA KEGIATAN PENERAPAN INOVASI DI T-0 (TAHUN BERJALAN)',
                2 => 'ANGGARAN DIALOKASIKAN PADA KEGIATAN PENERAPAN INOVASI DI T-1 ATAU T-2',
                3 => 'ANGGARAN DIALOKASIKAN PADA KEGIATAN PENERAPAN INOVASI DI T-0, T-1 DAN T-2'
            ],
            4 => [
                1 => 'DALAM 2 TAHUN TERAKHIR PERNAH 1 KALI KEGIATAN TRANSFER PENGETAHUAN (BIMTEK, SHARING, FGD, ATAU KEGIATAN TRANSFER PENGETAHUAN YANG LAIN)',
                2 => 'DALAM 2 TAHUN TERAKHIR PERNAH 2 KALI BIMTEK (BIMTEK, TRAINING DAN TOT)',
                3 => 'DALAM 2 TAHUN TERAKHIR PERNAH LEBIH DARI 2 KALI BIMTEK (BIMTEK,TRAINING DAN TOT)'
            ],
            5 => [
                1 => 'PEMERINTAH DAERAH SUDAH MENUANGKAN PROGRAM INOVASI DAERAH DALAM RKPD T-1 ATAU T-2',
                2 => 'PEMERINTAH DAERAH SUDAH MENUANGKAN PROGRAM INOVASI DAERAH DALAM RKPD T-1 DAN T-2',
                3 => 'PEMERINTAH DAERAH SUDAH MENUANGKAN PROGRAM INOVASI DAERAH DALAM RKPD T-1, T-2 DAN T0'
            ],
            6 => [
                1 => 'INOVASI MELIBATKAN 3 AKTOR',
                2 => 'INOVASI MELIBATKAN 4 AKTOR',
                3 => 'INOVASI MELIBATKAN LEBIH DARI 5 AKTOR'
            ],
            7 => [
                1 => 'ADA PELAKSANA NAMUN TIDAK DITETAPKAN DENGAN SK KEPALA PERANGKAT DAERAH',
                2 => 'ADA PELAKSANA DAN DITETAPKAN DENGAN SK KEPALA PERANGKAT DAERAH',
                3 => 'ADA PELAKSANA DAN DITETAPKAN DENGAN SK KEPALA DAERAH'
            ],
            8 => [
                1 => 'INOVASI MELIBATKAN 1-2 PERANGKAT DAERAH ATAU LEBIH',
                2 => 'INOVASI MELIBATKAN 3-4 PERANGKAT DAERAH',
                3 => 'INOVASI MELIBATKAN 5 ATAU LEBIH PERANGKAT DAERAH'
            ],
            9 => [
                1 => 'FOTO KEGIATAN YANG BERLATAR BELAKANG SPANDUK KEGIATAN INOVASI YANG DITERAPKAN',
                2 => 'KONTEN MELALUI MEDIA SOSIAL',
                3 => 'MEDIA BERITA'
            ],
            10 => [
                1 => 'TELAH TERDAPAT PEDOMAN TEKNIS BERUPA BUKU MANUAL / CETAK',
                2 => 'TELAH TERDAPAT PEDOMAN TEKNIS BERUPA BUKU DALAM BENTUK ELEKTRONIK',
                3 => 'TELAH TERDAPAT PEDOMAN TEKNIS BERUPA BUKU YANG DAPAT DIAKSES SECARA ONLINE'
            ],
            11 => [
                1 => 'LAYANAN MELALUI 1 DARI 4 MEDIA (1/4)',
                2 => 'LAYANAN MELALUI 2 DARI 4 MEDIA (2/4)',
                3 => 'LAYANAN MELALUI 3 MEDIA ATAU LEBIH (3/4 ATAU 4/4)'
            ],
            12 => [
                1 => 'HASIL INOVASI DIPEROLEH DALAM WAKTU 6 HARI ATAU LEBIH',
                2 => 'HASIL INOVASI DIPEROLEH DALAM WAKTU 2-5 HARI',
                3 => 'HASIL INOVASI DIPEROLEH DALAM WAKTU 1 HARI'
            ],
            13 => [
                1 => 'LAYANAN INOVASI BERJALAN SECARA TERSENDIRI (MANDIRI/INDEPENDEN) ATAU INFORMASI BERJALAN TERPISAH',
                2 => 'LAYANAN TERINTEGRASI DALAM SATU UNIT ORGANISASI',
                3 => 'LAYANAN TERINTEGRASI DENGAN UNIT ORGANISASI LAIN'
            ],
            14 => [
                1 => 'PERNAH 1 KALI DIREPLIKASI DI DAERAH LAIN',
                2 => 'PERNAH 2 KALI DIREPLIKASI DI DAERAH LAIN YANG BERBEDA',
                3 => 'PERNAH 3 KALI DIREPLIKASI DI DAERAH LAIN YANG BERBEDA'
            ],
            15 => [
                1 => 'PELAKSANAAN KERJA SECARA MANUAL/NON ELEKTRONIK. (Contoh: tatap muka/jemput bola/noken)',
                2 => 'PELAKSANAAN KERJA DIDUKUNG DENGAN PERANGKAT ELEKTRONIK (Contoh: mesin edc, telp.)',
                3 => 'PELAKSANAAN KERJA SUDAH DIDUKUNG SISTEM INFORMASI ONLINE/ DARING'
            ],
            16 => [
                1 => '1-100 ORANG / 5-20% UNIT / 0,1-10% EFISIENSI / 0,1-49,99% PENDAPATAN / 1-100 PRODUK',
                2 => '101-200 ORANG / 20,1-50% UNIT / 10,1-20% EFISIENSI / 50-99,99% PENDAPATAN / 101-200 PRODUK',
                3 => '201 ORANG KEATAS / >50% UNIT / >20,1% EFISIENSI / >100% PENDAPATAN / >201 PRODUK'
            ],
            17 => [
                1 => 'INOVASI DAPAT DICIPTAKAN DALAM WAKTU 9 BULAN KEATAS',
                2 => 'INOVASI DAPAT DICIPTAKAN DALAM WAKTU 5-8 BULAN',
                3 => 'INOVASI DAPAT DICIPTAKAN DALAM WAKTU 1-4 BULAN'
            ],
            18 => [
                1 => '≤ 50% TIDAK ADA PENGADUAN',
                2 => '51% S.D. 85%',
                3 => '≥ 86%'
            ],
            19 => [
                1 => 'Hasil laporan monev internal Perangkat Daerah',
                2 => 'Hasil pengukuran kepuasan pengguna dari evaluasi Survei Kepuasan Masyarakat',
                3 => 'Hasil laporan monev eksternal berdasarkan hasil penelitian/kajian/analisis'
            ],
            20 => [
                1 => 'Memenuhi 1 atau 2 unsur substansi (Latar Belakang, Ide, Pemilihan, Manfaat, Dampak)',
                2 => 'Memenuhi 3 atau 4 unsur substansi',
                3 => 'Memenuhi 5 unsur substansi'
            ],
        ];

        return $kriteria[$nomor][$bintang] ?? "Kriteria belum ditentukan.";
    }

    private function jenisEvidenDefault(int $nomor, int $bintang): string
    {
        $jenis = [
            1 => 'PERDA ATAU PERKADA ATAU SK KEPALA DAERAH ATAU SK KEPALA PERANGKAT DAERAH (PDF)',
            2 => 'SK ATAU ST YANG DITETAPKAN OLEH KEPALA DAERAH/KEPALA PERANGKAT DAERAH (PDF)',
            3 => 'DOKUMEN ANGGARAN (PDF)',
            4 => 'SK KEGIATAN/SURAT TUGAS, DAFTAR HADIR, UNDANGAN (PDF)',
            5 => 'DOKUMEN RKPD (PDF)',
            6 => 'SURAT KEPUTUSAN/UNDANGAN RAPAT (PDF)',
            7 => 'SK PENETAPAN OLEH KEPALA DAERAH/KEPALA OPD (PDF)',
            8 => 'SK/ST TIM PENGELOLA PENERAPAN INOVASI (PDF)',
            9 => 'DOKUMENTASI FOTO/SCREENSHOT (JPG/PNG)',
            10 => 'DOKUMEN MANUAL BOOK (PDF) / SCREENSHOT (JPG/PNG)',
            11 => 'BUKU TAMU/FOTO/SCREENSHOT (JPG/PNG)',
            12 => 'SOP PELAKSANAAN (PDF)',
            13 => 'PICSCREEN APLIKASI / DOKUMEN PROGRAM TERINTEGRASI (PDF/JPG/PNG)',
            14 => 'DOKUMEN PKS/MOU/SURAT PERNYATAAN REPLIKASI (PDF)',
            15 => 'PICSCREEN/FOTO PERANGKAT ELEKTRONIK (JPG/PNG)',
            16 => 'DAFTAR PENERIMA MANFAAT / LAPORAN KEUANGAN (PDF)',
            17 => 'DOKUMEN/PROPOSAL TAHAPAN INOVASI (PDF)',
            18 => 'FOTO KEGIATAN / SCREENSHOT REKAP PENGADUAN (JPG/PNG)',
            19 => 'SCREENSHOT TESTIMONI / LAPORAN SURVEI KEPUASAN (PDF/JPG/PNG)',
            20 => 'VIDEO PENERAPAN INOVASI (MP4/MOV) / LINK GOOGLE DRIVE/YOUTUBE',
        ];

        return $jenis[$nomor] ?? 'Dokumen Pendukung (PDF/Foto)';
    }

    private function minEvidenDefault(int $nomor, int $bintang): int
    {
        return 1;
    }

    private function dataMasterIndikator(): array
    {
        return [
            [ 'nomor_urut' => 1, 'nama' => 'REGULASI INOVASI DAERAH', 'bobot' => 3, 'wajib' => true, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'REGULASI YANG MENETAPKAN NAMA-NAMA INOVASI DAERAH YANG MENJADI LANDASAN OPERASIONAL PENERAPAN INOVASI DAERAH' ],
            [ 'nomor_urut' => 2, 'nama' => 'KETERSEDIAAN SDM TERHADAP INOVASI DAERAH', 'bobot' => 2, 'wajib' => false, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'JUMLAH SDM YANG MENGELOLA INOVASI (TAHUN TERAKHIR)' ],
            [ 'nomor_urut' => 3, 'nama' => 'DUKUNGAN ANGGARAN', 'bobot' => 2, 'wajib' => true, 'arketipe_verifikasi' => 'tabel', 'definisi_operasional' => 'ANGGARAN INOVASI DAERAH DALAM APBD DENGAN TAHAPAN PENERAPAN' ],
            [ 'nomor_urut' => 4, 'nama' => 'BIMTEK INOVASI', 'bobot' => 1, 'wajib' => false, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'PENINGKATAN KAPASITAS DAN KOMPETENSI PELAKSANA INOVASI DAERAH' ],
            [ 'nomor_urut' => 5, 'nama' => 'INTEGRASI PROGRAM DAN KEGIATAN INOVASI DALAM RKPD', 'bobot' => 2, 'wajib' => false, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'INOVASI PERANGKAT DAERAH TELAH DITUANGKAN DALAM PROGRAM PEMBANGUNAN DAERAH' ],
            [ 'nomor_urut' => 6, 'nama' => 'KETERLIBATAN AKTOR INOVASI', 'bobot' => 1, 'wajib' => false, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'KEIKUTSERTAAN UNSUR STAKEHOLDER DALAM PELAKSANAAN INOVASI DAERAH' ],
            [ 'nomor_urut' => 7, 'nama' => 'PELAKSANA INOVASI DAERAH', 'bobot' => 1, 'wajib' => false, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'PENETAPAN TIM PELAKSANA INOVASI DAERAH' ],
            [ 'nomor_urut' => 8, 'nama' => 'JEJARING INOVASI DAERAH', 'bobot' => 1, 'wajib' => true, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'JUMLAH PERANGKAT DAERAH YANG TERLIBAT DALAM PENERAPAN INOVASI' ],
            [ 'nomor_urut' => 9, 'nama' => 'SOSIALISASI INOVASI DAERAH', 'bobot' => 1, 'wajib' => false, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'PENYEBARLUASAN INFORMASI KEBIJAKAN INOVASI DAERAH' ],
            [ 'nomor_urut' => 10, 'nama' => 'PEDOMAN TEKNIS', 'bobot' => 1, 'wajib' => false, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'KETENTUAN DASAR PENGGUNAAN INOVASI DAERAH BERUPA BUKU PETUNJUK / MANUAL BOOK' ],
            [ 'nomor_urut' => 11, 'nama' => 'KUANTITAS / JUMLAH MEDIA INFORMASI LAYANAN', 'bobot' => 1, 'wajib' => false, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'JUMLAH MEDIA YANG DIGUNAKAN DALAM PENERAPAN INOVASI' ],
            [ 'nomor_urut' => 12, 'nama' => 'KEMUDAHAN PROSES INOVASI YANG DIHASILKAN', 'bobot' => 2, 'wajib' => false, 'arketipe_verifikasi' => 'tabel', 'definisi_operasional' => 'INDIKATOR INI DITUJUKAN UNTUK MENGUKUR KECEPATAN LAYANAN YANG DIPEROLEH OLEH PENGGUNA' ],
            [ 'nomor_urut' => 13, 'nama' => 'INTEGRASI LAYANAN', 'bobot' => 2, 'wajib' => false, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'INOVASI DIBANGUN SECARA TERPADU, MENGEDEPANKAN PRINSIP INTEGRASI' ],
            [ 'nomor_urut' => 14, 'nama' => 'REPLIKASI', 'bobot' => 3, 'wajib' => false, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'INOVASI DAERAH TELAH DIREPLIKASI OLEH PEMERINTAH DAERAH LAIN' ],
            [ 'nomor_urut' => 15, 'nama' => 'ALAT KERJA', 'bobot' => 2, 'wajib' => false, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'PENGUNAAN IT DALAM INOVASI YANG DITERAPKAN' ],
            [ 'nomor_urut' => 16, 'nama' => 'KEMANFAATAN INOVASI DAERAH', 'bobot' => 3, 'wajib' => true, 'arketipe_verifikasi' => 'tabel', 'definisi_operasional' => 'JUMLAH PENGGUNA ATAU PENERIMA MANFAAT INOVASI DAERAH. WAJIB PILIH SATU.' ],
            [ 'nomor_urut' => 17, 'nama' => 'KECEPATAN PENCIPTAAN INOVASI DAERAH', 'bobot' => 2, 'wajib' => false, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'RENTANG WAKTU YANG DIGUNAKAN UNTUK MENCIPTAKAN INOVASI DAERAH' ],
            [ 'nomor_urut' => 18, 'nama' => 'PENYELESAIAN LAYANAN PENGADUAN', 'bobot' => 1, 'wajib' => false, 'arketipe_verifikasi' => 'tabel', 'definisi_operasional' => 'RASIO PENGADUAN YANG TERTANGANI' ],
            [ 'nomor_urut' => 19, 'nama' => 'MONITORING & EVALUASI INOVASI DAERAH', 'bobot' => 2, 'wajib' => false, 'arketipe_verifikasi' => 'teks', 'definisi_operasional' => 'KEPUASAN PELAKSANAAN PENGGUNAAN INOVASI DAERAH' ],
            [ 'nomor_urut' => 20, 'nama' => 'KUALITAS INOVASI DAERAH', 'bobot' => 4, 'wajib' => true, 'arketipe_verifikasi' => 'video', 'definisi_operasional' => 'KUALITAS INOVASI DAERAH DAPAT DIBUKTIKAN DENGAN VIDEO PENERAPAN' ],
        ];
    }
}
