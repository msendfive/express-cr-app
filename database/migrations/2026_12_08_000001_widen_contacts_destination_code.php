<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Data kontak lama punya kode tujuan sampai 20 karakter. Skrip migrasi-masters-pg-v1.sql sudah
        // melebarkan kolom di database yang dimigrasi; migration ini menyamakan skema untuk database baru.
        Schema::table('contacts', function (Blueprint $t) {
            $t->string('destination_code', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Sengaja tidak dipersempit kembali ke 10: bisa memotong atau menolak data yang sudah ada.
    }
};
