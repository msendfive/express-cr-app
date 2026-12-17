<?php

namespace App\Support;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Katalog hak akses: satu-satunya daftar izin aplikasi.
 * Dipakai seeder, migration, layar Grup & Hak Akses, dan penjaga di RoleController.
 * Menambah izin baru = tambah di CATALOG, lalu buat migration yang memanggil install().
 */
final class Permissions
{
    /** modul => [label, [aksi => [label, keterangan]]] — urutan di sini = urutan tampil. */
    public const CATALOG = [
        'dashboard' => ['Dashboard', [
            'view' => ['Lihat', 'Membuka halaman Dashboard'],
        ]],
        'shipments' => ['Pengiriman Barang', [
            'view' => ['Lihat', 'Melihat daftar dan detail pengiriman'],
            'create' => ['Tambah', 'Membuat pengiriman baru'],
            'update' => ['Ubah', 'Mengubah pengiriman yang belum dikonfirmasi'],
            'delete' => ['Hapus', 'Menghapus pengiriman yang belum dikonfirmasi'],
            'print' => ['Cetak', 'Mencetak formulir, label, dan amplop'],
            'export' => ['Ekspor', 'Mengunduh daftar pengiriman ke Excel/PDF'],
        ]],
        'invoices' => ['Konfirmasi Tagihan', [
            'view' => ['Lihat', 'Melihat hasil konfirmasi tagihan'],
            'create' => ['Tambah', 'Memindai resi dan memposting konfirmasi'],
            'delete' => ['Batalkan', 'Membatalkan konfirmasi (kiriman dibuka kembali)'],
            'export' => ['Ekspor', 'Mengunduh rekap konfirmasi ke Excel/PDF'],
        ]],
        'expeditions' => ['Ekspedisi', self::CRUD],
        'currencies' => ['Mata Uang', self::CRUD + [
            'refresh' => ['Perbarui Kurs', 'Menarik kurs BI dan kurs pajak sekarang'],
        ]],
        'senders' => ['Pengirim', self::CRUD],
        'contacts' => ['Kontak', self::CRUD],
        'templates' => ['Template Cetak', [
            'view' => ['Lihat', 'Membuka dan melihat pratinjau template cetak'],
            'manage' => ['Atur', 'Mengubah atau mengembalikan template ke bawaan'],
        ]],
        'company' => ['Perusahaan', [
            'manage' => ['Kelola', 'Mengelola daftar perusahaan (induk dan anak), profil, dan logo'],
        ]],
        'settings' => ['Pengaturan Umum', [
            'manage' => ['Kelola', 'Mengubah kode asal dan ukuran kertas bawaan'],
        ]],
        'users' => ['Pengguna', [
            'view' => ['Lihat', 'Melihat daftar dan detail pengguna'],
            'create' => ['Tambah', 'Membuat akun pengguna'],
            'update' => ['Ubah', 'Mengubah akun, password, status aktif, dan grup'],
            'delete' => ['Hapus', 'Menghapus akun pengguna yang belum tercatat di transaksi'],
        ]],
        'roles' => ['Grup & Hak Akses', [
            'view' => ['Lihat', 'Melihat grup dan hak aksesnya'],
            'create' => ['Tambah', 'Membuat grup baru'],
            'update' => ['Ubah', 'Mengubah hak akses grup'],
            'delete' => ['Hapus', 'Menghapus grup yang tidak dipakai'],
        ]],
        'logs' => ['Log Aktivitas', [
            'view' => ['Lihat', 'Membuka log aktivitas'],
        ]],
    ];

    private const CRUD = [
        'view' => ['Lihat', 'Melihat daftar dan detail'],
        'create' => ['Tambah', 'Menambah data baru'],
        'update' => ['Ubah', 'Mengubah data'],
        'delete' => ['Hapus', 'Menghapus data'],
    ];

    /** Hak akses awal grup EKS (staf ekspedisi); bisa diubah kapan saja di Grup & Hak Akses. */
    public const EKS_DEFAULT = [
        'dashboard.view',
        'shipments.view', 'shipments.create', 'shipments.update', 'shipments.delete', 'shipments.print', 'shipments.export',
        'invoices.view', 'invoices.create', 'invoices.delete', 'invoices.export',
        'contacts.view', 'contacts.create', 'contacts.update',
        'senders.view', 'expeditions.view', 'currencies.view',
        'templates.view', 'templates.manage',
    ];

    /** @return string[] semua nama izin, mis. "shipments.print" */
    public static function names(): array
    {
        $out = [];
        foreach (self::CATALOG as $module => [, $actions]) {
            foreach (array_keys($actions) as $action) {
                $out[] = "$module.$action";
            }
        }

        return $out;
    }

    /**
     * Katalog siap tampil: modul => ['label' => ..., 'actions' => [aksi => ['name','label','hint']]].
     * Dengan $only, hanya izin yang namanya ada di daftar itu (mis. milik satu grup).
     */
    public static function grouped(?array $only = null): array
    {
        $out = [];
        foreach (self::CATALOG as $module => [$label, $actions]) {
            $rows = [];
            foreach ($actions as $action => [$actLabel, $hint]) {
                $name = "$module.$action";
                if ($only === null || in_array($name, $only, true)) {
                    $rows[$action] = ['name' => $name, 'label' => $actLabel, 'hint' => $hint];
                }
            }
            if ($rows) {
                $out[$module] = ['label' => $label, 'actions' => $rows];
            }
        }

        return $out;
    }

    /**
     * Buang nama yang tidak dikenal dan lengkapi izin "Lihat" modulnya: aksi lain tanpa
     * "Lihat" tidak berguna (setelah menyimpan, pengguna dialihkan ke halaman daftar).
     *
     * @param  string[]  $requested
     * @return string[]
     */
    public static function normalize(array $requested): array
    {
        $known = array_flip(self::names());
        $set = array_flip(array_filter($requested, fn ($n) => is_string($n) && isset($known[$n])));

        foreach (self::CATALOG as $module => [, $actions]) {
            if (! isset($actions['view'])) {
                continue;
            }
            foreach (array_keys($actions) as $action) {
                if ($action !== 'view' && isset($set["$module.$action"])) {
                    $set["$module.view"] = true;
                    break;
                }
            }
        }

        $names = array_keys($set);
        sort($names);

        return $names;
    }

    /** Buat semua izin di database (aman dijalankan berulang). */
    public static function install(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::names() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
