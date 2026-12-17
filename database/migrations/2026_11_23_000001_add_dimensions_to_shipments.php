<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dimensi barang (panjang, lebar, tinggi dalam cm) per pengiriman. Boleh kosong; kiriman lama tidak berubah.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $t) {
            $t->decimal('length_cm', 8, 2)->nullable()->after('weight_kg');
            $t->decimal('width_cm', 8, 2)->nullable()->after('length_cm');
            $t->decimal('height_cm', 8, 2)->nullable()->after('width_cm');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $t) {
            $t->dropColumn(['length_cm', 'width_cm', 'height_cm']);
        });
    }
};
