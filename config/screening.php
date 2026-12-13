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

    // --- Ekstraksi lokal (scripts/ekstrak_dokumen/ekstrak.py) -----------
    'python_bin'          => env('IMPOR_PYTHON_BIN', 'python'),
    'python_user_site'    => env('PYTHON_USER_SITE'),
    'skrip_ekstrak'       => base_path('scripts/ekstrak_dokumen/ekstrak.py'),
    'ekstrak_timeout'     => 180,   // detik
    'maks_halaman_baca'   => 300,   // RKPD/APBD bisa ratusan halaman
    'maks_halaman_kirim'  => 15,    // retrieval: hanya halaman relevan yang dikirim ke AI
    'maks_karakter_kirim' => 60000, // batas teks per dokumen yang dikirim ke AI

    // --- Gemini -------------------------------------------------------------
    'gemini' => [
        'api_key'        => env('GEMINI_API_KEY'),
        'model'          => env('GEMINI_MODEL', 'gemini-3.1-flash-lite'),
        'endpoint'       => env('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta'),
        'rpm'            => (int) env('GEMINI_RPM', 15),   // tier gratis 3.1 Flash-Lite: 15 RPM
        'rpd'            => (int) env('GEMINI_RPD', 500),  // tier gratis: 500 permintaan/hari
        'timeout'        => 90,                            // detik per permintaan
        'maks_token_keluar' => 1500,
        'versi_prompt'   => 'v1',
        // Jalur berkas utuh (gambar / PDF pindai): berkas dikirim apa adanya ke Gemini.
        'izinkan_berkas_utuh' => (bool) env('GEMINI_IZINKAN_BERKAS_UTUH', true),
        'maks_berkas_utuh_mb' => 15,
    ],
];
