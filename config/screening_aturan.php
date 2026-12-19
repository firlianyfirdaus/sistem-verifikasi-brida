<?php

/*
|--------------------------------------------------------------------------
| Aturan penilaian bintang — dokumen Indikator IID 2026
|--------------------------------------------------------------------------
| Semua ambang di sini disalin dari dokumen Indikator IID 2026 dan berlaku umum
| untuk semua inovasi. Logika if/else ada di App\Services\PenilaianBintangService.
| Mengubah tafsiran (mis. setelah konfirmasi BRIDA) cukup di berkas ini.
|
| T-0 = tahun ukur ("tahun berjalan"), T-1 = T-0 - 1, T-2 = T-0 - 2.
*/

return [
    'versi' => 'IID-2026',

    // Pemerintah daerah asal inovasi (indikator 14: replikasi di daerah ini tidak dihitung).
    'pemda_asal' => env('SCREENING_PEMDA_ASAL', 'Kota Makassar'),

    // Indikator yang mewajibkan nama inovasi tertulis di bukti (bila tidak ada -> gagal).
    // Indikator lain (tangkapan layar aplikasi, SOP, dsb.) hanya diberi peringatan.
    // Indikator 4 (bimtek) tidak termasuk: dokumen IID tidak mensyaratkan nama inovasi
    // pada bukti bimtek; relevansi kegiatan dinilai verifikator.
    'nama_wajib' => [1, 2, 3, 5, 6, 7, 8, 14, 16, 17, 19],

    // Pesan peringatan khusus bila nama inovasi tidak terlihat (indikator bukan nama_wajib).
    'pesan_nama_tidak_wajib' => [
        4 => 'Dokumen IID tidak mensyaratkan nama inovasi pada bukti bimtek; pastikan kegiatan relevan dengan pelaksana inovasi.',
    ],

    /*
    | "Dua tahun terakhir" mengikuti tanggal laporan diimpor (bukan tahun ukur):
    |  impor bulan >= bulan_batas (Juli-Desember) : tahun impor dan tahun sebelumnya (T-0, T-1)
    |  impor bulan <  bulan_batas (Januari-Juni)  : dua tahun sebelumnya (T-1, T-2)
    | Klaim tanpa impor laporan memakai tanggal hari ini. Tidak wajib ada kegiatan di tahun
    | berjalan; bila tidak ada, hanya dicatat sebagai informasi.
    */
    'dua_tahun_terakhir' => [
        'bulan_batas' => 7,
    ],

    /*
    | Rentang tahun bukti per indikator (K-17), dihitung dari tahun mulai inovasi
    | sampai tahun ukur. Dokumen di luar rentang TIDAK digagalkan, hanya diberi
    | peringatan untuk verifikator.
    |  sejak_mulai        : tahun mulai inovasi s.d. T-0              (1: "tahun saat penerapan")
    |  tahun_terakhir     : T-1 s.d. T-0                               (2, 18: "tahun terakhir")
    |  dua_tahun_terakhir : lihat 'dua_tahun_terakhir' di atas          (4, 6, 8)
    | Indikator 3 dan 5 memakai T-0/T-1/T-2 langsung di aturannya.
    */
    'rentang' => [
        1 => 'sejak_mulai',
        2 => 'tahun_terakhir',
        4 => 'dua_tahun_terakhir',
        6 => 'dua_tahun_terakhir',
        8 => 'dua_tahun_terakhir',
        18 => 'tahun_terakhir',
    ],

    // Ambang angka [bintang 3, bintang 2, bintang 1] sesuai dokumen.
    'ambang' => [
        2 => ['min3' => 31, 'min2' => 11, 'min1' => 1],                 // SDM: >30 / 11-30 / 1-10 orang
        4 => ['bimtek3' => 3, 'bimtek2' => 2, 'transfer1' => 1],          // >2 / 2 bimtek / 1 transfer pengetahuan
        6 => ['lebih3' => 5, 'tepat2' => 4, 'tepat1' => 3],              // >5 / 4 / 3 aktor (5 tidak diatur)
        8 => ['min3' => 5, 'min2' => 3, 'min1' => 1],                   // >=5 / 3-4 / 1-2 perangkat daerah
        11 => ['min3' => 3, 'min2' => 2, 'min1' => 1],                  // >=3 / 2 / 1 dari 4 media
        12 => ['maks3' => 1, 'maks2' => 5],                             // 1 hari / 2-5 hari / >=6 hari
        14 => ['min3' => 3, 'min2' => 2, 'min1' => 1],                  // 3 / 2 / 1 daerah berbeda
        16 => [
            'orang' => ['min3' => 201, 'min2' => 101, 'min1' => 1],        // >=201 / 101-200 / 1-100
            'unit' => ['lebih3' => 50, 'lebih2' => 20, 'min1' => 5],       // >50% / 20,1-50% / 5-20%
            'efisiensi' => ['lebih3' => 20, 'lebih2' => 10, 'lebih1' => 0], // >20% / 10,1-20% / 0,1-10%
            'pendapatan' => ['lebih3' => 100, 'min2' => 50, 'lebih1' => 0], // >100% / 50-99,99% / 0,1-49,99%
            'produk' => ['lebih3' => 200, 'min2' => 101, 'min1' => 1],     // >200 / 101-200 / 1-100
        ],
        17 => ['maks3' => 4, 'maks2' => 8],                             // 1-4 / 5-8 / >=9 bulan
        18 => ['min3' => 86, 'min2' => 51],                             // >=86% / 51-85% / <=50% atau tidak ada
    ],

    // Varian kemanfaatan (klaim_indikators.varian_dipilih / parameters.varian) -> definisi operasional.
    'varian_kemanfaatan' => [
        'jumlah penerima manfaat' => 'orang',
        '% peningkatan jumlah unit' => 'unit',
        'efisiensi belanja' => 'efisiensi',
        'peningkatan pendapatan' => 'pendapatan',
        'jumlah produk' => 'produk',
    ],
];
