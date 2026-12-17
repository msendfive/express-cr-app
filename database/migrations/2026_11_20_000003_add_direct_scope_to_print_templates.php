<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Template khusus kiriman Antar Langsung (tanpa ekspedisi).
 * Barisnya expedition_id NULL + for_direct = true; template default tetap expedition_id NULL + for_direct = false.
 * Indeks unik parsial untuk default diperluas agar default dan Antar Langsung bisa hidup berdampingan per jenis dokumen.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('print_templates', function (Blueprint $t) {
            $t->boolean('for_direct')->default(false)->after('expedition_id');
        });

        DB::statement('drop index if exists print_templates_default_type_unique');
        DB::statement('create unique index print_templates_default_type_unique on print_templates (type, for_direct) where expedition_id is null');
    }

    public function down(): void
    {
        DB::table('print_templates')->where('for_direct', true)->delete();
        DB::statement('drop index if exists print_templates_default_type_unique');
        DB::statement('create unique index print_templates_default_type_unique on print_templates (type) where expedition_id is null');

        Schema::table('print_templates', function (Blueprint $t) {
            $t->dropColumn('for_direct');
        });
    }
};
