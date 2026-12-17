<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\{DB, Schema};
use Spatie\Permission\PermissionRegistrar;

/**
 * Laporan sudah digabung ke halaman daftar; ekspor mengikuti izin `shipments.view` / `invoices.view`.
 * Izin `reports.view` tidak dipakai lagi, jadi dihapus (relasi grup/pengguna ikut terhapus lewat FK cascade).
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = config('permission.table_names.permissions', 'permissions');

        if (Schema::hasTable($table)) {
            DB::table($table)->where('name', 'reports.view')->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        // Sengaja kosong: izin lama tidak dipulihkan.
    }
};
