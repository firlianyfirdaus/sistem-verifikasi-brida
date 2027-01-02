<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Token API baca-saja untuk sistem mitra (SRS UC-13). Token hanya disimpan sebagai hash SHA-256;
 * teks token ditampilkan sekali saat diterbitkan admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->comment('Nama sistem pemakai, mis. SIGAP Inovasi');
            $table->string('token_hash', 64)->unique();
            $table->string('awalan', 12)->comment('Beberapa karakter awal token untuk dikenali admin');
            $table->string('cakupan', 20)->default('baca');
            $table->timestamp('berlaku_sampai')->nullable();
            $table->timestamp('dicabut_pada')->nullable();
            $table->timestamp('terakhir_dipakai')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
    }
};
