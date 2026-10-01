<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // LOG_AUDIT: append-only, TIDAK ADA update/delete pada tabel ini
        Schema::create('log_audits', function (Blueprint $table) {
            $table->id();
            $table->string('entitas')->comment('Nama model/tabel yang diaksi, e.g. DokumenEviden, User');
            $table->unsignedBigInteger('id_entitas')->comment('ID record yang diaksi');
            $table->foreignId('id_aktor')->nullable()->constrained('users')->nullOnDelete()
                  ->comment('User yang melakukan aksi, null = sistem');
            $table->string('aksi')->comment('login, ubah_profil, unggah_dokumen, unggah_ulang, dll');
            $table->string('status_sebelum')->nullable();
            $table->string('status_sesudah')->nullable();
            $table->timestamp('waktu')->useCurrent();
            $table->json('metadata')->nullable()->comment('Data tambahan: IP, user-agent, nama berkas, dll');
            // Tidak ada timestamps() — append-only, tidak boleh diubah
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_audits');
    }
};
