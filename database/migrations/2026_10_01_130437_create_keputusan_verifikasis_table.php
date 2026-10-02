<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keputusan_verifikasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_klaim')->constrained('klaim_indikators')->cascadeOnDelete();
            $table->foreignId('id_verifikator')->constrained('users')->cascadeOnDelete();
            $table->enum('keputusan', ['Sesuai', 'Tidak Sesuai', 'Perlu Revisi']);
            // Catatan untuk inovator (TIDAK BOLEH memuat skor/alasan AI — lihat aturan bisnis)
            $table->text('catatan')->nullable()
                  ->comment('Catatan verifikator untuk inovator. DILARANG memuat skor AI atau alasan AI');
            $table->timestamp('waktu_keputusan')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keputusan_verifikasis');
    }
};
