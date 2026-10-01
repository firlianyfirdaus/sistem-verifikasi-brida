<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // id_opd nullable (admin mungkin tidak terikat OPD)
            $table->foreignId('id_opd')->nullable()->after('email')->constrained('opds')->nullOnDelete();
            // status_aktif: true = aktif, false = dinonaktifkan admin
            $table->boolean('status_aktif')->default(true)->after('id_opd');
            // URL foto profil
            $table->string('foto_profil')->nullable()->after('status_aktif');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['id_opd']);
            $table->dropColumn(['id_opd', 'status_aktif', 'foto_profil']);
        });
    }
};
