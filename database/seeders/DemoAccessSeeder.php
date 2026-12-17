<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Grup & Hak Akses dan Pengguna contoh.
 *
 *   ADMIN (grup ADM)  semua hak                       — dibuat CoreSeeder
 *   EKS1  (grup EKS)  staf ekspedisi                  — transaksi + template cetak
 *   FIN1  (grup FIN)  keuangan                        — konfirmasi tagihan + kurs
 *   PRN1  (grup PRN)  operator cetak                  — hanya LIHAT Template Cetak (tombol simpan tidak muncul)
 *   OLD1  (tanpa grup) akun nonaktif                  — tidak bisa login
 *   Grup AUDIT sengaja tanpa anggota: bisa dicoba untuk fitur hapus grup.
 */
class DemoAccessSeeder extends Seeder
{
    /** grup => izin. Hanya diisi saat grup baru dibuat, supaya pengaturan manual tidak tertimpa. */
    private const ROLES = [
        'FIN' => [
            'dashboard.view', 'logs.view',
            'shipments.view', 'shipments.export',
            'invoices.view', 'invoices.create', 'invoices.delete', 'invoices.export',
            'expeditions.view', 'currencies.view', 'currencies.update', 'currencies.refresh',
        ],
        'PRN' => ['dashboard.view', 'shipments.view', 'shipments.print', 'templates.view'],
        'AUDIT' => ['dashboard.view', 'logs.view', 'shipments.view', 'shipments.export', 'invoices.view', 'invoices.export'],
    ];

    public function run(): void
    {
        foreach (self::ROLES as $name => $permissions) {
            $role = Role::findOrCreate($name, 'web');

            if ($role->wasRecentlyCreated) {
                $role->syncPermissions(Permissions::normalize($permissions));
            }
        }

        // username => [nama, e-mail, grup (null = tanpa grup), login terakhir, aktif]
        $users = [
            'EKS1' => ['Rudi Hartono', 'rudi@gajahangkasa.example', 'EKS', now()->subHours(3), true],
            'FIN1' => ['Sari Keuangan', 'sari@gajahangkasa.example', 'FIN', now()->subDays(2), true],
            'PRN1' => ['Dina Operator Cetak', 'dina@gajahangkasa.example', 'PRN', now()->subDay(), true],
            'OLD1' => ['Mantan Karyawan', null, null, now()->subDays(90), false],
        ];

        foreach ($users as $username => [$name, $email, $role, $lastLogin, $active]) {
            $user = User::firstOrCreate(['username' => $username], [
                'name' => $name, 'email' => $email, 'password' => 'password',
                'is_active' => $active, 'last_login_at' => $lastLogin,
            ]);

            // Satu pengguna hanya satu grup; hanya diatur saat akun baru dibuat.
            if ($user->wasRecentlyCreated && $role) {
                $user->syncRoles([$role]);
            }
        }
    }
}
