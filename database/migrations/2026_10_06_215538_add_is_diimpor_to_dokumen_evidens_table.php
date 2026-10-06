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
        Schema::table('dokumen_evidens', function (Blueprint $table) {
            if (!Schema::hasColumn('dokumen_evidens', 'id_impor_baris')) {
                $table->foreignId('id_impor_baris')->nullable()->constrained('impor_barises')->nullOnDelete();
            }
            if (!Schema::hasColumn('dokumen_evidens', 'is_diimpor')) {
                $table->boolean('is_diimpor')->default(false);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dokumen_evidens', function (Blueprint $table) {
            if (Schema::hasColumn('dokumen_evidens', 'id_impor_baris')) {
                $table->dropConstrainedForeignId('id_impor_baris');
            }
            if (Schema::hasColumn('dokumen_evidens', 'is_diimpor')) {
                $table->dropColumn('is_diimpor');
            }
        });
    }
};
