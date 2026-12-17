# Web Express — Pengiriman & Konfirmasi Tagihan

## Tujuan
Aplikasi web internal: catat pengiriman barang via ekspedisi, cetak dokumen (formulir/label/amplop),
konfirmasi tagihan ekspedisi, master data, pengguna/grup hak akses, multi-perusahaan.

## Stack
- Laravel (PHP) + Blade, SQLite (`database/database.sqlite`), Spatie Permission, Pest (tes)
- Front-end: `public/css/express.css` (CSS murni), `public/js/table-sort.js`; Vite ^8 + Tailwind ^4 hanya untuk build dasar
- composer.json/vendor/package.json tidak ada di zip ini → versi persisnya belum diketahui

## Struktur penting
- `app/Http/Controllers/{Admin,Master}/`, `InvoiceConfirmationController`, `ShipmentController`
- `resources/views/<modul>/index.blade.php`; komponen di `resources/views/components/`
- `app/Support/Permissions.php` (katalog izin), `database/seeders/` (Core = wajib, Demo = hanya local)
- `tests/Feature/` (Pest)

## Perintah (standar Laravel)
- Install: `composer install && npm install` · Migrasi+seed: `php artisan migrate --seed`
- Jalan: `php artisan serve` · Tes: `php artisan test` (atau `./vendor/bin/pest`)

## Konvensi
- Aksi baris tabel: link teks Detail/Lihat/Lacak/Ubah/Atur/Hapus di `.row-actions` → JS di layout jadikan ikon.
- Hapus lewat `<form>` + `@method('DELETE')` + `confirm()`. Izin lewat `@can('modul.aksi')`.
- Pencarian = server-side, GET `?q=` + `whereLike`, form `.toolbar` dengan tombol Cari (+ Reset bila terisi).

## Keputusan desain
- Pengiriman: dropdown "Cetak" (Formulir/Label/Amplop); Lihat, Lacak (ikon truk), Ubah, Hapus di luar dropdown.
- Grup & Hak Akses: card grid (`.role-grid`/`.role-card`), CSS murni.
- Hapus Pengguna (v9): izin `users.delete` (hanya grup ADM sejak awal; migrasi `2026_11_24_000001`). Ditolak bila akun sendiri, akun ADM oleh non-ADM, atau akun sudah tercatat di pengiriman (termasuk yang terhapus) / konfirmasi tagihan / riwayat cetak → pakai Nonaktifkan agar jejak audit utuh. Kolom created_by/updated_by lain `nullOnDelete`; log aktivitas lama tetap ada dengan pengguna "-". Tombol Hapus tersembunyi untuk akun sendiri.
- Pencarian ditambah di Konfirmasi Tagihan (No. Konfirmasi/ekspedisi/No. Resi/No. Transaksi/Penerima; ikut ekspor),
  Perusahaan (nama/kode/kota/kode asal), Grup (nama). Menu lain sudah punya: Pengiriman, Pengguna, Master, Log Aktivitas.
- Dimensi barang: kolom `length_cm/width_cm/height_cm` (decimal 8,2, nullable) di `shipments`; boleh kosong, bila diisi ketiganya wajib; dicetak sebagai satu isian `dimensions` ("P × L × T cm"), menyala bawaan hanya di Formulir (x15,y134).
- Berat di cetak selalu 2 desimal (`1,50`, `1.234,50`), hanya tampilan; di database tetap 3 desimal.
- Data lengkap penerima (kota, provinsi, kode pos, negara, fax) = isian `recipient_*` yang dibaca dari Kontak master (bukan salinan di pengiriman → ikut berubah bila master diubah); mati bawaan.
- Template Cetak & Pengaturan tidak diberi pencarian (bukan daftar data).
- Tanda tangan cetak: isian `user_name` (grup "Tanda tangan") di `PrintTemplate::FIELDS` = nama pengguna yang MENCETAK (`auth()->user()->name`, cadangan `username`), bukan pembuat pengiriman. Menyala bawaan hanya di Formulir (x130,y145); label/amplop dan template tersimpan lama = mati (ikut aturan isian baru), nyalakan lewat Template Cetak. Tanpa migrasi.

## Status
- Selesai: perbaikan tampilan (v1–v3), pencarian (v5), nama pengguna sebagai tanda tangan cetak (v6), dimensi barang + data penerima di cetak (v7), berat cetak 2 desimal (v8), hapus pengguna (v9).
- Belum: migrasi `2026_11_23_000001` belum dijalankan; tes (PrintTemplateTest, ShipmentDimensionsTest) belum dijalankan (tidak ada vendor/jaringan di sesi ini) — jalankan `php artisan test`. Migrasi `2026_11_24_000001` (izin users.delete) dan tests/Feature/UserDeleteTest.php juga belum dijalankan.

## Riwayat
- v1–v3: ikon aksi, dropdown Cetak, Lacak ikon, card grid Grup.
- v4: pencarian live (browser) untuk Grup & Perusahaan — digantikan v5 (basis zip lengkap).
- v5: basis zip lengkap; pencarian server-side di Konfirmasi Tagihan, Perusahaan, Grup; tests/Feature/SearchTest.php.
- v6: isian `user_name` (tanda tangan) di PrintTemplate; `values()` menerima `$userName`; ShipmentPrintController & PrintTemplateController mengirim nama pengguna; tes ditambah di PrintTemplateTest.
- v7: migrasi dimensi barang; Shipment::dimensionsLabel(); validasi + form + detail; isian cetak `dimensions` dan `recipient_city/province/postal_code/country/fax`; tests/Feature/ShipmentDimensionsTest.php.
- v8: `PrintTemplate::values()` memformat berat 2 desimal; tes ditambah di ShipmentDimensionsTest.
- v9: izin `users.delete` di Permissions::CATALOG + migrasi; UserController::destroy() (guardTarget menerima kata kerja); route users tanpa `except('destroy')`; tombol Hapus di users/index; tests/Feature/UserDeleteTest.php.
