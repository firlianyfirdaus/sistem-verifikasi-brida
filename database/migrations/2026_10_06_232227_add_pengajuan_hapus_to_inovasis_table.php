<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inovasis', function (Blueprint $table) {
            $table->string('status_pengajuan_hapus')->nullable()->comment('menunggu, ditolak');
            $table->text('alasan_pengajuan_hapus')->nullable();
            $table->text('pesan_penolakan_hapus')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inovasis', function (Blueprint $table) {
            $table->dropColumn(['status_pengajuan_hapus', 'alasan_pengajuan_hapus', 'pesan_penolakan_hapus']);
        });
    }
};
