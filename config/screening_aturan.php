<?php

/*
|--------------------------------------------------------------------------
| Aturan penilaian bintang — Pedoman BSKDN 2026
|--------------------------------------------------------------------------
| Sumber: Lampiran II Surat Kemendagri 400.10.11/1887/BSKDN tanggal 29 April 2026
| ("Indikator Penilaian Indeks Inovasi Daerah Tahun 2026", hal. 36-50).
| Nomor di berkas ini = nomor_urut sistem (= nomor dokumen mitra). Nomor indikator di Lampiran II
| mengikuti urutannya sendiri (tidak bisa dihitung dengan rumus):
|   sistem  1  2  3  4  5  6  7  8  9 10 11 12 13 14 15 16 17 18 19 20
|   lamp.  16 17 18 20 21 22 23 24 25 26 27 28 30 31 19 33 32 29 34 35
| Rujukan "hal." di berkas ini adalah halaman Lampiran II.
| Logika if/else ada di App\Services\PenilaianBintangService.
|
| T-0 = tahun ukur inovasi ("tahun berjalan"), T-1 = T-0 - 1, T-2 = T-0 - 2.
| Untuk IID 2026: T-0 = 2026, T-1 = 2025, T-2 = 2024 (Lampiran II hal. 30, 40).
*/

