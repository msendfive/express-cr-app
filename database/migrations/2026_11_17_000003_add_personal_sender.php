<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengirim pribadi: orang perseorangan tanpa perusahaan. Membawa alamat/telepon sendiri
 * (dipakai sebagai kop cetak). Pengirim lama otomatis bukan pribadi; company_id sudah nullable.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('senders', function (Blueprint $t) {
            $t->boolean('is_personal')->default(false);
            $t->string('address', 255)->nullable();
            $t->string('city', 100)->nullable();
            $t->string('phone', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('senders', function (Blueprint $t) {
            $t->dropColumn(['is_personal', 'address', 'city', 'phone']);
        });
    }
};
