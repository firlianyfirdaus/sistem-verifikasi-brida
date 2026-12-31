<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pemda pemilik inovasi dibaca dari baris "Pemerintah Daerah: ..." di laporan BSKDN.
 * Dipakai aturan replikasi (daerah sendiri tidak dihitung) dan peringatan impor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inovasis', function (Blueprint $table) {
            if (! Schema::hasColumn('inovasis', 'pemda')) {
                $table->string('pemda')->nullable()->after('opd_pengusul');
            }
        });
        Schema::table('impor_laporans', function (Blueprint $table) {
            if (! Schema::hasColumn('impor_laporans', 'pemda_laporan')) {
                $table->string('pemda_laporan')->nullable()->after('nomor_registrasi_laporan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inovasis', function (Blueprint $table) {
            if (Schema::hasColumn('inovasis', 'pemda')) {
                $table->dropColumn('pemda');
            }
        });
        Schema::table('impor_laporans', function (Blueprint $table) {
            if (Schema::hasColumn('impor_laporans', 'pemda_laporan')) {
                $table->dropColumn('pemda_laporan');
            }
        });
    }
};
