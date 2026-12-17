<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Gambar latar (pindaian formulir/resi) untuk membantu mengatur posisi isian. Hanya tampil di pratinjau editor, tidak dicetak.
        Schema::table('print_templates', function (Blueprint $t) {
            $t->string('background_path')->nullable()->after('fields');
        });
    }

    public function down(): void
    {
        Schema::table('print_templates', function (Blueprint $t) {
            $t->dropColumn('background_path');
        });
    }
};
