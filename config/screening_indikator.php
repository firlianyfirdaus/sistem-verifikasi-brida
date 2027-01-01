<?php

/*
|--------------------------------------------------------------------------
| Fakta yang diminta dari Gemini, per nomor_urut indikator (IID 2026)
|--------------------------------------------------------------------------
| 'kata_kunci' : membantu memilih halaman relevan pada dokumen panjang.
| 'fakta'      : kunci => penjelasan untuk model. Model HANYA mengekstrak fakta;
|                bintang dihitung oleh aturan sistem (Tahap 4).
| Nilai daftar ditulis dipisah titik koma, contoh "pemerintah; akademisi".
| 'versi_fakta': naikkan bila daftar fakta indikator ini berubah. Hanya dokumen indikator
|                itu yang diekstrak ulang (versi_prompt tersimpan "v3+f2"); indikator lain tetap "v3".
*/

return [
    1 => [
        'kata_kunci' => ['peraturan daerah', 'peraturan wali kota', 'peraturan bupati', 'keputusan', 'inovasi daerah'],
        'fakta' => [
            'jenis_regulasi' => 'perda | perkada | sk_kepala_daerah | sk_kepala_perangkat_daerah | lainnya',
            'nama_inovasi_disebut_dalam_regulasi' => 'ya | tidak (apakah nama inovasi ini tertulis di regulasi)',
            'perda_tentang_inovasi_daerah' => 'ya | tidak (untuk perda: apakah perda ini mengatur inovasi daerah secara umum)',
        ],
        'versi_fakta' => 'f2',
    ],
    2 => [
        'kata_kunci' => ['keputusan', 'surat tugas', 'tim', 'lampiran'],
        'fakta' => [
            'jenis_penetapan' => 'sk | surat_tugas | lainnya',
            'jumlah_orang_tertulis' => 'angka jumlah SDM yang ditulis di dokumen (bukan hasil hitung baris), atau kosong',
        ],
    ],
    3 => [
        'kata_kunci' => ['anggaran', 'dpa', 'apbd', 'kegiatan', 'pagu', 'rka'],
        'fakta' => [
            'tahun_anggaran' => 'tahun anggaran dokumen ini, contoh 2025',
            'kegiatan_inovasi_tercantum' => 'ya | tidak (apakah kegiatan/inovasi ini tercantum)',
            'nilai_anggaran' => 'nilai rupiah untuk kegiatan inovasi bila tertulis, angka saja',
        ],
    ],
    4 => [
        'kata_kunci' => ['bimbingan teknis', 'bimtek', 'pelatihan', 'training', 'sosialisasi', 'daftar hadir', 'undangan'],
        'fakta' => [
            'jenis_kegiatan' => 'bimtek | training | tot | sharing | fgd | lainnya',
            'tanggal_kegiatan' => 'YYYY-MM-DD bila ada',
            'jenis_bukti' => 'sk_atau_st | daftar_hadir | undangan | sertifikat (sertifikat/piagam peserta atau narasumber bimtek) | laporan | foto | lainnya',
        ],
        'versi_fakta' => 'f2',
    ],
    5 => [
        'kata_kunci' => ['rencana kerja pemerintah daerah', 'rkpd', 'program', 'kegiatan'],
        'fakta' => [
            'tahun_rkpd' => 'tahun RKPD dokumen ini',
            'inovasi_tercantum_di_rkpd' => 'ya | tidak',
        ],
    ],
    6 => [
        'kata_kunci' => ['akademisi', 'universitas', 'swasta', 'komunitas', 'media', 'kerja sama'],
        'fakta' => [
            'unsur_aktor' => 'daftar unsur yang terlibat: pemerintah; bisnis; komunitas; akademisi; media',
            'jumlah_unsur_aktor' => 'angka',
        ],
    ],
    7 => [
        'kata_kunci' => ['pelaksana', 'tim', 'keputusan'],
        'fakta' => [
            'ada_pelaksana' => 'ya | tidak',
            'jenis_penetapan_pelaksana' => 'kepala_daerah (SK/Surat Penugasan/Surat Perintah ditandatangani Kepala Daerah) | kepala_pd_atas_nama_kepala_daerah (SK Kepala Perangkat Daerah atas nama Kepala Daerah) | kepala_perangkat_daerah (Surat Penugasan/Surat Perintah/SK Kepala Perangkat Daerah, tidak atas nama Kepala Daerah) | pimpinan_unit (Surat Penugasan/Surat Perintah pimpinan unit setara, mis. Kepala Puskesmas, Kepala Sekolah) | tanpa_penetapan (ada pelaksana tetapi tanpa surat penetapan)',
        ],
        'versi_fakta' => 'f2',
    ],
    8 => [
        'kata_kunci' => ['dinas', 'badan', 'perangkat daerah', 'kerja sama', 'jejaring'],
        'fakta' => [
            'perangkat_daerah_terlibat' => 'daftar nama perangkat daerah yang terlibat (unik), dipisah titik koma',
            'jumlah_perangkat_daerah' => 'angka',
        ],
    ],
    9 => [
        'kata_kunci' => ['sosialisasi', 'berita', 'media'],
        'fakta' => [
            'jenis_media_sosialisasi' => 'media_berita_non_pemda (portal berita/media massa yang bukan milik pemerintah daerah) | pemberitaan_pemda (berita di situs/kanal milik pemerintah daerah) | media_sosial (konten akun media sosial) | foto_spanduk (foto kegiatan berlatar spanduk inovasi) | lainnya',
            'nama_media' => 'nama media atau alamat situs/akun tempat konten terbit, bila terlihat',
            'nama_inovasi_terlihat' => 'ya | tidak (nama inovasi terbaca di berita/konten/spanduk)',
        ],
        'versi_fakta' => 'f2',
    ],
    10 => [
        'kata_kunci' => ['pedoman', 'panduan', 'manual', 'petunjuk teknis', 'juknis'],
        'fakta' => [
            'bentuk_pedoman' => 'daring (buku pedoman yang dapat diakses secara online, mis. di situs web) | elektronik (buku pedoman berbentuk berkas elektronik/PDF tanpa keterangan akses online) | cetak (buku manual/cetak)',
            'tautan_akses' => 'alamat web (URL) tempat pedoman dapat diakses, bila tertulis di dokumen',
        ],
    ],
    11 => [
        'kata_kunci' => ['layanan', 'hotline', 'aplikasi', 'website', 'media sosial'],
        'fakta' => [
            'media_informasi' => 'daftar media layanan yang terbukti di dokumen, dipisah titik koma: manual (layanan tatap muka: buku tamu atau foto pertemuan pelayanan); hotline (email layanan atau nomor telepon/WhatsApp layanan); media_sosial (akun media sosial layanan); aplikasi_web (situs web atau aplikasi Android/iOS)',
        ],
    ],
    12 => [
        'kata_kunci' => ['standar operasional', 'sop', 'waktu penyelesaian', 'hari kerja'],
        'fakta' => [
            'durasi_layanan_hari' => 'lama proses layanan dalam hari (angka); 1 bila selesai di hari yang sama',
        ],
    ],
    13 => [
        'kata_kunci' => ['integrasi', 'terintegrasi', 'layanan', 'unit'],
        'fakta' => [
            'mode_layanan' => 'daring | luring | keduanya',
            'cakupan_integrasi' => 'antar_unit | satu_unit | mandiri',
        ],
    ],
    14 => [
        'kata_kunci' => ['replikasi', 'mereplikasi', 'surat pernyataan', 'kerja sama'],
        'fakta' => [
            'pemda_replikasi' => 'nama pemerintah daerah yang mereplikasi (bukan pemda asal inovasi)',
            'jenis_dokumen_replikasi' => 'surat_pernyataan | mou_pks | laporan | lainnya',
        ],
    ],
    15 => [
        'kata_kunci' => ['aplikasi', 'sistem informasi', 'perangkat', 'alat'],
        'fakta' => [
            'jenis_alat_kerja' => 'daring (didukung sistem informasi online: platform media sosial, aplikasi web, AI, IoT, super-app) | elektronik (perangkat elektronik tanpa sistem online, mis. mesin EDC, telepon) | manual (tatap muka/jemput bola, non elektronik)',
        ],
    ],
    16 => [
        'kata_kunci' => ['penerima manfaat', 'peserta', 'jumlah', 'efisiensi', 'pendapatan', 'tren', 'capaian', 'periode'],
        'fakta' => [
            'definisi_operasional' => 'orang | unit | efisiensi | pendapatan | produk | dampak (tren capaian kinerja per periode)',
            'jumlah_orang_tertulis' => 'angka penerima manfaat yang ditulis di dokumen, bila ada',
            'persen_tertulis' => 'angka persen bila definisi unit/efisiensi/pendapatan',
            'jumlah_produk' => 'angka bila definisi produk',
            'jumlah_periode_tren_positif' => 'untuk dampak: berapa periode pengukuran (bulan/triwulan/semester/tahun) yang capaiannya naik dibanding periode sebelumnya, angka',
            'cakupan_data_dampak' => 'untuk dampak: unit_penerima (data unit/kelompok penerima manfaat inovasi) | makro_daerah (statistik seluruh daerah, bukan khusus penerima manfaat)',
        ],
        'versi_fakta' => 'f2',
    ],
    17 => [
        'kata_kunci' => ['tahapan', 'inisiatif', 'uji coba', 'penerapan', 'jadwal'],
        'fakta' => [
            'tanggal_mulai_inisiatif' => 'YYYY-MM-DD bila ada',
            'tanggal_penerapan' => 'YYYY-MM-DD bila ada',
            'durasi_penciptaan_bulan' => 'angka bulan dari inisiatif sampai penerapan, bila tertulis',
        ],
    ],
    18 => [
        'kata_kunci' => ['pengaduan', 'keluhan', 'selesai', 'tindak lanjut'],
        'fakta' => [
            'jumlah_pengaduan' => 'angka',
            'jumlah_selesai' => 'angka',
            'persen_selesai' => 'angka persen bila tertulis',
        ],
    ],
    19 => [
        'kata_kunci' => ['monitoring', 'evaluasi', 'survei kepuasan', 'kajian', 'penelitian'],
        'fakta' => [
            'jenis_monev' => 'eksternal (laporan monev berdasarkan hasil penelitian/kajian/analisis) | skm (hasil Survei Kepuasan Masyarakat/pengguna) | internal (laporan monev internal perangkat daerah)',
            'berbasis_penelitian' => 'ya | tidak (dokumen adalah laporan hasil penelitian, kajian, atau analisis tentang inovasi)',
            'survei_kepuasan' => 'ya | tidak (dokumen memuat hasil survei kepuasan masyarakat/pengguna)',
            'pelaksana_monev' => 'nama lembaga pelaksana bila tertulis',
        ],
    ],
    20 => [
        'kata_kunci' => [],
        'fakta' => [], // video: dinilai manual oleh verifikator
    ],
];
