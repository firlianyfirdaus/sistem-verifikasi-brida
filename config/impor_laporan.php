<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Impor dari Laporan Inovasi Daerah (PDF BSKDN) — Alur B
    |--------------------------------------------------------------------------
    */

    // --- Laporan yang diunggah -------------------------------------------
    'laporan_maks_mb'      => 25,
    'laporan_maks_halaman' => 60,
    'disk_laporan'         => 'local',   // privat, tidak pernah disajikan publik
    'direktori_laporan'    => 'impor_laporan_privat',
    'laporan_umur_jam'     => 24,        // berkas laporan yang tidak dikonfirmasi dihapus setelah ini

    // --- Parser Python (pdfplumber) --------------------------------------
    'python_bin'           => env('IMPOR_PYTHON_BIN', 'python'),
    // Jalur site-packages pengguna bila pdfplumber tak terlihat saat dipanggil dari PHP (Windows).
    'python_user_site'     => env('PYTHON_USER_SITE'),
    'parser_script'        => base_path('scripts/impor_laporan/parse_laporan.py'),
    'parser_timeout'       => 90,        // detik

    // --- Keamanan unduhan (WAJIB) ----------------------------------------
    // Allow-list domain PERSIS. Tidak ada wildcard / subdomain.
    'host_diizinkan'       => ['indeks.inovasi.bskdn.kemendagri.go.id'],
    // Host yang hanya disimpan sebagai tautan, tidak pernah diunduh.
    'host_tautan_saja'     => [
        'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be',
        'drive.google.com', 'docs.google.com',
    ],
    'maks_tautan'          => 60,
    'berkas_maks_mb'       => 25,
    'timeout_koneksi'      => 15,        // detik
    'timeout_total'        => 200,       // detik; harus lebih kecil dari $timeout job (240)
    'maks_pengalihan'      => 3,         // pengalihan diikuti MANUAL, tiap tujuan diperiksa ulang
    // Kata penanda halaman login pada respons HTML (huruf kecil).
    'kata_halaman_login'   => ['login', 'log in', 'sign in', 'masuk', 'kata sandi', 'password'],
    'jeda_antar_unduhan'   => 1,         // detik; dipakai sebagai delay bertahap antar job
    'antrean'              => 'impor',
    'format_diizinkan'     => ['pdf', 'jpg', 'jpeg', 'png'],

    // --- Pemetaan nama indikator ------------------------------------------
    'berkas_pemetaan'      => config_path('pemetaan_indikator.json'),
    // Ambang kemiripan nama (0..100) untuk pencocokan kabur.
    'ambang_otomatis'      => 88,        // >= ini: otomatis
    'ambang_konfirmasi'    => 70,        // >= ini: perlu_konfirmasi, di bawah: tidak_dapat_dipetakan

    // --- Deteksi bintang -----------------------------------------------------
    'bintang_skor_min'     => 0.45,      // skor minimum level terbaik
    'bintang_selisih_min'  => 0.12,      // selisih minimum dengan level kedua
];
