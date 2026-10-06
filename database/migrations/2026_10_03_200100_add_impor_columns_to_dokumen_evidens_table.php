<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dokumen_evidens', function (Blueprint $table) {
            $table->string('sumber_eviden', 30)->default('unggah_manual')->after('keterangan');
            $table->text('url_sumber')->nullable()->after('sumber_eviden');
            $table->foreignId('id_impor')->nullable()->after('url_sumber')
                ->constrained('impor_laporans')->nullOnDelete();
            $table->foreignId('id_impor_baris')->nullable()->after('id_impor')
                ->constrained('impor_baris')->nullOnDelete();
            $table->boolean('is_diimpor')->default(false)->after('id_impor_baris');
            $table->string('tahun_diklaim', 10)->nullable()->after('is_diimpor')
                ->comment('Tahun tersirat di label bukti (mis. "tahun 2025"); dibandingkan dengan isi pada tahap AI');
        });
    }

    public function down(): void
    {
        Schema::table('dokumen_evidens', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_impor_baris');
            $table->dropConstrainedForeignId('id_impor');
            $table->dropColumn(['sumber_eviden', 'url_sumber', 'is_diimpor', 'tahun_diklaim']);
        });
    }
};
