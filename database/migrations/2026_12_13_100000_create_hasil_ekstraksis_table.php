<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hasil ekstraksi isi SATU dokumen eviden (SRS Tabel 16, diperluas).
 *
 * Satu dokumen boleh punya beberapa baris (setiap percobaan screening menulis
 * baris baru); yang dipakai adalah baris terbaru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hasil_ekstraksis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_dokumen')->constrained('dokumen_evidens')->cascadeOnDelete();

            // Jalur ekstraksi: teks_pdf (lapisan teks, disamarkan) | berkas_utuh (gambar/PDF pindai dikirim utuh) | tidak_diproses
            $table->string('jalur', 20);
            $table->unsignedSmallInteger('jumlah_halaman')->nullable();
            $table->unsignedSmallInteger('halaman_berteks')->nullable()->comment('Halaman dengan lapisan teks yang layak');
            $table->boolean('terpindai')->default(false)->comment('PDF hasil pindai tanpa lapisan teks');
            $table->decimal('skor_kualitas', 4, 3)->nullable()->comment('0-1; ikut menurunkan keyakinan (SRS UC-02)');

            // Teks per halaman SETELAH penyamaran: [{halaman, teks}]
            $table->json('halaman_teks')->nullable();
            // Ringkasan tabel: [{halaman_awal, halaman_akhir, baris_terisi, kolom: []}]
            $table->json('tabel')->nullable();
            // Jumlah data pribadi yang disamarkan: {nik, nip, telp, email}
            $table->json('tersamar')->nullable();
            // Halaman yang dikirim ke Gemini (retrieval untuk dokumen panjang)
            $table->json('halaman_terpilih')->nullable();

            // Keluaran Gemini (fakta + kutipan), sudah lolos validasi skema
            $table->json('fakta')->nullable();
            $table->string('versi_model', 60)->nullable();
            $table->string('versi_prompt', 30)->nullable();
            $table->boolean('dikirim_tanpa_samaran')->default(false)->comment('Jalur berkas_utuh: dicatat untuk UU PDP');
            $table->unsignedInteger('token_masuk')->nullable();
            $table->unsignedInteger('token_keluar')->nullable();

            // selesai | gagal_ekstraksi | gagal_ai | dilewati
            $table->string('status', 20);
            $table->text('galat')->nullable();
            $table->unsignedInteger('waktu_proses_ms')->nullable();
            $table->timestamps();

            $table->index(['id_dokumen', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_ekstraksis');
    }
};
