<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('klaim_indikators', function (Blueprint $table) {
            if (!Schema::hasColumn('klaim_indikators', 'id_indikator')) {
                $table->foreignId('id_indikator')->nullable()->after('id_inovasi');
            }
            $table->unsignedBigInteger('id_parameter')->nullable()->change();
        });

        DB::statement('UPDATE klaim_indikators SET id_indikator = (SELECT id_indikator FROM parameters WHERE parameters.id = klaim_indikators.id_parameter) WHERE id_indikator IS NULL AND id_parameter IS NOT NULL');
    }

    public function down(): void
    {
        Schema::table('klaim_indikators', function (Blueprint $table) {
            if (Schema::hasColumn('klaim_indikators', 'id_indikator')) {
                $table->dropColumn('id_indikator');
            }
        });
    }
};
