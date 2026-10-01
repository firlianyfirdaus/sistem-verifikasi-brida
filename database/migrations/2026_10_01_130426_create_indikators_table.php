<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indikators', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('nomor_urut')->comment('1-20 sesuai IID');
            $table->string('nama');
            $table->text('definisi_operasional')->nullable();
            $table->unsignedTinyInteger('bobot')->comment('Bobot indikator untuk perhitungan IID');
            $table->boolean('wajib')->default(false)->comment('true: Wajib (No.1,3,8,16,20), false: opsional');
            $table->string('arketipe_verifikasi')->nullable()->comment('Tipe proses AI: teks/tabel/video/manual');
            $table->unsignedSmallInteger('tahun_berlaku')->comment('Versi master data berdasarkan tahun');
            $table->timestamps();

            $table->unique(['nomor_urut', 'tahun_berlaku'], 'idx_indikator_unik_per_tahun');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indikators');
    }
};
