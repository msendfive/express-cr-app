<?php
// Simpan sebagai: database/migrations/2026_11_24_000001_add_users_delete_permission.php  (buang "-v9" dari nama file)

use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\{Permission, Role};
use Spatie\Permission\PermissionRegistrar;

/**
 * Izin baru users.delete ("Hapus" di modul Pengguna).
 * Yang langsung memegangnya hanya grup ADM; grup lain bisa diberi lewat Grup & Hak Akses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Permissions::install();

        Role::where('name', 'ADM')->where('guard_name', 'web')->first()
            ?->syncPermissions(Permission::all());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Sengaja kosong, mengikuti migrasi izin sebelumnya.
    }
};
