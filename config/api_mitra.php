<?php

/**
 * API baca-saja untuk sistem mitra (SRS UC-13, dokumentasi di docs/API.md).
 */
return [
    // Versi skema JSON; naikkan bila bentuk data berubah tidak kompatibel (endpoint lama tetap /api/v1).
    'versi' => '1.0',

    // Batas permintaan per token per menit.
    'batas_per_menit' => (int) env('API_MITRA_BATAS_PER_MENIT', 60),

    // Jumlah data per halaman pada /api/v1/hasil-verifikasi (maksimal).
    'per_halaman' => 100,
];
