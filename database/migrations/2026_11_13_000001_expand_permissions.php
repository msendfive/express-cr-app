<?php

use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\{Permission, Role};
use Spatie\Permission\PermissionRegistrar;

/**
 * Hak akses lebih rinci. Siapa pun yang tadinya bisa melakukan sesuatu tetap bisa:
 *  - users.manage     -> users.view/create/update + roles.view/create/update/delete
 *  - settings.manage  -> + company.manage, templates.view, templates.manage
 *  - shipments.view   -> + shipments.export   (ekspor dulu mengikuti "Lihat")
 *  - invoices.view    -> + invoices.export
 *  - currencies.update-> + currencies.refresh
 * Tambahan baru: grup EKS mendapat templates.view + templates.manage (bisa dicabut di Grup & Hak Akses).
 * Izin users.manage dihapus karena sudah tidak dipakai.
 */
return new class extends Migration
{
    private const CARRY = [
        'users.manage' => ['users.view', 'users.create', 'users.update', 'roles.view', 'roles.create', 'roles.update', 'roles.delete'],
        'settings.manage' => ['company.manage', 'templates.view', 'templates.manage'],
        'shipments.view' => ['shipments.export'],
        'invoices.view' => ['invoices.export'],
        'currencies.update' => ['currencies.refresh'],
    ];

    public function up(): void
    {
        Permissions::install();

        foreach (self::CARRY as $old => $new) {
            $perm = Permission::where('name', $old)->where('guard_name', 'web')->first();
            if (! $perm) {
                continue;
            }
            foreach ($perm->roles as $role) {
                $role->givePermissionTo($new);
            }
            foreach ($perm->users as $user) {
                $user->givePermissionTo($new);
            }
        }

        Role::where('name', 'EKS')->where('guard_name', 'web')->first()
            ?->givePermissionTo(['templates.view', 'templates.manage']);

        Role::where('name', 'ADM')->where('guard_name', 'web')->first()
            ?->syncPermissions(Permission::all());

        // Cabut izin lama yang sudah digantikan (relasi grup/pengguna ikut terhapus lewat FK cascade).
        Permission::where('name', 'users.manage')->where('guard_name', 'web')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Sengaja kosong: pemetaan izin lama tidak dipulihkan.
    }
};
