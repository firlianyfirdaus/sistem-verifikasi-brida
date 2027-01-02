<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jenis inovasi (Digital / Non Digital) seperti isian profil di aplikasi Indeks Inovasi Daerah
 * (Kick Off IID 2026 hlm 17; Lampiran II bagian I no 7). Dibaca dari butir "1.6. Jenis Inovasi"
 * laporan BSKDN dan dapat diubah inovator. Dipakai aturan Kemanfaatan (tanda tangan penerima wajib
 * untuk nondigital) dan Layanan Terintegrasi (sub-indikator digital/nondigital).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inovasis', function (Blueprint $table) {
            if (! Schema::hasColumn('inovasis', 'jenis_inovasi')) {
                $table->string('jenis_inovasi', 20)->nullable()->after('tahapan');
            }
        });
        Schema::table('impor_laporans', function (Blueprint $table) {
            if (! Schema::hasColumn('impor_laporans', 'jenis_inovasi_laporan')) {
                $table->string('jenis_inovasi_laporan', 20)->nullable()->after('tahapan_laporan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inovasis', function (Blueprint $table) {
            if (Schema::hasColumn('inovasis', 'jenis_inovasi')) {
                $table->dropColumn('jenis_inovasi');
            }
        });
        Schema::table('impor_laporans', function (Blueprint $table) {
            if (Schema::hasColumn('impor_laporans', 'jenis_inovasi_laporan')) {
                $table->dropColumn('jenis_inovasi_laporan');
            }
        });
    }
};
