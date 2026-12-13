<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hasil screening otomatis SATU klaim indikator (SRS Tabel 17, dinilai per klaim).
 *
 * Penilaian dilakukan pada tingkat klaim karena beberapa indikator butuh gabungan
 * beberapa berkas (Anggaran T-0/T-1/T-2, Replikasi per daerah, Bimtek per kegiatan).
 * Setiap percobaan menulis baris baru; yang tampil adalah baris terbaru.
 * Hasil ini HANYA untuk verifikator/admin, tidak pernah ditampilkan ke inovator.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hasil_screenings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_klaim')->constrained('klaim_indikators')->cascadeOnDelete();

            $table->unsignedTinyInteger('bintang_klaim')->nullable();
            $table->unsignedTinyInteger('bintang_sistem')->nullable();
            $table->decimal('poin_klaim', 5, 2)->nullable()->comment('bintang_klaim x bobot');
            $table->decimal('poin_sistem', 5, 2)->nullable()->comment('bintang_sistem x bobot');

            // cocok | tidak_cocok | tidak_sesuai | tidak_sesuai_ketentuan | perlu_tinjau_manual
            $table->string('status_screening', 30);
            $table->text('alasan')->nullable();
            // [{id_dokumen, nama_berkas, halaman, teks, fakta}]
            $table->json('kutipan')->nullable();
            // [{kode, label, hasil: lulus|gagal|tidak_dapat_diperiksa, catatan}]
            $table->json('aturan')->nullable();
            // Ringkasan fakta gabungan yang dipakai aturan (mis. jumlah_orang, tahun_anggaran)
            $table->json('fakta_gabungan')->nullable();

            $table->unsignedSmallInteger('jumlah_dokumen')->default(0);
            $table->unsignedSmallInteger('dokumen_gagal')->default(0);
            $table->string('versi_aturan', 20)->default('IID-2026');
            $table->string('versi_model', 60)->nullable();
            $table->unsignedInteger('waktu_proses_ms')->nullable();
            $table->timestamps();

            $table->index(['id_klaim', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_screenings');
    }
};
