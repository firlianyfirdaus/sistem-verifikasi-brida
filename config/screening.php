<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Screening otomatis isi dokumen eviden
    |--------------------------------------------------------------------------
    | Alur: ekstraksi lokal (Python) -> Gemini (ekstrak fakta) -> aturan IID 2026.
    | Hasilnya hanya usulan untuk verifikator, tidak pernah tampil ke inovator.
    */

    // Matikan untuk menonaktifkan seluruh screening (klaim tetap masuk antrean manual).
    'aktif' => (bool) env('SCREENING_AKTIF', true),

    'antrean' => env('SCREENING_ANTREAN', 'screening'),

    // K-15: nilai boleh_keluar_lingkungan untuk dokumen BARU hasil impor laporan.
    // true  = boleh diproses AI setelah penyamaran/pemilahan (bukti berasal dari tautan publik BSKDN).
    // false = tidak pernah dikirim ke AI (semua klaim impor ditinjau manual).
    'dokumen_impor_boleh_keluar' => (bool) env('SCREENING_DOKUMEN_IMPOR_BOLEH_KELUAR', true),

    // --- Ekstraksi lokal (scripts/ekstrak_dokumen/ekstrak.py) -----------
    'python_bin'          => env('IMPOR_PYTHON_BIN', 'python'),
    'python_user_site'    => env('PYTHON_USER_SITE'),
    'skrip_ekstrak'       => base_path('scripts/ekstrak_dokumen/ekstrak.py'),
    'ekstrak_timeout'     => 180,   // detik
    'maks_halaman_baca'   => 300,   // RKPD/APBD bisa ratusan halaman
    'maks_halaman_kirim'  => 15,    // retrieval: hanya halaman relevan yang dikirim ke AI
    'maks_karakter_kirim' => 60000, // batas teks per dokumen yang dikirim ke AI

    // --- Gambar & PDF hasil pindai (scripts/ekstrak_dokumen/olah_gambar.py) ---
    'skrip_olah_gambar'   => base_path('scripts/ekstrak_dokumen/olah_gambar.py'),
    // Windows: biasanya 'C:\\Program Files\\Tesseract-OCR\\tesseract.exe'
    'tesseract_bin'       => env('TESSERACT_BIN'),
    'ocr_timeout'         => 300,  // detik
    'ocr_skor_minimal'    => 0.5,  // proporsi halaman yang terbaca OCR
    // K-14: dokumen resmi hasil scan yang gagal di-OCR. false = Perlu Ditinjau Manual (aman).
    'kirim_utuh_bila_ocr_gagal' => (bool) env('SCREENING_KIRIM_UTUH_BILA_OCR_GAGAL', false),

    /*
    | Kelompok privasi slot eviden (K-12). Slot yang tidak tercantum = D (dokumen resmi).
    | A: daftar nama, bisa berisi data anak -> tidak pernah dikirim ke AI.
    | B: foto kegiatan, bisa ada wajah anak  -> wajah di-blur lokal dulu.
    | C: konten publik (medsos, berita, web) -> dikirim utuh.
    */
    // Bila slot kosong: kelompok menurut nomor_urut indikator (selain ini = D).
    // 16 = daftar penerima manfaat; 9, 11, 13, 15 = tangkapan layar/konten publik.
    'kelompok_indikator' => [
        'A' => [16],
        'C' => [9, 11, 13, 15],
    ],

    'kelompok_slot' => [
        'A' => ['bimtek_*_hadir', 'kemanfaatan_penerima', 'sk_sdm', 'pengaduan_rekap', 'media_tatapmuka'],
        'B' => ['sos_spanduk', 'pengaduan_foto', 'alat_manual'],
        'C' => ['sos_berita', 'sos_medsos', 'media_medsos', 'media_daring', 'media_hotline', 'integrasi_daring', 'alat_daring'],
    ],

    // --- Gemini -------------------------------------------------------------
    'gemini' => [
        'api_key'        => env('GEMINI_API_KEY'),
        'model'          => env('GEMINI_MODEL', 'gemini-3.1-flash-lite'),
        'endpoint'       => env('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta'),
        'rpm'            => (int) env('GEMINI_RPM', 15),   // tier gratis 3.1 Flash-Lite: 15 RPM
        'rpd'            => (int) env('GEMINI_RPD', 500),  // tier gratis: 500 permintaan/hari
        'timeout'        => 90,                            // detik per permintaan
        'maks_token_keluar' => 1500,
        'versi_prompt'   => 'v3',
        // Jalur berkas utuh (kelompok C, foto B yang sudah di-blur). false = tak ada berkas yang dikirim utuh.
        'izinkan_berkas_utuh' => (bool) env('GEMINI_IZINKAN_BERKAS_UTUH', true),
        'maks_berkas_utuh_mb' => 15,
    ],
];
