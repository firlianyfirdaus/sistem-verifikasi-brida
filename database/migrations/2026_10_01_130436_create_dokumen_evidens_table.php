<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_evidens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_klaim')->constrained('klaim_indikators')->cascadeOnDelete();
            $table->string('nama_berkas')->comment('Nama asli berkas saat diunggah');
            $table->string('path_penyimpanan')->comment('Path relatif di storage, bukan URL publik');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('ukuran_byte');
            $table->string('hash_sha256', 64)->comment('Untuk deteksi duplikat');
            $table->unsignedSmallInteger('jumlah_halaman')->nullable()->comment('Hanya untuk PDF');
            // Untuk Indikator 3 & 5: T-0, T-1, T-2
            $table->string('tahun_eviden', 10)->nullable()->comment('Contoh: T-0, T-1, T-2 atau tahun kalender');
            // Kepatuhan UU PDP
            $table->boolean('boleh_keluar_lingkungan')->default(true)
                  ->comment('UU PDP: boleh dikirim ke layanan eksternal (OCR/AI)');
            // Status dokumen sesuai SRS
            $table->enum('status_proses', [
                'Menunggu Diproses',
                'Diproses',
                'Selesai',
                'Perlu Ditinjau Manual',
                'Gagal',
            ])->default('Menunggu Diproses');
            $table->timestamp('waktu_unggah')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_evidens');
    }
};
