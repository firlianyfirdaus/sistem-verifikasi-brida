<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parameters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_indikator')->constrained('indikators')->cascadeOnDelete();
            $table->unsignedTinyInteger('level_bintang')->comment('1, 2, atau 3');
            $table->text('kriteria_teks')->comment('Narasi kriteria yang harus dipenuhi inovator');
            $table->string('jenis_eviden')->comment('Contoh: SK, Perda, Foto, Video, Laporan Keuangan');
            $table->unsignedTinyInteger('jumlah_eviden_minimum')->default(1);
            // Aturan keras JSON: {format_diizinkan: [], ukuran_maks_mb: 25, dll}
            $table->json('aturan_keras')->nullable()->comment('Aturan validasi teknis dalam format JSON');
            $table->unsignedSmallInteger('tahun_berlaku');
            $table->timestamps();

            $table->unique(['id_indikator', 'level_bintang', 'tahun_berlaku'], 'idx_parameter_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parameters');
    }
};
