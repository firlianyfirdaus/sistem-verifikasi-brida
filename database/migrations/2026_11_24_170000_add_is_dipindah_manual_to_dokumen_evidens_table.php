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
            if (!Schema::hasColumn('dokumen_evidens', 'is_dipindah_manual')) {
                $table->boolean('is_dipindah_manual')->default(false)->after('slot');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dokumen_evidens', function (Blueprint $table) {
            if (Schema::hasColumn('dokumen_evidens', 'is_dipindah_manual')) {
                $table->dropColumn('is_dipindah_manual');
            }
        });
    }
};
