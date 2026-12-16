<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Berkas gabungan: satu berkas eviden boleh memuat bukti untuk beberapa slot sekaligus
 * (mis. satu PDF berisi buku tamu, nomor hotline, dan tangkapan layar media sosial).
 * Kolom "slot" tetap slot utama; "slot_tambahan" = daftar kode slot lain yang juga dimuat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dokumen_evidens', function (Blueprint $table) {
            if (! Schema::hasColumn('dokumen_evidens', 'slot_tambahan')) {
                $table->json('slot_tambahan')->nullable()->after('slot');
            }
        });
    }

    public function down(): void
    {
        Schema::table('dokumen_evidens', function (Blueprint $table) {
            if (Schema::hasColumn('dokumen_evidens', 'slot_tambahan')) {
                $table->dropColumn('slot_tambahan');
            }
        });
    }
};
