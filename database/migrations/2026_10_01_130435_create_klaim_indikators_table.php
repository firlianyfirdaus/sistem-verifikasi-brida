<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('klaim_indikators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_inovasi')->constrained('inovasis')->cascadeOnDelete();
            $table->foreignId('id_parameter')->constrained('parameters')->cascadeOnDelete();
            // Khusus Indikator 16: inovator memilih 1 dari 5 definisi operasional
            $table->string('definisi_operasional_dipilih')->nullable()
                  ->comment('Khusus Indikator 16: pilihan definisi operasional kemanfaatan');
            // Status klaim sesuai SRS
            $table->enum('status_klaim', [
                'Menunggu Eviden',
                'Dalam Verifikasi',
                'Sesuai',
                'Tidak Sesuai',
                'Perlu Revisi',
            ])->default('Menunggu Eviden');
            $table->timestamps();

            // Satu inovasi tidak boleh klaim parameter yang sama dua kali
            $table->unique(['id_inovasi', 'id_parameter'], 'idx_klaim_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klaim_indikators');
    }
};
