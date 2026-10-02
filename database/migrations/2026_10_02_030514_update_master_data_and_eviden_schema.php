<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('parameters', function (Blueprint $table) {
            $table->json('slot_eviden')->nullable()->after('aturan_keras');
            $table->string('varian')->nullable()->after('kriteria_teks');
        });

        Schema::table('klaim_indikators', function (Blueprint $table) {
            $table->renameColumn('definisi_operasional_dipilih', 'varian_dipilih');
        });

        Schema::table('dokumen_evidens', function (Blueprint $table) {
            $table->string('slot')->nullable()->after('ukuran_byte');
            $table->string('keterangan')->nullable()->after('slot');
        });

        Schema::table('indikators', function (Blueprint $table) {
            $table->string('kode_indikator')->nullable()->after('nama');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('parameters', function (Blueprint $table) {
            $table->dropColumn(['slot_eviden', 'varian']);
        });

        Schema::table('klaim_indikators', function (Blueprint $table) {
            $table->renameColumn('varian_dipilih', 'definisi_operasional_dipilih');
        });

        Schema::table('dokumen_evidens', function (Blueprint $table) {
            $table->dropColumn(['slot', 'keterangan']);
        });

        Schema::table('indikators', function (Blueprint $table) {
            $table->dropColumn('kode_indikator');
        });
    }
};
