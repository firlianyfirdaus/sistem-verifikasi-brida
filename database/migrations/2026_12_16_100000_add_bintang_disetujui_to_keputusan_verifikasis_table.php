<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bintang yang disetujui verifikator (boleh lebih rendah dari klaim inovator).
     * Klaim inovator (klaim_indikators.id_parameter) tidak diubah; poin akhir memakai kolom ini.
     */
    public function up(): void
    {
        Schema::table('keputusan_verifikasis', function (Blueprint $table) {
            $table->unsignedTinyInteger('bintang_disetujui')->nullable()->after('keputusan');
            $table->foreignId('id_parameter_disetujui')->nullable()->after('bintang_disetujui')
                ->constrained('parameters')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('keputusan_verifikasis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_parameter_disetujui');
            $table->dropColumn('bintang_disetujui');
        });
    }
};
