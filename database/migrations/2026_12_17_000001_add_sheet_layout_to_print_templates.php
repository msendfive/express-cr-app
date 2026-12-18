<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Susunan lembar label: beberapa label dalam satu lembar/baris (mis. kertas label 2 kolom).
 * width_mm/height_mm template tetap = ukuran SATU label. Nilai bawaan (1 kolom × 1 baris) = perilaku lama.
 * Hanya dipakai jenis "label"; jenis lain selalu 1 × 1.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('print_templates', function (Blueprint $t) {
            $t->unsignedSmallInteger('sheet_cols')->default(1);
            $t->unsignedSmallInteger('sheet_rows')->default(1);
            $t->decimal('gap_x', 6, 1)->default(0);
            $t->decimal('gap_y', 6, 1)->default(0);
            $t->decimal('margin_left', 6, 1)->default(0);
            $t->decimal('margin_top', 6, 1)->default(0);
            $t->string('sheet_page', 10)->default('auto'); // auto = ukuran halaman mengikuti susunan; A4 = lembar A4 potret
        });
    }

    public function down(): void
    {
        Schema::table('print_templates', function (Blueprint $t) {
            $t->dropColumn(['sheet_cols', 'sheet_rows', 'gap_x', 'gap_y', 'margin_left', 'margin_top', 'sheet_page']);
        });
    }
};
