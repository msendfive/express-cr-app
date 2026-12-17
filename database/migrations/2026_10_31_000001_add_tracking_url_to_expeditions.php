<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Templat URL halaman lacak resmi ekspedisi, mis. https://situs-ekspedisi/track?resi={resi}
        Schema::table('expeditions', function (Blueprint $t) {
            $t->string('tracking_url', 500)->nullable()->after('website');
        });
    }

    public function down(): void
    {
        Schema::table('expeditions', function (Blueprint $t) {
            $t->dropColumn('tracking_url');
        });
    }
};
