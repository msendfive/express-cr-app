<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Banyak perusahaan: tabel company_profiles kini berisi induk + anak perusahaan,
 * dan tiap Pengirim (orang/departemen) terhubung ke satu perusahaan.
 * Perusahaan sebuah kiriman = perusahaan milik Pengirimnya (tidak ada kolom baru di shipments).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('company_profiles', function (Blueprint $t) {
            $t->boolean('is_parent')->default(false);
            $t->boolean('is_active')->default(true);
            $t->string('origin_code', 10)->nullable();
        });

        Schema::table('senders', function (Blueprint $t) {
            $t->foreignId('company_id')->nullable()->constrained('company_profiles')->restrictOnDelete();
        });

        // Data lama: perusahaan yang sudah ada menjadi induk, kode asal global ikut ke induk,
        // dan semua Pengirim lama diarahkan ke induk itu.
        $induk = DB::table('company_profiles')->orderBy('id')->first();

        if (! $induk && DB::table('senders')->exists()) {
            $id = DB::table('company_profiles')->insertGetId([
                'name' => 'Nama Perusahaan', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $induk = DB::table('company_profiles')->where('id', $id)->first();
        }

        if ($induk) {
            $origin = DB::table('settings')->where('key', 'origin_code')->value('value');

            DB::table('company_profiles')->where('id', $induk->id)->update([
                'is_parent' => true,
                'origin_code' => $origin ?: null,
            ]);
            DB::table('senders')->whereNull('company_id')->update(['company_id' => $induk->id]);
        }
    }

    public function down(): void
    {
        Schema::table('senders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('company_id');
        });

        Schema::table('company_profiles', function (Blueprint $t) {
            $t->dropColumn(['is_parent', 'is_active', 'origin_code']);
        });
    }
};
