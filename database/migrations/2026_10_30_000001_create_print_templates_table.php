<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Satu template per ekspedisi per jenis dokumen (form / label / envelope).
        // Semua ukuran dalam milimeter.
        Schema::create('print_templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('expedition_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10);
            $t->string('paper', 10)->default('A4');
            $t->string('orientation', 10)->default('portrait');
            $t->decimal('width_mm', 6, 1)->nullable();
            $t->decimal('height_mm', 6, 1)->nullable();
            $t->decimal('offset_x', 5, 1)->default(0);
            $t->decimal('offset_y', 5, 1)->default(0);
            $t->boolean('with_captions')->default(false);
            $t->json('fields')->nullable();
            $t->timestamps();
            $t->unique(['expedition_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_templates');
    }
};
