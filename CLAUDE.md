# CLAUDE.md - Express Web (express-cr-app)

## Tujuan
Migrasi aplikasi desktop Express (pencatatan pengiriman ekspedisi + konfirmasi tagihan) ke web.
Dipakai staf marketing/admin; cetak ke formulir resi, label, dan amplop lewat browser (Chrome/Firefox).

## Stack
- Laravel 13, PHP 8.5, PostgreSQL 16, Blade, Pest, spatie/laravel-permission

## Struktur penting
- app/Models/PrintTemplate.php - tata letak cetak (isian dalam mm), susunan lembar label
- app/Http/Controllers/ShipmentPrintController.php - cetak satu dokumen + cetak label massal
- app/Http/Controllers/Admin/PrintTemplateController.php - editor Template Cetak
- resources/views/shipments/{print,print-labels,index}.blade.php
- resources/views/print-templates/index.blade.php - editor + pratinjau
- tests/Feature/ (Pest), tests/Support/Make.php (pembuat data uji)

## Perintah (standar Laravel; cek bila proyek punya skrip sendiri)
- Install: composer install
- Migrasi: php artisan migrate
- Tes: php artisan test (satu berkas: --filter=LabelSheetTest)

## Konvensi
- Teks UI dan pesan dalam bahasa Indonesia; ukuran cetak selalu mm
- Izin lewat Spatie: shipments.print, templates.view, templates.manage
- Satu isian cetak = satu data; template: ekspedisi > Antar Langsung > default > bawaan
- Migrasi bernama tanggal_urut; kolom baru wajib punya default agar perilaku lama tidak berubah

## Keputusan desain
- Label bersusunan: width_mm/height_mm template = ukuran SATU label; kolom/baris/jarak/margin
  ada di kolom baru print_templates (sheet_cols, sheet_rows, gap_x, gap_y, margin_left, margin_top, sheet_page).
  Default 1x1 = perilaku lama, jadi template lama tidak berubah.
- sheet_page "auto" (gulungan/continuous): tinggi halaman = margin atas + baris x (label + jarak),
  agar satu halaman = satu langkah umpan kertas; lebar = 2 x margin kiri + semua label + jarak.
  "A4": halaman 210 x 297; susunan yang melebihi A4 ditolak saat simpan.
- Cetak label massal (GET /shipments/print-labels?ids[]=&start=) memakai SATU template; pengiriman dengan
  template label berbeda ditolak (isi label harus pas dengan ukuran selnya). Maks. 100 label.
- start = sel awal di halaman pertama (memakai ulang lembar stiker yang sebagian terpakai).
- Pratinjau editor tetap menampilkan satu label, ditambah denah kotak bernomor untuk susunan lembar.
- Pilihan baris di Daftar Pengiriman hanya untuk halaman yang sedang tampil; urutan label = urutan tabel.

## Status terakhir
- Selesai (ditulis): susunan lembar label, cetak label terpilih + posisi mulai, tes LabelSheetTest
- Belum dijalankan: migrasi dan tes (lingkungan penulisan tanpa PHP 8.5/vendor) - jalankan lokal dulu
- Belum: uji di printer/kertas asli, offset kolom kanan terpisah, halaman kalibrasi, antrean label lintas halaman
- Catatan: gabungkan aturan checkpoint (checkpoints/, INDEX.md, CP-XXX) dari CLAUDE.md lama proyek ke sini

## Riwayat
- 2026-12-17 label-grid-v1: susunan lembar label (kolom/baris/jarak/margin/A4), cetak label terpilih, posisi mulai, tes
