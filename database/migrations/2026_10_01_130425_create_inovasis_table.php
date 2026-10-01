<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inovasis', function (Blueprint $table) {
            $table->id();
            // ASUMSI: lihat SRS prakondisi UC-01 — SRS tidak mendefinisikan form pendaftaran inovasi eksplisit,
            // namun sebagai prakondisi UC-01 inovasi harus sudah terdaftar.
            $table->string('nomor_registrasi')->unique()->nullable()->comment('Auto-generate atau diisi admin');
            $table->string('nama_inovasi');
            $table->string('opd_pengusul')->comment('Nama OPD saat inovasi didaftarkan (snapshot)');
            $table->foreignId('id_opd')->constrained('opds')->cascadeOnDelete();
            $table->foreignId('id_pengguna')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun_ukur')->comment('Tahun penilaian IID');
            $table->enum('tahapan', ['Inisiasi', 'Uji Coba', 'Implementasi'])->default('Inisiasi');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inovasis');
    }
};
