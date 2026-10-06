<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impor_laporans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_inovasi')->constrained('inovasis')->cascadeOnDelete();
            $table->foreignId('id_pengguna')->constrained('users')->cascadeOnDelete();
            $table->string('nama_berkas');
            $table->string('path_privat')->comment('Disk privat (local); tidak pernah disajikan ke publik');
            $table->string('hash_sha256', 64);
            $table->string('status', 30)->default('diunggah')
                ->comment('diunggah|membaca|menunggu_konfirmasi|memproses|selesai|gagal');
            $table->string('nomor_registrasi_laporan')->nullable();
            $table->string('nama_inovasi_laporan')->nullable();
            $table->string('tahapan_laporan')->nullable();
            $table->unsignedSmallInteger('tahun_laporan')->nullable();
            $table->text('pesan_galat')->nullable();
            $table->timestamp('waktu')->useCurrent();
            $table->timestamps();
        });

        Schema::create('impor_barises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_impor')->constrained('impor_laporans')->cascadeOnDelete();
            $table->unsignedSmallInteger('nomor_baris');
            $table->string('nama_indikator_laporan');
            $table->text('teks_informasi')->nullable();
            $table->foreignId('id_indikator_terpetakan')->nullable()->constrained('indikators')->nullOnDelete();
            $table->string('varian_terdeteksi')->nullable();
            $table->unsignedTinyInteger('bintang_terdeteksi')->nullable();
            $table->string('status_pemetaan', 30)
                ->comment('otomatis|perlu_konfirmasi|tidak_dapat_dipetakan|tidak_tersedia');
            $table->boolean('dikonfirmasi')->default(false);
            $table->foreignId('id_klaim')->nullable()->constrained('klaim_indikators')->nullOnDelete();
            $table->timestamps();

            $table->unique(['id_impor', 'nomor_baris']);
        });

        Schema::create('impor_buktis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_impor_baris')->constrained('impor_barises')->cascadeOnDelete();
            $table->text('label_bukti');
            $table->text('url_bukti')->nullable();
            $table->unsignedSmallInteger('halaman')->nullable();
            $table->string('tahun_diklaim', 10)->nullable();
            $table->string('status_unduh', 20)->default('menunggu')
                ->comment('menunggu|berhasil|gagal|perlu_login|ditolak|tautan_saja|duplikat');
            $table->string('pesan')->nullable();
            $table->foreignId('id_dokumen')->nullable()->constrained('dokumen_evidens')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impor_buktis');
        Schema::dropIfExists('impor_barises');
        Schema::dropIfExists('impor_laporans');
    }
};
