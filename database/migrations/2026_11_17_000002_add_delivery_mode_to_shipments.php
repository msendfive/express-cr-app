<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Antar langsung (travel): perusahaan sendiri yang mengantar, jadi tanpa ekspedisi dan tanpa resi.
 * Dicatat sebagai pengiriman biasa; kiriman lama otomatis bercara kirim "expedition".
 * unique(expedition_id, tracking_no) tetap aman: nilai NULL tidak dianggap kembar.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $t) {
            $t->string('delivery_mode', 20)->default('expedition');
        });

        Schema::table('shipments', function (Blueprint $t) {
            $t->unsignedBigInteger('expedition_id')->nullable()->change();
            $t->string('tracking_no', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('shipments')->whereNull('expedition_id')->orWhereNull('tracking_no')->exists()) {
            throw new RuntimeException('Masih ada kiriman antar langsung (tanpa ekspedisi/resi). Hapus atau ubah dulu sebelum rollback.');
        }

        Schema::table('shipments', function (Blueprint $t) {
            $t->unsignedBigInteger('expedition_id')->nullable(false)->change();
            $t->string('tracking_no', 50)->nullable(false)->change();
        });

        Schema::table('shipments', function (Blueprint $t) {
            $t->dropColumn('delivery_mode');
        });
    }
};