return [
    'versi' => 'BSKDN-2026',

    // Versi aturan per tahun ukur. Tahun tanpa entri dinilai dengan versi terakhir dan diberi peringatan.
    'versi_per_tahun' => [
        2026 => 'BSKDN-2026',
    ],

    // Tahun IID/IGA yang sedang dinilai. Saat impor, inovasi dengan tahun_ukur berbeda diberi peringatan
    // karena seluruh jendela tahun (T-0, T-1, T-2) dihitung dari tahun_ukur.
    'tahun_iga' => (int) env('SCREENING_TAHUN_IGA', 2026),

    // Pemerintah daerah asal inovasi bila laporan BSKDN belum diimpor (indikator 14: replikasi di daerah ini tidak dihitung).
    'pemda_asal' => env('SCREENING_PEMDA_ASAL', 'Kota Makassar'),

    // Indikator yang mewajibkan nama inovasi tertulis di bukti (bila tidak ada -> gagal).
    // Indikator lain (tangkapan layar aplikasi, SOP, dsb.) hanya diberi peringatan.
    // Indikator 4 (bimtek) tidak termasuk: pedoman tidak mensyaratkan nama inovasi
    // pada bukti bimtek; relevansi kegiatan dinilai verifikator.
    'nama_wajib' => [1, 2, 3, 5, 6, 7, 8, 14, 16, 17, 19],

    // Halaman kembar (Tahap 7K). Sidik scan = 256 blok x 64 bit. Blok dianggap berbeda bila
    // lebih dari 'bit_blok' bitnya berbeda; dua halaman dianggap lembar yang sama bila blok yang
    // berbeda paling banyak 'maks_blok'. Uji sintetis: salinan berkas yang sama (kompres ulang,
    // resolusi lain, margin, miring 1,5 derajat) berbeda 0-1 blok; lembar isian lain dari
    // formulir yang sama berbeda 10 blok atau lebih.
    // Foto (bernada penuh): salinan yang diubah ukuran/dikompres ulang berbeda 20-35 blok, foto lain
    // sekitar 180 blok, jadi ambangnya 'maks_blok_foto' (Tahap 7N).
    // 'min_blok_berisi': sidik non-foto dengan blok berisi kurang dari ini (dari 256) tidak dibandingkan,
    // karena strip kop/footer atau bidang polos terlalu sedikit detailnya (Tahap 7O).
    // Statistik kalibrasi (SRS UC-14): jumlah pasangan usulan sistem-keputusan verifikator per indikator
    // sebelum statistiknya dianggap cukup untuk menjadi dasar perubahan aturan (Tahap 8D).
    'kalibrasi' => ['min_pasangan' => 30],

    'halaman_kembar' => ['bit_blok' => 12, 'maks_blok' => 3, 'maks_blok_foto' => 60, 'min_blok_berisi' => 48],

    // Indikator 20 (video, Lampiran II no 35): dinilai verifikator dengan daftar periksa.
    // Lima unsur substansi: 5 unsur bintang 3, 3-4 unsur bintang 2, 1-2 unsur bintang 1.
    // Durasi dan thumbnail dicatat sebagai syarat teknis (bukan penentu bintang).
    'video' => [
        'unsur' => [
            'latar_belakang' => 'Latar belakang',
            'penjaringan_ide' => 'Penjaringan ide',
            'pemilihan_ide' => 'Pemilihan ide',
            'manfaat' => 'Manfaat',
            'dampak' => 'Dampak',
        ],
        'min3' => 5, 'min2' => 3, 'min1' => 1,
        'teknis' => [
            'durasi_maks_5_menit' => 'Durasi paling lama 5 menit',
            'thumbnail_logo' => 'Thumbnail memuat logo Kemendagri',
        ],
    ],

    // Jejaring (indikator 8): pihak yang jelas bukan perangkat daerah (PP 18/2016; Kick Off hlm 49)
    // tidak dihitung, tetapi dicatat untuk verifikator.
    'bukan_perangkat_daerah' => [
        'sekolah', 'sd ', 'sdn', 'smp', 'sma', 'smk', 'madrasah', 'puskesmas', 'upt', 'uptd', 'kelurahan', 'desa',
        'komunitas', 'universitas', 'kampus', 'politeknik', 'institut', 'stia', 'stie', 'yayasan', 'perusahaan', 'pt ', 'cv ',
        'rumah sakit', 'rsud', 'polres', 'polsek', 'polda', 'kodim', 'koramil', 'kementerian', 'kantor kementerian',
        'kua', 'lsm', 'ormas', 'forum', 'organisasi', 'bank', 'media',
    ],

    // Pesan peringatan khusus bila nama inovasi tidak terlihat (indikator bukan nama_wajib).
    'pesan_nama_tidak_wajib' => [
        4 => 'Pedoman tidak mensyaratkan nama inovasi pada bukti bimtek; pastikan kegiatan relevan dengan pelaksana inovasi.',
    ],

    /*
    | Rentang tahun bukti per indikator. Dokumen di luar rentang TIDAK digagalkan, hanya
    | diberi peringatan untuk verifikator.
    |  sejak_mulai        : tahun mulai inovasi s.d. T-0                          (1)
    |  tahun_terakhir     : T-1 s.d. T-0                                           (lainnya bila perlu)
    |  dua_tahun_terakhir : kegiatan T-2..T-1, dokumen boleh terbit T-0           (2, 6, 8, 18)
    |  tiga_tahun         : T-2 s.d. T-0                                           (4 bimtek)
    | Indikator 3 dan 5 memakai T-0/T-1/T-2 langsung di aturannya.
    */
    'rentang' => [
        1 => 'sejak_mulai',
        2 => 'dua_tahun_terakhir',
        4 => 'tiga_tahun',
        6 => 'dua_tahun_terakhir',
        8 => 'dua_tahun_terakhir',
        18 => 'dua_tahun_terakhir',
    ],

    // Ambang [bintang 3, bintang 2, bintang 1] sesuai Lampiran II BSKDN 2026.
    'ambang' => [
        1 => ['peta' => [                                               // hal. 36
            'perda' => 3,                                               // Peraturan Daerah
            'perkada' => 2,                                             // Peraturan Kepala Daerah
            'sk_kepala_daerah' => 1,                                    // SK Kepala Daerah
            'sk_kepala_perangkat_daerah' => 1,                          // hanya bila a.n. Kepala Daerah (diberi peringatan)
        ]],
        2 => ['min3' => 31, 'min2' => 11, 'min1' => 1],                 // hal. 37: >30 / 11-30 / 1-10 SDM
        4 => ['min3' => 3, 'min2' => 2, 'min1' => 1],                   // hal. 40: 3+ / 2 / 1 bimtek (bimtek/training/TOT) dalam T-2..T-0
        6 => ['min3' => 5, 'min2' => 4, 'min1' => 3],                   // hal. 41: 5 atau lebih / 4 / 3 aktor
        8 => ['min3' => 5, 'min2' => 3, 'min1' => 2],                   // hal. 42: 5+ / 3-4 / 2 perangkat daerah
        11 => ['min3' => 3, 'min2' => 2, 'min1' => 1],                  // hal. 43: 3+ / 2 / 1 dari 4 metode
        12 => ['maks3' => 1, 'maks2' => 5],                             // hal. 44: 1 hari / 2-5 hari / 6+ hari
        14 => ['min3' => 3, 'min2' => 2, 'min1' => 1],                  // hal. 46: 3 / 2 / 1 daerah berbeda
        16 => [                                                         // hal. 47-49
            'orang' => ['min3' => 501, 'min2' => 201, 'min1' => 1],        // 501+ / 201-500 / 1-200 orang
            'unit' => ['lebih3' => 50, 'lebih2' => 20, 'min1' => 5],       // >50% / 20,01-50% / 5-20%
            'efisiensi' => ['lebih3' => 20, 'lebih2' => 10, 'lebih1' => 0, 'maks3' => 30], // 20,01-30% / 10,01-20% / 0,01-10%
            'pendapatan' => ['min3' => 20, 'min2' => 10, 'lebih1' => 0],  // >=20% / 10-19,99% / 0,01-9,99%
            'produk' => ['lebih3' => 200, 'min2' => 101, 'min1' => 1],     // >200 / 101-200 / 1-100 barang
        ],
        17 => ['maks3' => 4, 'maks2' => 8],                             // hal. 47: 1-4 / 5-8 / 9+ bulan
        18 => ['min3' => 91, 'min2' => 51],                             // hal. 44: >=91% / 51-90% / <=50% atau tidak ada
    ],

    // Varian kemanfaatan (klaim_indikators.varian_dipilih / parameters.varian) -> definisi operasional.
    'varian_kemanfaatan' => [
        'jumlah penerima manfaat' => 'orang',
        '% peningkatan jumlah unit' => 'unit',
        'efisiensi belanja' => 'efisiensi',
        'peningkatan pendapatan' => 'pendapatan',
        'jumlah produk' => 'produk',
        'dampak' => 'dampak',          // varian f (tren positif 1/2/3 periode); aturan otomatis menyusul di Tahap 7E
    ],
];
