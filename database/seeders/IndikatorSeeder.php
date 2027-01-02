<?php

namespace Database\Seeders;

use App\Models\Indikator;
use App\Models\Parameter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class IndikatorSeeder extends Seeder
{
    public const TAHUN = 2026;

    public function run(): void
    {
        $tahun = self::TAHUN;
        $data = self::data();
        foreach ($data as $ind) {
            // updateOrCreate: menjalankan ulang seeder menyamakan master dengan pedoman BSKDN 2026.
            // Untuk DB yang sudah dipakai, gunakan `php artisan master:sinkron-aturan-2026` (melewati ubahan admin).
            $indikator = Indikator::updateOrCreate([
                'nomor_urut' => $ind['nomor_urut'],
                'tahun_berlaku' => $tahun
            ], [
                'nama' => $ind['nama'],
                'kode_indikator' => 'ind_' . $ind['nomor_urut'],
                'definisi_operasional' => $ind['definisi_operasional'],
                'bobot' => $ind['bobot'],
                'wajib' => $ind['wajib'],
                'arketipe_verifikasi' => $ind['arketipe'],
            ]);

            foreach ([1, 2, 3] as $bintang) {
                $kriteriaTeks = $ind['kriteria'][$bintang] ?? 'Kriteria belum ditentukan';
                $slots = $ind['slots'][$bintang] ?? [];
                $aturanKeras = [
                    'format_diizinkan' => ['pdf', 'jpg', 'jpeg', 'png', 'mp4', 'mov'],
                    'ukuran_maks_mb' => ($ind['arketipe'] === 'video') ? 200 : 25,
                    'terima_tautan' => ($ind['arketipe'] === 'video')
                ];
                $varian = isset($ind['varians']) ? json_encode($ind['varians']) : null;
                $slotEviden = json_encode($slots);
                $minEviden = $ind['min_eviden'][$bintang] ?? 1;
                Parameter::updateOrCreate([
                    'id_indikator' => $indikator->id,
                    'level_bintang' => $bintang,
                    'tahun_berlaku' => $tahun
                ], [
                    'kriteria_teks' => $kriteriaTeks,
                    'jenis_eviden' => '-',
                    'jumlah_eviden_minimum' => $minEviden,
                    'aturan_keras' => $aturanKeras,
                    'slot_eviden' => $slotEviden,
                    'varian' => $varian
                ]);
            }
        }
    }

    /**
     * Master 20 indikator IID 2026 menurut Lampiran II Surat Kemendagri
     * 400.10.11/1887/BSKDN (29 April 2026). Dipakai juga oleh master:sinkron-aturan-2026.
     */
    public static function data(): array
    {
        return array (
  0 => 
  array (
    'nomor_urut' => 1,
    'nama' => 'Regulasi Inovasi Daerah',
    'definisi_operasional' => 'Regulasi yang menetapkan nama-nama inovasi daerah yang menjadi landasan operasional penerapan inovasi daerah.',
    'bobot' => 3,
    'wajib' => true,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => 'SK Kepala Daerah atau Keputusan yang ditandatangani oleh Kepala Perangkat Daerah atas nama Kepala Daerah',
      2 => 'Peraturan Kepala Daerah',
      3 => 'Peraturan Daerah',
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'regulasi',
          'label' => 'Perda/Perkada/SK + halaman memuat nama inovasi',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => true,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'regulasi',
          'label' => 'Perda/Perkada/SK + halaman memuat nama inovasi',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => true,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'regulasi',
          'label' => 'Perda/Perkada/SK + halaman memuat nama inovasi',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => true,
        ),
      ),
    ),
  ),
  1 => 
  array (
    'nomor_urut' => 2,
    'nama' => 'Ketersediaan dan Peran SDM terhadap Inovasi Daerah',
    'definisi_operasional' => 'Jumlah SDM yang mengelola suatu inovasi daerah (dalam dua tahun terakhir) dan peran masing-masing dalam inovasi.',
    'bobot' => 2,
    'wajib' => true,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => '1-10 SDM',
      2 => '11-30 SDM',
      3 => 'Lebih dari 30 SDM',
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'sk_sdm',
          'label' => 'SK/ST Pengelola (memuat peran masing-masing SDM)',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => true,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'sk_sdm',
          'label' => 'SK/ST Pengelola (memuat peran masing-masing SDM)',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => true,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'sk_sdm',
          'label' => 'SK/ST Pengelola (memuat peran masing-masing SDM)',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => true,
        ),
      ),
    ),
  ),
  2 => 
  array (
    'nomor_urut' => 3,
    'nama' => 'Dukungan Anggaran',
    'definisi_operasional' => 'Anggaran inovasi daerah dalam APBD dengan tahapan penerapan.',
    'bobot' => 2,
    'wajib' => false,
    'arketipe' => 'tabel',
    'kriteria' => 
    array (
      1 => 'Anggaran dialokasikan pada inovasi pada salah satu tahun anggaran (T-2/T-1/T-0)',
      2 => 'Anggaran dialokasikan pada inovasi pada dua tahun berturut-turut (T-1 dan T-0 atau T-1 dan T-2)',
      3 => 'Anggaran dialokasikan pada inovasi di T-0, T-1 dan T-2',
    ),
    'min_eviden' => 
    array (
      1 => 1,
      2 => 1,
      3 => 3,
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'anggaran_t0',
          'label' => 'Dokumen Anggaran',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => true,
          'tahun_syarat' => 'T-0',
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'anggaran_t1_t2',
          'label' => 'Dokumen Anggaran',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => true,
          'tahun_syarat' => 'T-1/T-2',
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'anggaran_t0_t1_t2',
          'label' => 'Dokumen Anggaran',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 3,
          'per_tahun' => true,
          'tahun_syarat' => 'T-0,T-1,T-2',
        ),
      ),
    ),
  ),
  3 => 
  array (
    'nomor_urut' => 4,
    'nama' => 'Bimtek Inovasi',
    'definisi_operasional' => 'Peningkatan kapasitas dan kompetensi pelaksana inovasi daerah.',
    'bobot' => 1,
    'wajib' => false,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => 'Dalam 3 tahun (T-2, T-1, T-0) terakhir pernah 1 kali bimtek (bimtek/training/TOT)',
      2 => 'Dalam 3 tahun (T-2, T-1, T-0) terakhir pernah 2 kali bimtek (bimtek/training/TOT)',
      3 => 'Dalam 3 tahun (T-2, T-1, T-0) terakhir pernah 3 kali atau lebih bimtek (bimtek/training/TOT)',
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'bimtek_1_sk',
          'label' => 'SK Kegiatan/Surat Tugas Kegiatan 1',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        1 => 
        array (
          'kode' => 'bimtek_1_hadir',
          'label' => 'Daftar Hadir Kegiatan 1',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        2 => 
        array (
          'kode' => 'bimtek_1_undang',
          'label' => 'Undangan Kegiatan 1',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        3 => 
        array (
          'kode' => 'bimtek_sertifikat',
          'label' => 'Sertifikat bimtek (minimal satu untuk seluruh kegiatan)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'bimtek_1_sk',
          'label' => 'SK Kegiatan/Surat Tugas Kegiatan 1',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        1 => 
        array (
          'kode' => 'bimtek_1_hadir',
          'label' => 'Daftar Hadir Kegiatan 1',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        2 => 
        array (
          'kode' => 'bimtek_1_undang',
          'label' => 'Undangan Kegiatan 1',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        3 => 
        array (
          'kode' => 'bimtek_2_sk',
          'label' => 'SK Kegiatan/Surat Tugas Kegiatan 2',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        4 => 
        array (
          'kode' => 'bimtek_2_hadir',
          'label' => 'Daftar Hadir Kegiatan 2',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        5 => 
        array (
          'kode' => 'bimtek_2_undang',
          'label' => 'Undangan Kegiatan 2',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        6 => 
        array (
          'kode' => 'bimtek_sertifikat',
          'label' => 'Sertifikat bimtek (minimal satu untuk seluruh kegiatan)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'bimtek_1_sk',
          'label' => 'SK Kegiatan/Surat Tugas Kegiatan 1',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        1 => 
        array (
          'kode' => 'bimtek_1_hadir',
          'label' => 'Daftar Hadir Kegiatan 1',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        2 => 
        array (
          'kode' => 'bimtek_1_undang',
          'label' => 'Undangan Kegiatan 1',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        3 => 
        array (
          'kode' => 'bimtek_2_sk',
          'label' => 'SK Kegiatan/Surat Tugas Kegiatan 2',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        4 => 
        array (
          'kode' => 'bimtek_2_hadir',
          'label' => 'Daftar Hadir Kegiatan 2',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        5 => 
        array (
          'kode' => 'bimtek_2_undang',
          'label' => 'Undangan Kegiatan 2',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        6 => 
        array (
          'kode' => 'bimtek_3_sk',
          'label' => 'SK Kegiatan/Surat Tugas Kegiatan 3',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        7 => 
        array (
          'kode' => 'bimtek_3_hadir',
          'label' => 'Daftar Hadir Kegiatan 3',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        8 => 
        array (
          'kode' => 'bimtek_3_undang',
          'label' => 'Undangan Kegiatan 3',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        9 => 
        array (
          'kode' => 'bimtek_sertifikat',
          'label' => 'Sertifikat bimtek (minimal satu untuk seluruh kegiatan)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  4 => 
  array (
    'nomor_urut' => 5,
    'nama' => 'Integrasi Program Dan Kegiatan Inovasi Dalam RKPD',
    'definisi_operasional' => 'Inovasi perangkat daerah telah dituangkan dalam program pembangunan daerah.',
    'bobot' => 2,
    'wajib' => false,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => 'Pemerintah daerah sudah menuangkan program inovasi daerah dalam RKPD T-1 atau T-2',
      2 => 'Pemerintah daerah sudah menuangkan program inovasi daerah dalam RKPD T-1 dan T-2',
      3 => 'Pemerintah daerah sudah menuangkan program inovasi daerah dalam RKPD T-1, T-2 dan T-0',
    ),
    'min_eviden' => 
    array (
      1 => 1,
      2 => 2,
      3 => 3,
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'rkpd_t1_t2',
          'label' => 'Dokumen RKPD',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => true,
          'tahun_syarat' => 'T-1/T-2',
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'rkpd_t1_t2_both',
          'label' => 'Dokumen RKPD',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 2,
          'per_tahun' => true,
          'tahun_syarat' => 'T-1,T-2',
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'rkpd_t0_t1_t2',
          'label' => 'Dokumen RKPD',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 3,
          'per_tahun' => true,
          'tahun_syarat' => 'T-0,T-1,T-2',
        ),
      ),
    ),
  ),
  5 => 
  array (
    'nomor_urut' => 6,
    'nama' => 'Keterlibatan Aktor Inovasi',
    'definisi_operasional' => 'Keikutsertaan unsur stakeholder dalam pelaksanaan inovasi daerah.',
    'bobot' => 1,
    'wajib' => false,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => 'Inovasi melibatkan 3 Aktor (termasuk pelaksana)',
      2 => 'Inovasi melibatkan 4 Aktor',
      3 => 'Inovasi melibatkan 5 Aktor atau lebih',
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'aktor',
          'label' => 'SK Perangkat Daerah / Undangan Rapat (2 Tahun Terakhir)',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'aktor',
          'label' => 'SK Perangkat Daerah / Undangan Rapat (2 Tahun Terakhir)',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'aktor',
          'label' => 'SK Perangkat Daerah / Undangan Rapat (2 Tahun Terakhir)',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  6 => 
  array (
    'nomor_urut' => 7,
    'nama' => 'Pelaksana Inovasi Daerah',
    'definisi_operasional' => 'Penetapan tim pelaksana inovasi daerah.',
    'bobot' => 1,
    'wajib' => false,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => 'Ada pelaksana namun tidak ditetapkan dengan Surat Penugasan Kepala Perangkat Daerah atau SK Kepala Daerah',
      2 => 'Ada pelaksana dan ditetapkan dengan Surat Penugasan atau Surat Perintah Kepala Perangkat Daerah atau yang setara',
      3 => 'Ada pelaksana dan ditetapkan dengan SK/Surat Penugasan/Surat Perintah Kepala Daerah dan/atau SK Kepala Perangkat Daerah atas nama Kepala Daerah',
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'sk_pelaksana',
          'label' => 'SK Penetapan Kepala Daerah/OPD',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'sk_pelaksana',
          'label' => 'SK Penetapan Kepala Daerah/OPD',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'sk_pelaksana',
          'label' => 'SK Penetapan Kepala Daerah/OPD',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  7 => 
  array (
    'nomor_urut' => 8,
    'nama' => 'Jejaring Inovasi Daerah',
    'definisi_operasional' => 'Jumlah Perangkat Daerah yang terlibat dalam penerapan inovasi (dalam 2 tahun terakhir).',
    'bobot' => 1,
    'wajib' => false,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => 'Inovasi melibatkan 2 Perangkat Daerah',
      2 => 'Inovasi melibatkan 3-4 Perangkat Daerah',
      3 => 'Inovasi melibatkan 5 Perangkat Daerah atau lebih',
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'sk_jejaring',
          'label' => 'SK/ST Tim Pengelola (2 Tahun Terakhir)',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'sk_jejaring',
          'label' => 'SK/ST Tim Pengelola (2 Tahun Terakhir)',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'sk_jejaring',
          'label' => 'SK/ST Tim Pengelola (2 Tahun Terakhir)',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  8 => 
  array (
    'nomor_urut' => 9,
    'nama' => 'Sosialisasi Inovasi Daerah',
    'definisi_operasional' => 'Penyebarluasan informasi kebijakan inovasi daerah.',
    'bobot' => 1,
    'wajib' => false,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => 'Foto kegiatan yang berlatar belakang spanduk kegiatan inovasi',
      2 => 'Konten melalui Media Sosial atau pemberitaan yang dikeluarkan oleh pemda',
      3 => 'Media Berita (Bukan milik pemerintah daerah)',
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'sos_spanduk',
          'label' => 'Foto Kegiatan (Berlatar Spanduk)',
          'format' => 
          array (
            0 => 'jpg',
            1 => 'jpeg',
            2 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'sos_medsos',
          'label' => 'Screenshot Konten Medsos',
          'format' => 
          array (
            0 => 'jpg',
            1 => 'jpeg',
            2 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'sos_berita',
          'label' => 'Screenshot Media Berita',
          'format' => 
          array (
            0 => 'jpg',
            1 => 'jpeg',
            2 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  9 => 
  array (
    'nomor_urut' => 10,
    'nama' => 'Pedoman Teknis',
    'definisi_operasional' => 'Ketentuan dasar penggunaan inovasi daerah berupa buku petunjuk / manual book.',
    'bobot' => 1,
    'wajib' => false,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => 'Telah terdapat pedoman teknis berupa buku manual / cetak',
      2 => 'Telah terdapat pedoman teknis berupa buku dalam bentuk elektronik',
      3 => 'Telah terdapat pedoman teknis berupa buku yang dapat diakses secara online',
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'pedoman',
          'label' => 'Manual Book / Screenshot Penggunaan',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'pedoman',
          'label' => 'Manual Book / Screenshot Penggunaan',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'pedoman',
          'label' => 'Manual Book / Screenshot Penggunaan',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  10 => 
  array (
    'nomor_urut' => 11,
    'nama' => 'Kemudahan Informasi Layanan',
    'definisi_operasional' => 'Jumlah media yang digunakan dalam penerapan inovasi.',
    'bobot' => 1,
    'wajib' => false,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => 'Layanan melalui 1 dari 4 media (1/4)',
      2 => 'Layanan melalui 2 dari 4 media (2/4)',
      3 => 'Layanan melalui 3 media atau lebih (3/4 atau 4/4)',
    ),
    'min_eviden' => 
    array (
      1 => 1,
      2 => 2,
      3 => 3,
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'media_tatapmuka',
          'label' => 'Tatap Muka (Buku Tamu + Foto)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
        1 => 
        array (
          'kode' => 'media_hotline',
          'label' => 'Hotline (Screenshot Email/No)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
        2 => 
        array (
          'kode' => 'media_medsos',
          'label' => 'Media Sosial (Screenshot)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
        3 => 
        array (
          'kode' => 'media_daring',
          'label' => 'Layanan Daring (Screenshot Web/App)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'media_tatapmuka',
          'label' => 'Tatap Muka (Buku Tamu + Foto)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
        1 => 
        array (
          'kode' => 'media_hotline',
          'label' => 'Hotline (Screenshot Email/No)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
        2 => 
        array (
          'kode' => 'media_medsos',
          'label' => 'Media Sosial (Screenshot)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
        3 => 
        array (
          'kode' => 'media_daring',
          'label' => 'Layanan Daring (Screenshot Web/App)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'media_tatapmuka',
          'label' => 'Tatap Muka (Buku Tamu + Foto)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
        1 => 
        array (
          'kode' => 'media_hotline',
          'label' => 'Hotline (Screenshot Email/No)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
        2 => 
        array (
          'kode' => 'media_medsos',
          'label' => 'Media Sosial (Screenshot)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
        3 => 
        array (
          'kode' => 'media_daring',
          'label' => 'Layanan Daring (Screenshot Web/App)',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  11 => 
  array (
    'nomor_urut' => 12,
    'nama' => 'Kemudahan Proses Inovasi Yang Dihasilkan',
    'definisi_operasional' => 'Indikator ini ditujukan untuk mengukur kecepatan layanan yang diperoleh oleh pengguna.',
    'bobot' => 2,
    'wajib' => false,
    'arketipe' => 'tabel',
    'kriteria' => 
    array (
      1 => 'Hasil inovasi diperoleh dalam waktu 6 hari atau lebih',
      2 => 'Hasil inovasi diperoleh dalam waktu 2-5 hari',
      3 => 'Hasil inovasi diperoleh dalam waktu 1 hari',
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'kemudahan_sop',
          'label' => 'SOP Memuat Durasi Layanan',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'kemudahan_sop',
          'label' => 'SOP Memuat Durasi Layanan',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'kemudahan_sop',
          'label' => 'SOP Memuat Durasi Layanan',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  12 => 
  array (
    'nomor_urut' => 13,
    'nama' => 'Layanan Terintegrasi',
    'definisi_operasional' => 'Inovasi dibangun secara terpadu, mengedepankan prinsip integrasi.',
    'bobot' => 2,
    'wajib' => false,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => 'Layanan inovasi berjalan secara tersendiri (mandiri/independen) atau informasi berjalan terpisah',
      2 => 'Layanan terintegrasi dalam satu unit organisasi',
      3 => 'Layanan terintegrasi dengan unit organisasi lain',
    ),
    'varians' => 
    array (
      'Daring' => 
      array (
        'kriteria' => 
        array (
          1 => 'Layanan berjalan sendiri',
          2 => 'Terintegrasi satu unit',
          3 => 'Terintegrasi antar unit',
        ),
        'slots' => 
        array (
          0 => 
          array (
            'kode' => 'integrasi_daring',
            'label' => 'Screenshot Dukungan Aplikasi/Medsos Terintegrasi',
            'format' => 
            array (
              0 => 'pdf',
              1 => 'jpg',
              2 => 'jpeg',
              3 => 'png',
            ),
            'min' => 1,
            'per_tahun' => false,
          ),
        ),
      ),
      'Luring' => 
      array (
        'kriteria' => 
        array (
          1 => 'Program berjalan sendiri',
          2 => 'Program terintegrasi satu unit',
          3 => 'Program terintegrasi antar unit',
        ),
        'slots' => 
        array (
          0 => 
          array (
            'kode' => 'integrasi_luring',
            'label' => 'Dokumen Program/Data Terintegrasi',
            'format' => 
            array (
              0 => 'pdf',
              1 => 'jpg',
              2 => 'jpeg',
              3 => 'png',
            ),
            'min' => 1,
            'per_tahun' => false,
          ),
        ),
      ),
    ),
    'min_eviden' => 
    array (
      1 => 1,
      2 => 1,
      3 => 1,
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'integrasi_daring',
          'label' => 'Picscreen dukungan aplikasi/medsos terintegrasi',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
        1 => 
        array (
          'kode' => 'integrasi_luring',
          'label' => 'Dokumen program/data terintegrasi',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'integrasi_daring',
          'label' => 'Picscreen dukungan aplikasi/medsos terintegrasi',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
        1 => 
        array (
          'kode' => 'integrasi_luring',
          'label' => 'Dokumen program/data terintegrasi',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'integrasi_daring',
          'label' => 'Picscreen dukungan aplikasi/medsos terintegrasi',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
        1 => 
        array (
          'kode' => 'integrasi_luring',
          'label' => 'Dokumen program/data terintegrasi',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 0,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  13 => 
  array (
    'nomor_urut' => 14,
    'nama' => 'Replikasi',
    'definisi_operasional' => 'Inovasi daerah telah direplikasi oleh pemerintah daerah lain.',
    'bobot' => 3,
    'wajib' => false,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => 'Pernah 1 kali direplikasi di daerah lain',
      2 => 'Pernah 2 kali direplikasi di daerah lain yang berbeda',
      3 => 'Pernah 3 kali direplikasi di daerah lain yang berbeda',
    ),
    'min_eviden' => 
    array (
      1 => 1,
      2 => 2,
      3 => 3,
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'replikasi_1',
          'label' => 'PKS/MoU Daerah 1',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'replikasi_1',
          'label' => 'PKS/MoU Daerah 1',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        1 => 
        array (
          'kode' => 'replikasi_2',
          'label' => 'PKS/MoU Daerah 2',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'replikasi_1',
          'label' => 'PKS/MoU Daerah 1',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        1 => 
        array (
          'kode' => 'replikasi_2',
          'label' => 'PKS/MoU Daerah 2',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        2 => 
        array (
          'kode' => 'replikasi_3',
          'label' => 'PKS/MoU Daerah 3',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  14 => 
  array (
    'nomor_urut' => 15,
    'nama' => 'Alat Kerja',
    'definisi_operasional' => 'Pengunaan IT dalam inovasi yang diterapkan.',
    'bobot' => 2,
    'wajib' => false,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => 'Pelaksanaan kerja secara manual/non elektronik. (Contoh: tatap muka/jemput bola/noken)',
      2 => 'Pelaksanaan kerja didukung dengan perangkat elektronik (Contoh: mesin edc, telp.)',
      3 => 'Pelaksanaan kerja sudah didukung sistem informasi online/ daring',
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'alat_manual',
          'label' => 'Foto Tatap Muka/Layanan Manual',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'alat_elektronik',
          'label' => 'Foto/Screenshot Perangkat Elektronik/No Telp',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'alat_daring',
          'label' => 'Screenshot Platform Daring',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  15 => 
  array (
    'nomor_urut' => 16,
    'nama' => 'Kemanfaatan Inovasi Daerah',
    'definisi_operasional' => 'Jumlah pengguna atau penerima manfaat inovasi daerah. Wajib pilih satu.',
    'bobot' => 3,
    'wajib' => true,
    'arketipe' => 'tabel',
    'kriteria' => 
    array (
      1 => '1-200 Orang / 5,00-20,00% Unit / 0,01-10,00% Efisiensi / 0,01-9,99% Pendapatan / 1-100 Produk / Tren positif 1 periode',
      2 => '201-500 Orang / 20,01-50,00% Unit / 10,01-20,00% Efisiensi / 10,00-19,99% Pendapatan / 101-200 Produk / Tren positif 2 periode',
      3 => '501 Orang atau lebih / >50,00% Unit / 20,01-30% Efisiensi / >=20% Pendapatan / >200 Produk / Tren positif 3 periode',
    ),
    'varians' => 
    array (
      'Jumlah Penerima Manfaat' => 
      array (
        'slots' => 
        array (
          0 => 
          array (
            'kode' => 'kemanfaatan_penerima',
            'label' => 'Daftar Penerima (PDF) / Screenshot Pengguna',
            'format' => 
            array (
              0 => 'pdf',
              1 => 'jpg',
              2 => 'jpeg',
              3 => 'png',
            ),
            'min' => 1,
            'per_tahun' => false,
          ),
        ),
      ),
      '% Peningkatan Jumlah Unit' => 
      array (
        'slots' => 
        array (
          0 => 
          array (
            'kode' => 'kemanfaatan_unit',
            'label' => 'Rekapitulasi Unit Sebelum-Sesudah',
            'format' => 
            array (
              0 => 'pdf',
              1 => 'jpg',
              2 => 'jpeg',
              3 => 'png',
            ),
            'min' => 1,
            'per_tahun' => false,
          ),
        ),
      ),
      'Efisiensi Belanja' => 
      array (
        'slots' => 
        array (
          0 => 
          array (
            'kode' => 'kemanfaatan_belanja',
            'label' => 'Laporan Belanja Sebelum-Sesudah',
            'format' => 
            array (
              0 => 'pdf',
              1 => 'jpg',
              2 => 'jpeg',
              3 => 'png',
            ),
            'min' => 1,
            'per_tahun' => false,
          ),
        ),
      ),
      'Peningkatan Pendapatan' => 
      array (
        'slots' => 
        array (
          0 => 
          array (
            'kode' => 'kemanfaatan_pendapatan',
            'label' => 'Laporan Keuangan Sebelum-Sesudah',
            'format' => 
            array (
              0 => 'pdf',
              1 => 'jpg',
              2 => 'jpeg',
              3 => 'png',
            ),
            'min' => 1,
            'per_tahun' => false,
          ),
        ),
      ),
      'Jumlah Produk' => 
      array (
        'slots' => 
        array (
          0 => 
          array (
            'kode' => 'kemanfaatan_produk',
            'label' => 'Rekapitulasi Jumlah Produk',
            'format' => 
            array (
              0 => 'pdf',
              1 => 'jpg',
              2 => 'jpeg',
              3 => 'png',
            ),
            'min' => 1,
            'per_tahun' => false,
          ),
        ),
      ),
      'Dampak' => 
      array (
        'slots' => 
        array (
          0 => 
          array (
            'kode' => 'kemanfaatan_dampak',
            'label' => 'Hasil Analisis/Kajian/Laporan tren capaian unit penerima manfaat',
            'format' => 
            array (
              0 => 'pdf',
            ),
            'min' => 1,
            'per_tahun' => false,
          ),
        ),
      ),
    ),
    'min_eviden' => 
    array (
      1 => 1,
      2 => 1,
      3 => 1,
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'kemanfaatan_bukti',
          'label' => 'Daftar penerima manfaat / laporan belanja / rekapitulasi / laporan keuangan / kajian dampak',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'kemanfaatan_bukti',
          'label' => 'Daftar penerima manfaat / laporan belanja / rekapitulasi / laporan keuangan / kajian dampak',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'kemanfaatan_bukti',
          'label' => 'Daftar penerima manfaat / laporan belanja / rekapitulasi / laporan keuangan / kajian dampak',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  16 => 
  array (
    'nomor_urut' => 17,
    'nama' => 'Kecepatan Penciptaan Inovasi Daerah',
    'definisi_operasional' => 'Rentang waktu yang digunakan untuk menciptakan inovasi daerah.',
    'bobot' => 2,
    'wajib' => true,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => 'Inovasi dapat diciptakan dalam waktu 9 bulan keatas',
      2 => 'Inovasi dapat diciptakan dalam waktu 5-8 bulan',
      3 => 'Inovasi dapat diciptakan dalam waktu 1-4 bulan',
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'kecepatan_dok',
          'label' => 'Dokumen/laporan/proposal inovasi (tahapan dan durasi penciptaan)',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'kecepatan_dok',
          'label' => 'Dokumen/laporan/proposal inovasi (tahapan dan durasi penciptaan)',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'kecepatan_dok',
          'label' => 'Dokumen/laporan/proposal inovasi (tahapan dan durasi penciptaan)',
          'format' => 
          array (
            0 => 'pdf',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  17 => 
  array (
    'nomor_urut' => 18,
    'nama' => 'Penyelesaian Layanan Pengaduan',
    'definisi_operasional' => 'Rasio pengaduan yang tertangani.',
    'bobot' => 1,
    'wajib' => false,
    'arketipe' => 'tabel',
    'kriteria' => 
    array (
      1 => '<= 50% atau tidak ada pengaduan',
      2 => '51% s.d. 90%',
      3 => '≥ 91%',
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'pengaduan_foto',
          'label' => 'Foto/Screenshot Penyelesaian Pengaduan',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        1 => 
        array (
          'kode' => 'pengaduan_rekap',
          'label' => 'Rekapitulasi & Rasio',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'pengaduan_foto',
          'label' => 'Foto/Screenshot Penyelesaian Pengaduan',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        1 => 
        array (
          'kode' => 'pengaduan_rekap',
          'label' => 'Rekapitulasi & Rasio',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'pengaduan_foto',
          'label' => 'Foto/Screenshot Penyelesaian Pengaduan',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
        1 => 
        array (
          'kode' => 'pengaduan_rekap',
          'label' => 'Rekapitulasi & Rasio',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  18 => 
  array (
    'nomor_urut' => 19,
    'nama' => 'Monitoring dan Evaluasi Inovasi Daerah',
    'definisi_operasional' => 'Kepuasan pelaksanaan penggunaan inovasi daerah.',
    'bobot' => 2,
    'wajib' => false,
    'arketipe' => 'teks',
    'kriteria' => 
    array (
      1 => 'Hasil laporan monev internal Perangkat Daerah',
      2 => 'Hasil pengukuran kepuasan pengguna dari evaluasi Survei Kepuasan Masyarakat',
      3 => 'Hasil laporan monev eksternal berdasarkan hasil penelitian/kajian/analisis',
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'monev_bukti',
          'label' => 'Screenshot Testimoni / Laporan SKM / Penelitian',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'monev_bukti',
          'label' => 'Screenshot Testimoni / Laporan SKM / Penelitian',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'monev_bukti',
          'label' => 'Screenshot Testimoni / Laporan SKM / Penelitian',
          'format' => 
          array (
            0 => 'pdf',
            1 => 'jpg',
            2 => 'jpeg',
            3 => 'png',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
  19 => 
  array (
    'nomor_urut' => 20,
    'nama' => 'Video Inovasi Daerah',
    'definisi_operasional' => 'Video inovasi daerah dapat dibuktikan dengan video penerapan inovasi daerah.',
    'bobot' => 4,
    'wajib' => true,
    'arketipe' => 'video',
    'kriteria' => 
    array (
      1 => 'Memenuhi 1 atau 2 unsur substansi (Latar Belakang, Ide, Pemilihan, Manfaat, Dampak)',
      2 => 'Memenuhi 3 atau 4 unsur substansi',
      3 => 'Memenuhi 5 unsur substansi',
    ),
    'slots' => 
    array (
      1 => 
      array (
        0 => 
        array (
          'kode' => 'video_penerapan',
          'label' => 'Video Penerapan / Tautan YouTube',
          'format' => 
          array (
            0 => 'mp4',
            1 => 'mov',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      2 => 
      array (
        0 => 
        array (
          'kode' => 'video_penerapan',
          'label' => 'Video Penerapan / Tautan YouTube',
          'format' => 
          array (
            0 => 'mp4',
            1 => 'mov',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
      3 => 
      array (
        0 => 
        array (
          'kode' => 'video_penerapan',
          'label' => 'Video Penerapan / Tautan YouTube',
          'format' => 
          array (
            0 => 'mp4',
            1 => 'mov',
          ),
          'min' => 1,
          'per_tahun' => false,
        ),
      ),
    ),
  ),
);
    }
}
