<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Kurs per 1 satuan butuh lebih dari 2 desimal (mis. Yen = kurs per 100 dibagi 100).
        Schema::table('currencies', function (Blueprint $t) {
            $t->decimal('bank_rate', 18, 4)->default(0)->change();
            $t->decimal('tax_rate', 18, 4)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('currencies', function (Blueprint $t) {
            $t->decimal('bank_rate', 18, 2)->default(0)->change();
            $t->decimal('tax_rate', 18, 2)->default(0)->change();
        });
    }
};
