<?php

use App\Models\PrintTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Template Cetak:
 * 1. expedition_id boleh NULL = template default untuk semua ekspedisi (satu per jenis dokumen).
 *    Postgres dan SQLite sama-sama mengizinkan banyak NULL di unique biasa, jadi default dijaga
 *    dengan indeks unik parsial.
 * 2. Isian yang dulu digabung (kontak+telp, jenis+keterangan barang, alamat+kota perusahaan) dipisah.
 *    Template yang sudah tersimpan dikonversi agar letak cetaknya tidak bergeser.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('print_templates', function (Blueprint $t) {
            $t->unsignedBigInteger('expedition_id')->nullable()->change();
        });

        DB::statement('create unique index print_templates_default_type_unique on print_templates (type) where expedition_id is null');

        foreach (DB::table('print_templates')->get(['id', 'fields']) as $row) {
            $fields = $row->fields ? json_decode($row->fields, true) : null;
            if (! is_array($fields)) {
                continue;
            }

            DB::table('print_templates')->where('id', $row->id)->update([
                'fields' => json_encode(PrintTemplate::upgradeLegacyFields($fields)),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('print_templates')->whereNull('expedition_id')->delete();
        DB::statement('drop index if exists print_templates_default_type_unique');

        Schema::table('print_templates', function (Blueprint $t) {
            $t->unsignedBigInteger('expedition_id')->nullable(false)->change();
        });
    }
};
