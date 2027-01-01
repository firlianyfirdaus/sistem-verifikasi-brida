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
            'ditandatangani_atas_nama_kepala_daerah' => 'ya (di atas jabatan penanda tangan tertulis "a.n." atau "atas nama" Wali Kota/Bupati/Gubernur) | tidak (penanda tangan menandatangani atas jabatannya sendiri)',
            'tanggal_penetapan' => 'YYYY-MM-DD, tanggal "ditetapkan di" pada regulasi, bila ada',
            'merujuk_perda' => 'nomor dan tahun Peraturan Daerah tentang inovasi daerah yang disebut di bagian "Mengingat" atau diktum, contoh "9/2023"; kosong bila tidak ada',
            'menetapkan_banyak_inovasi' => 'ya (regulasi menetapkan daftar beberapa inovasi sekaligus, mis. SK atau Perkada payung berisi tabel inovasi) | tidak (regulasi hanya tentang inovasi ini)',
        ],
        'versi_fakta' => 'f4',
    ],
    2 => [
        'kata_kunci' => ['keputusan', 'surat tugas', 'tim', 'lampiran'],
        'fakta' => [
            'jenis_penetapan' => 'sk (Surat Keputusan) | surat_tugas (Surat Tugas, Surat Penugasan, atau Surat Perintah) | lainnya (selain pilihan di atas)',
            'jumlah_orang_tertulis' => 'angka jumlah SDM yang ditulis di dokumen (bukan hasil hitung baris), atau kosong',
            'peran_tertulis' => 'ya (dokumen menuliskan peran atau tugas tiap orang atau tiap kelompok, mis. ketua, sekretaris, anggota beserta uraian tugas) | tidak (hanya daftar nama tanpa peran atau tugas)',
            'ditandatangani_atas_nama_kepala_daerah' => 'ya (di atas jabatan penanda tangan tertulis "a.n." atau "atas nama" Wali Kota/Bupati/Gubernur, atau ditandatangani Kepala Daerah sendiri) | tidak (penanda tangan menandatangani atas jabatannya sendiri)',
        ],
        'versi_fakta' => 'f2',
    ],
    3 => [
        'kata_kunci' => ['anggaran', 'dpa', 'apbd', 'kegiatan', 'pagu', 'rka', 'rkas', 'arkas', 'bos', 'bosp', 'kertas kerja', 'rba', 'bok', 'jkn'],
        'fakta' => [
            'tahun_anggaran' => 'tahun anggaran dokumen ini, contoh 2025',
            'kegiatan_inovasi_tercantum' => 'ya (nama atau kegiatan inovasi tertulis di baris item belanja/kegiatan dokumen anggaran itu sendiri) | tidak (tidak tertulis, atau hanya ada di judul tambahan penyusun berkas)',
            'nilai_anggaran' => 'nilai rupiah untuk kegiatan inovasi bila tertulis, angka saja',
            'uraian_item' => 'uraian item belanja yang memuat nama atau kegiatan inovasi, paling banyak 3, dipisah titik koma',
            'item_inovasi_distabilo' => 'ya (item belanja inovasi diberi stabilo/warna/tanda) | tidak (item terlihat tanpa tanda) | tidak_terlihat (warna tidak dapat dilihat dari dokumen yang diterima)',
        ],
        'versi_fakta' => 'f2',
    ],
    4 => [
        'kata_kunci' => ['bimbingan teknis', 'bimtek', 'pelatihan', 'training', 'sosialisasi', 'daftar hadir', 'undangan'],
        'fakta' => [
            'jenis_kegiatan' => 'bimtek (bimbingan teknis) | training (pelatihan) | tot (training of trainers) | sharing (berbagi pengalaman, studi tiru, atau sosialisasi) | fgd (diskusi kelompok terpumpun) | lainnya (selain pilihan di atas)',
            'tanggal_kegiatan' => 'YYYY-MM-DD bila ada',
            'jenis_bukti' => 'sk_atau_st (SK atau surat tugas peserta/panitia) | daftar_hadir (daftar hadir peserta) | undangan (surat undangan kegiatan) | sertifikat (sertifikat/piagam peserta atau narasumber bimtek) | laporan (laporan kegiatan) | foto (foto kegiatan) | lainnya (selain pilihan di atas)',
            'nama_kegiatan' => 'judul kegiatan seperti tertulis di undangan, daftar hadir, atau sertifikat',
            'terkait_inovasi' => 'ya (materi, tujuan, atau peserta kegiatan berkaitan dengan pelaksanaan inovasi ini atau substansi urusannya) | tidak (kegiatan tentang hal lain) | tidak_jelas (dokumen tidak cukup untuk memastikan)',
            'memuat_sertifikat' => 'ya (di bagian mana pun dokumen ini ada sertifikat, piagam, atau daftar penerbitan/nomor sertifikat peserta atau narasumber kegiatan) | tidak (tidak ada sertifikat di dokumen ini; tulisan tanda tangan elektronik "sertifikat elektronik" tidak dihitung)',
        ],
        'versi_fakta' => 'f4',
    ],
    5 => [
        'kata_kunci' => ['rencana kerja pemerintah daerah', 'rkpd', 'program', 'kegiatan', 'rkas', 'rencana kegiatan dan anggaran sekolah', 'ruk', 'rpk', 'rba', 'rka', 'rkpdes', 'rencana kerja pemerintah desa'],
        'fakta' => [
            'tahun_rkpd' => 'tahun dokumen perencanaan ini, contoh 2025',
            'jenis_dokumen_perencanaan' => 'rkpd (Rencana Kerja Pemerintah Daerah) | rkas (Rencana Kegiatan dan Anggaran Sekolah) | ruk_rpk (Rencana Usulan/Pelaksanaan Kegiatan puskesmas) | rba (Rencana Bisnis dan Anggaran BLUD/BUMD) | rka (Rencana Kerja dan Anggaran BUMD/BUMDes) | rkpdes (Rencana Kerja Pemerintah Desa) | lainnya (selain pilihan di atas)',
            'inovasi_tercantum_di_rkpd' => 'ya (program/kegiatan inovasi tertulis di tabel program/kegiatan dokumen perencanaan itu sendiri) | tidak (tidak tertulis, atau hanya ada di judul tambahan penyusun berkas)',
            'bagian_tercantum' => 'bab, bagian, atau halaman dokumen yang memuat program/kegiatan inovasi, bila ada',
            'program_distabilo' => 'ya (bagian yang memuat program/kegiatan inovasi diberi stabilo/warna/tanda) | tidak (terlihat tanpa tanda) | tidak_terlihat (warna tidak dapat dilihat dari dokumen yang diterima)',
        ],
        'versi_fakta' => 'f2',
    ],
    6 => [
        'kata_kunci' => ['akademisi', 'universitas', 'swasta', 'komunitas', 'media', 'kerja sama'],
        'fakta' => [
            'unsur_aktor' => 'daftar unsur yang terlibat, dipisah titik koma, pilih dari: pemerintah (instansi pemerintah pusat/daerah); bisnis (perusahaan, UMKM, BUMN/BUMD); komunitas (komunitas, organisasi masyarakat, LSM); akademisi (perguruan tinggi, peneliti, pakar); media (media massa atau media daring); masyarakat (warga, orang tua, tokoh masyarakat yang terlibat lewat FGD, rembug warga, atau musrenbang)',
            'jumlah_unsur_aktor' => 'angka',
        ],
        'versi_fakta' => 'f2',
    ],
    7 => [
        'kata_kunci' => ['pelaksana', 'tim', 'keputusan'],
        'fakta' => [
            'ada_pelaksana' => 'ya | tidak',
            'jenis_penetapan_pelaksana' => 'kepala_daerah (SK/Surat Penugasan/Surat Perintah ditandatangani Kepala Daerah) | kepala_pd_atas_nama_kepala_daerah (SK Kepala Perangkat Daerah atas nama Kepala Daerah) | kepala_perangkat_daerah (Surat Penugasan/Surat Perintah/SK Kepala Perangkat Daerah, tidak atas nama Kepala Daerah) | pimpinan_unit (Surat Penugasan/Surat Perintah pimpinan unit setara, mis. Kepala Puskesmas, Kepala Sekolah) | tanpa_penetapan (ada pelaksana tetapi tanpa surat penetapan)',
            'ditandatangani_atas_nama_kepala_daerah' => 'ya (di atas jabatan penanda tangan tertulis "a.n.", "an.", atau "atas nama" Wali Kota/Bupati/Gubernur, atau ditandatangani Kepala Daerah sendiri) | tidak (penanda tangan menandatangani atas jabatannya sendiri)',
        ],
        'versi_fakta' => 'f3',
    ],
    8 => [
        'kata_kunci' => ['dinas', 'badan', 'perangkat daerah', 'kerja sama', 'jejaring'],
        'fakta' => [
            'perangkat_daerah_terlibat' => 'daftar nama perangkat daerah yang terlibat (unik), dipisah titik koma. Perangkat daerah hanya Sekretariat Daerah, Sekretariat DPRD, Inspektorat, Dinas, Badan, atau Kecamatan; sekolah, puskesmas, UPT, kelurahan, komunitas, kampus, dan perusahaan bukan perangkat daerah',
            'jumlah_perangkat_daerah' => 'angka',
            'bukan_perangkat_daerah' => 'daftar pihak lain yang terlibat tetapi bukan perangkat daerah, dipisah titik koma (hanya dicatat)',
        ],
        'versi_fakta' => 'f2',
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
            'bentuk_pedoman' => 'daring (buku pedoman yang dapat diakses secara online, mis. di situs web) | elektronik (buku pedoman berbentuk berkas elektronik/PDF tanpa keterangan akses online) | cetak (buku manual/cetak) | video_tutorial (video tutorial penggunaan inovasi, bukan buku)',
            'tautan_akses' => 'alamat web (URL) tempat pedoman dapat diakses, bila tertulis di dokumen',
            'tautan_mengarah_ke_pedoman' => 'ya (tautan disebut sebagai alamat buku pedoman/manual inovasi ini) | tidak (tautan menuju hal lain, mis. situs instansi atau media sosial) | tidak_jelas (dokumen tidak menjelaskan isi tautan)',
        ],
        'versi_fakta' => 'f2',
    ],
    11 => [
        'kata_kunci' => ['layanan', 'hotline', 'aplikasi', 'website', 'media sosial'],
        'fakta' => [
            'media_informasi' => 'daftar media layanan yang terbukti di dokumen, dipisah titik koma: manual (layanan tatap muka: buku tamu atau foto pertemuan pelayanan); hotline (email layanan atau nomor telepon/WhatsApp layanan); media_sosial (akun media sosial layanan); aplikasi_web (situs web, aplikasi Android/iOS, atau layanan AI seperti chatbot)',
        ],
        'versi_fakta' => 'f2',
    ],
    12 => [
        'kata_kunci' => ['standar operasional', 'sop', 'waktu penyelesaian', 'hari kerja', 'hari kalender'],
        'fakta' => [
            'durasi_layanan_hari' => 'total hari kalender dari awal layanan sampai hasil diterima pengguna (angka); durasi dalam menit atau jam yang selesai di hari yang sama = 1',
            'sop_disahkan' => 'ya (ada blok pengesahan di dokumen, mis. "Mengesahkan", "Mengetahui", "Ditetapkan oleh", atau jabatan pimpinan unit/pejabat beserta nama atau [NIP] di bagian akhir) | tidak (tidak ada blok pengesahan; jabatan yang hanya disebut sebagai pelaksana di langkah SOP tidak dihitung)',
        ],
        'versi_fakta' => 'f3',
    ],
    13 => [
        'kata_kunci' => ['integrasi', 'terintegrasi', 'layanan', 'unit'],
        'fakta' => [
            'mode_layanan' => 'daring (layanan lewat web, aplikasi, atau platform digital) | luring (layanan tatap muka/manual) | keduanya (daring dan luring)',
            'cakupan_integrasi' => 'antar_unit (layanan terintegrasi atau terkoordinasi dengan program/layanan perangkat daerah atau unit organisasi lain, atau lebih dari satu urusan pemerintahan; contoh: tergabung dalam mal pelayanan publik atau superApps, kolaborasi dinas kesehatan, dinas PMD, dan dinas sosial) | satu_unit (terintegrasi dengan program/layanan lain di unit organisasi atau urusan yang sama; contoh: satu portal di unit sendiri, memakai aplikasi kementerian dalam salah satu tahapan) | mandiri (layanan berjalan sendiri; website/media sosial/aplikasi terpisah)',
            'bukti_integrasi' => 'dokumen_kerja_sama (PKS, MoU, SK tim lintas unit) | foto_kegiatan_bersama (foto kegiatan bersama unit lain) | tangkapan_layar_aplikasi (tangkapan layar aplikasi/portal yang terintegrasi) | infografis_atau_pernyataan (hanya gambar, bagan, atau pernyataan tanpa bukti pelaksanaan) | lainnya (selain pilihan di atas)',
        ],
        'versi_fakta' => 'f2',
    ],
    14 => [
        'kata_kunci' => ['replikasi', 'mereplikasi', 'surat pernyataan', 'kerja sama'],
        'fakta' => [
            'pemda_replikasi' => 'nama pemerintah daerah yang mereplikasi (bukan pemda asal inovasi)',
            'jenis_dokumen_replikasi' => 'surat_pernyataan (surat pernyataan/keterangan) | mou_pks (perjanjian kerja sama atau MoU) | laporan (laporan/dokumen replikasi) | lainnya (selain pilihan di atas)',
            'status_replikasi' => 'sudah (surat menyatakan telah melaksanakan/menerapkan replikasi) | rencana (surat hanya menyatakan minat, rencana, atau permohonan untuk mereplikasi) | tidak_jelas (isi surat tidak menyebut dengan jelas sudah atau belum mereplikasi)',
            'pemilik_inovasi_disebut' => 'nama pemerintah daerah atau unit pemilik inovasi yang ditulis di surat, bila ada',
        ],
        'versi_fakta' => 'f2',
    ],
    15 => [
        'kata_kunci' => ['aplikasi', 'sistem informasi', 'perangkat', 'alat'],
        'fakta' => [
            'jenis_alat_kerja' => 'daring (didukung sistem informasi online: platform media sosial, aplikasi web, AI, IoT, super-app) | elektronik (perangkat elektronik tanpa sistem online, mis. mesin EDC, telepon) | manual (tatap muka/jemput bola, non elektronik)',
        ],
    ],
    16 => [
        'kata_kunci' => ['penerima manfaat', 'peserta', 'jumlah', 'efisiensi', 'pendapatan', 'tren', 'capaian', 'periode', 'tanda tangan', 'paraf'],
        'fakta' => [
            'definisi_operasional' => 'orang | unit | efisiensi | pendapatan | produk | dampak (tren capaian kinerja per periode)',
            'jumlah_orang_tertulis' => 'angka penerima manfaat yang ditulis di dokumen, bila ada',
            'persen_tertulis' => 'angka persen bila definisi unit/efisiensi/pendapatan',
            'jumlah_produk' => 'angka bila definisi produk',
            'jumlah_periode_tren_positif' => 'untuk dampak: berapa periode pengukuran (bulan/triwulan/semester/tahun) yang capaiannya naik dibanding periode sebelumnya, angka',
            'cakupan_data_dampak' => 'untuk dampak: unit_penerima (data unit/kelompok penerima manfaat inovasi) | makro_daerah (statistik seluruh daerah, bukan khusus penerima manfaat)',
            'bentuk_bukti_penerima' => 'daftar_penerima (daftar nama penerima manfaat layanan luring) | rekap_angka (hanya angka rekapitulasi per kelas/kelompok/bulan) | tangkapan_layar_pengguna (tangkapan layar jumlah pengguna layanan daring) | lainnya (selain pilihan di atas)',
            'ada_tanda_tangan_penerima' => 'ya (daftar memuat kolom tanda tangan penerima yang terisi) | sebagian (sebagian baris belum bertanda tangan) | tidak (tidak ada tanda tangan penerima)',
        ],
        'versi_fakta' => 'f3',
    ],
    17 => [
        'kata_kunci' => ['tahapan', 'inisiatif', 'uji coba', 'penerapan', 'jadwal'],
        'fakta' => [
            'tanggal_mulai_inisiatif' => 'YYYY-MM-DD bila ada',
            'tanggal_penerapan' => 'YYYY-MM-DD bila ada',
            'durasi_penciptaan_bulan' => 'angka bulan sejak inisiasi sampai penetapan/penerapan, sesuai tahapan dan timeline di dokumen, bila tertulis',
            'tanggal_penetapan' => 'YYYY-MM-DD tanggal inovasi ditetapkan, bila ada',
        ],
        'versi_fakta' => 'f2',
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
            'berbasis_penelitian' => 'ya (dokumen adalah kajian/penelitian/analisis tentang keberhasilan inovasi: ada tujuan atau rumusan masalah, metode, temuan, dan rekomendasi) | tidak (termasuk laporan yang isinya hanya perhitungan IKM/SKM, walaupun dibuat lembaga luar)',
            'isi_utama' => 'perhitungan_ikm (isi utamanya perhitungan Indeks/Survei Kepuasan Masyarakat) | kajian_analisis (kajian/penelitian tentang keberhasilan inovasi) | laporan_internal (laporan monev internal) | testimoni (testimoni pengguna)',
            'survei_kepuasan' => 'ya | tidak (dokumen memuat hasil survei kepuasan masyarakat/pengguna)',
            'pelaksana_monev' => 'nama lembaga pelaksana bila tertulis',
        ],
        'versi_fakta' => 'f2',
    ],
    20 => [
        'kata_kunci' => [],
        'fakta' => [], // video: dinilai manual oleh verifikator
    ],
];
