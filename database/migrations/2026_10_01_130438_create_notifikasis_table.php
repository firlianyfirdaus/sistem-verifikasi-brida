<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pengguna')->constrained('users')->cascadeOnDelete();
            $table->foreignId('id_klaim')->nullable()->constrained('klaim_indikators')->nullOnDelete();
            $table->enum('kanal', ['in_app', 'email'])->default('in_app');
            // Isi notifikasi: nama inovasi, indikator, status akhir, catatan.
            // DILARANG memuat skor AI atau alasan AI
            $table->text('isi');
            $table->boolean('sudah_dibaca')->default(false);
            $table->enum('status_kirim', ['Menunggu', 'Terkirim', 'Gagal'])->default('Menunggu');
            $table->unsignedTinyInteger('jumlah_percobaan')->default(0);
            $table->timestamp('waktu')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasis');
    }
};
