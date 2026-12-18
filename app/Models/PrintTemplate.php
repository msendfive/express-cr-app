<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrintTemplate extends Model
{
    public const TYPES = ['form' => 'Formulir', 'label' => 'Label', 'envelope' => 'Amplop'];

    /** Ukuran kertas dalam mm (lebar, tinggi) — null berarti ukuran bebas. */
    public const PAPERS = ['A4' => [210, 297], 'A5' => [148, 210], 'Letter' => [216, 279], 'Legal' => [216, 356], 'Custom' => null];

    /** Ukuran halaman untuk label bersusunan: mengikuti susunan (kertas gulungan / continuous) atau lembar A4 potret. */
    public const SHEET_PAGES = ['auto' => 'Mengikuti susunan (gulungan / continuous)', 'A4' => 'Lembar A4 potret'];

    /**
     * Semua isian yang bisa dicetak, urut sesuai tampilan editor: kunci => [kelompok, judul].
     * Satu isian = satu data (tidak ada yang digabung), tersedia untuk formulir, label, dan amplop.
     */
    public const FIELDS = [
        'recipient_name' => ['Penerima', 'Nama Penerima'],
        'recipient_address' => ['Penerima', 'Alamat Penerima'],
        'recipient_contact' => ['Penerima', 'Kontak Penerima'],
        'recipient_phone' => ['Penerima', 'Telp. Penerima'],
        'recipient_email' => ['Penerima', 'E-mail Penerima'],
        'recipient_city' => ['Penerima', 'Kota Penerima'],
        'recipient_province' => ['Penerima', 'Provinsi Penerima'],
        'recipient_postal_code' => ['Penerima', 'Kode Pos Penerima'],
        'recipient_country' => ['Penerima', 'Negara Penerima'],
        'recipient_fax' => ['Penerima', 'Fax Penerima'],
        'recipient_code' => ['Penerima', 'Kode Kontak'],
        'destination_code' => ['Penerima', 'Kode Tujuan'],
        'sender' => ['Pengirim', 'Pengirim'],
        'sender_code' => ['Pengirim', 'Kode Pengirim'],
        'company_name' => ['Pengirim', 'Perusahaan'],
        'company_address' => ['Pengirim', 'Alamat Perusahaan'],
        'company_city' => ['Pengirim', 'Kota Perusahaan'],
        'company_province' => ['Pengirim', 'Provinsi Perusahaan'],
        'company_postal_code' => ['Pengirim', 'Kode Pos Perusahaan'],
        'company_phone' => ['Pengirim', 'Telp. Perusahaan'],
        'company_email' => ['Pengirim', 'E-mail Perusahaan'],
        'origin' => ['Pengiriman', 'Asal'],
        'transaction_no' => ['Pengiriman', 'No. Transaksi'],
        'date' => ['Pengiriman', 'Tanggal'],
        'service_type' => ['Pengiriman', 'Jenis Layanan'],
        'expedition' => ['Pengiriman', 'Ekspedisi'],
        'tracking_no' => ['Pengiriman', 'No. Resi'],
        'payment' => ['Pengiriman', 'Cara Bayar'],
        'note' => ['Pengiriman', 'Catatan'],
        'item_type' => ['Barang', 'Jenis Barang'],
        'item_detail' => ['Barang', 'Keterangan Barang'],
        'quantity' => ['Barang', 'Jumlah'],
        'weight' => ['Barang', 'Berat (KG)'],
        'dimensions' => ['Barang', 'Dimensi (P × L × T)'],
        'user_name' => ['Tanda tangan', 'Nama Pengguna'],
        'heading_to' => ['Judul tetap', 'Judul "Kepada"'],
        'heading_from' => ['Judul tetap', 'Judul "Dari"'],
    ];

    /** Isian berupa teks tetap (bukan data pengiriman): tidak diberi judul isian. */
    public const STATIC_TEXT = ['heading_to' => 'KEPADA:', 'heading_from' => 'DARI:'];

    /** Kertas bawaan tiap jenis dokumen. Label bawaan 100 × 50 mm. */
    private const BASE = [
        'form' => ['paper' => 'A4', 'orientation' => 'portrait', 'width_mm' => null, 'height_mm' => null],
        'label' => ['paper' => 'Custom', 'orientation' => 'portrait', 'width_mm' => 100, 'height_mm' => 50],
        'envelope' => ['paper' => 'Custom', 'orientation' => 'portrait', 'width_mm' => 240, 'height_mm' => 110],
    ];

    /**
     * Isian yang menyala secara bawaan dan posisinya: kunci => [x mm, y mm, lebar mm, font pt, tebal].
     * Isian yang tidak tercantum di sini tetap tersedia, tetapi mati (lihat OFF_POSITION).
     */
    private const LAYOUT = [
        'form' => [
            'company_name' => [15, 12, 120, 14, true],
            'company_address' => [15, 19, 120, 9, false],
            'company_city' => [15, 24, 120, 9, false],
            'origin' => [15, 40, 80, 11, false],
            'transaction_no' => [100, 40, 90, 11, false],
            'date' => [100, 47, 90, 11, false],
            'expedition' => [15, 54, 80, 11, false],
            'tracking_no' => [100, 54, 90, 11, true],
            'sender' => [15, 61, 80, 11, false],
            'recipient_name' => [15, 75, 180, 12, true],
            'recipient_address' => [15, 82, 180, 11, false],
            'recipient_contact' => [15, 96, 90, 11, false],
            'recipient_phone' => [110, 96, 85, 11, false],
            'item_type' => [15, 110, 60, 11, false],
            'item_detail' => [80, 110, 115, 11, false],
            'quantity' => [15, 118, 40, 11, false],
            'weight' => [60, 118, 40, 11, false],
            'payment' => [120, 118, 70, 11, false],
            'note' => [15, 126, 180, 11, false],
            'dimensions' => [15, 134, 110, 11, false],
            // Tanda tangan: nama pengguna yang mencetak. Hanya menyala bawaan di formulir; atur posisinya di Template Cetak.
            'user_name' => [130, 145, 60, 11, false],
        ],
        // Label 100 × 50 mm: hanya Penerima dan Pengirim (lengkap) yang menyala.
        'label' => [
            'heading_to' => [4, 2.5, 40, 7, true],
            'recipient_name' => [4, 6.5, 92, 10, true],
            'recipient_address' => [4, 11.5, 92, 9, false],
            'recipient_contact' => [4, 24, 44, 9, false],
            'recipient_phone' => [50, 24, 46, 9, false],
            'heading_from' => [4, 29.5, 40, 7, true],
            'sender' => [4, 33, 92, 9, true],
            'company_name' => [4, 37, 92, 8, false],
            'company_address' => [4, 40.5, 92, 8, false],
            'company_city' => [4, 44, 50, 8, false],
            'company_phone' => [56, 44, 40, 8, false],
        ],
        'envelope' => [
            'company_name' => [10, 8, 90, 10, true],
            'company_address' => [10, 13, 90, 9, false],
            'company_city' => [10, 18, 90, 9, false],
            'company_phone' => [10, 23, 90, 9, false],
            'recipient_name' => [110, 45, 120, 14, true],
            'recipient_address' => [110, 53, 120, 12, false],
            'recipient_contact' => [110, 72, 120, 11, false],
            'recipient_phone' => [110, 78, 120, 11, false],
        ],
    ];

    /** Posisi awal isian yang mati: x, y, lebar, font, tebal. Atur sendiri bila dinyalakan. */
    private const OFF_POSITION = [5, 5, 60, 9, false];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'fields' => 'array', 'with_captions' => 'boolean', 'for_direct' => 'boolean',
            'offset_x' => 'float', 'offset_y' => 'float', 'width_mm' => 'float', 'height_mm' => 'float',
            'sheet_cols' => 'integer', 'sheet_rows' => 'integer',
            'gap_x' => 'float', 'gap_y' => 'float', 'margin_left' => 'float', 'margin_top' => 'float',
        ];
    }

    public function expedition()
    {
        return $this->belongsTo(Expedition::class);
    }

    /** Semua isian untuk jenis ini: kunci => [x, y, lebar, font, tebal, menyala]. */
    public static function layout(string $type): array
    {
        $out = [];
        foreach (array_keys(self::FIELDS) as $key) {
            $d = self::LAYOUT[$type][$key] ?? null;
            $out[$key] = $d ? [...$d, true] : [...self::OFF_POSITION, false];
        }

        return $out;
    }

    /** Judul isian (untuk editor dan cetak dengan judul). */
    public static function caption(string $key): string
    {
        return self::FIELDS[$key][1] ?? $key;
    }

    /** Daftar judul semua isian: kunci => judul. */
    public static function captions(): array
    {
        return array_map(fn ($f) => $f[1], self::FIELDS);
    }

    /** Teks tetap tidak diberi judul isian. */
    public static function isStatic(string $key): bool
    {
        return isset(self::STATIC_TEXT[$key]);
    }

    /** Template bawaan (belum disimpan). Formulir memakai ukuran kertas dari Pengaturan. */
    public static function blank(string $type, ?string $defaultPaper = null): self
    {
        $t = new self(self::BASE[$type] + ['type' => $type, 'offset_x' => 0, 'offset_y' => 0, 'with_captions' => false]);

        if ($type === 'form' && $defaultPaper && isset(self::PAPERS[$defaultPaper]) && $defaultPaper !== 'Custom') {
            $t->paper = $defaultPaper;
        }

        return $t;
    }

    /**
     * Urutan: template milik ekspedisi, lalu template default (semua ekspedisi), lalu tata letak bawaan.
     * Kiriman antar langsung (tanpa ekspedisi) memakai default atau bawaan.
     */
    public static function resolve(?int $expeditionId, string $type, ?string $defaultPaper = null, bool $direct = false): self
    {
        // Antar Langsung (tanpa ekspedisi) punya template sendiri; belum diatur = ikut default.
        $own = $direct
            ? static::direct($type)
            : ($expeditionId ? static::where('expedition_id', $expeditionId)->where('type', $type)->first() : null);

        return $own ?? static::default($type) ?? static::blank($type, $defaultPaper);
    }

    /** Template default untuk semua ekspedisi (belum diatur = null). */
    public static function default(string $type): ?self
    {
        return static::whereNull('expedition_id')->where('for_direct', false)->where('type', $type)->first();
    }

    /** Template khusus kiriman Antar Langsung (belum diatur = null, mencetak mengikuti default). */
    public static function direct(string $type): ?self
    {
        return static::whereNull('expedition_id')->where('for_direct', true)->where('type', $type)->first();
    }

    /**
     * Semua isian untuk jenis ini, sudah digabung dengan posisi bawaan.
     * Template yang sudah tersimpan: isian yang belum pernah disimpan (isian baru) dianggap mati,
     * supaya hasil cetak template lama tidak berubah. Tanpa template tersimpan: ikut bawaan.
     */
    public function fieldsResolved(): array
    {
        $out = [];
        foreach (self::layout($this->type) as $key => [$x, $y, $w, $size, $bold, $defaultOn]) {
            $saved = $this->fields[$key] ?? null;
            $out[$key] = [
                'on' => $saved === null ? ($this->exists && $this->fields !== null ? false : $defaultOn) : (bool) ($saved['on'] ?? true),
                'x' => (float) ($saved['x'] ?? $x),
                'y' => (float) ($saved['y'] ?? $y),
                'w' => (float) ($saved['w'] ?? $w),
                'size' => (float) ($saved['size'] ?? $size),
                'bold' => (bool) ($saved['bold'] ?? $bold),
            ];
        }

        return $out;
    }

    /**
     * Ubah isian template tersimpan dari format lama (isian digabung) ke format baru (terpisah), tanpa
     * mengubah letak yang sudah dipakai di kertas: kontak+telp dibagi dua di baris yang sama, jenis+keterangan
     * barang dibagi di baris yang sama, alamat+kota perusahaan dipisah ke baris berikutnya.
     * Isian baru yang sudah ada di $fields tidak ditimpa. Dipakai migrasi.
     */
    public static function upgradeLegacyFields(array $fields): array
    {
        $has = fn (string $k) => isset($fields[$k]) && is_array($fields[$k]);
        $lineHeight = fn (array $f) => round(((float) ($f['size'] ?? 10)) * 0.3528 * 1.25, 1);

        if ($has('recipient_contact') && ! $has('recipient_phone')) {
            $c = $fields['recipient_contact'];
            $half = round(((float) $c['w']) / 2, 1);
            $fields['recipient_contact']['w'] = $half;
            $fields['recipient_phone'] = ['x' => round((float) $c['x'] + $half, 1), 'w' => round((float) $c['w'] - $half, 1)] + $c;
        }

        if ($has('item') && ! $has('item_type') && ! $has('item_detail')) {
            $i = $fields['item'];
            $typeW = round(((float) $i['w']) * 0.4, 1);
            $fields['item_type'] = ['w' => $typeW] + $i;
            $fields['item_detail'] = ['x' => round((float) $i['x'] + $typeW, 1), 'w' => round((float) $i['w'] - $typeW, 1)] + $i;
            unset($fields['item']);
        }

        if ($has('company_address') && ! $has('company_city')) {
            $a = $fields['company_address'];
            $fields['company_city'] = ['y' => round((float) $a['y'] + $lineHeight($a), 1)] + $a;
        }

        return $fields;
    }

    /** @return array{0: float, 1: float} lebar, tinggi halaman (mm) */
    public function dimensions(): array
    {
        $std = self::PAPERS[$this->paper] ?? null;

        if ($std === null) {
            return [(float) ($this->width_mm ?: 210), (float) ($this->height_mm ?: 297)];
        }

        return $this->orientation === 'landscape' ? [(float) $std[1], (float) $std[0]] : [(float) $std[0], (float) $std[1]];
    }

    /** Jumlah kolom label per baris (minimal 1). */
    public function cols(): int
    {
        return max(1, (int) $this->sheet_cols);
    }

    /** Jumlah baris label per lembar (minimal 1). */
    public function rows(): int
    {
        return max(1, (int) $this->sheet_rows);
    }

    /** Jumlah label dalam satu halaman cetak. */
    public function perSheet(): int
    {
        return $this->isGrid() ? $this->cols() * $this->rows() : 1;
    }

    /** Label bersusunan: lebih dari satu label per halaman (hanya jenis label). */
    public function isGrid(): bool
    {
        return $this->type === 'label' && ($this->cols() > 1 || $this->rows() > 1);
    }

    /**
     * Ukuran blok label yang dipakai susunan (mm), dihitung dari margin kiri/atas: lebar dan tinggi semua label
     * ditambah jarak antar label. Dipakai untuk memeriksa apakah susunan muat di lembar A4.
     *
     * @return array{0: float, 1: float}
     */
    public function footprint(): array
    {
        [$w, $h] = $this->dimensions();
        $c = $this->cols();
        $r = $this->rows();

        return [
            round((float) $this->margin_left + $c * $w + ($c - 1) * (float) $this->gap_x, 1),
            round((float) $this->margin_top + $r * $h + ($r - 1) * (float) $this->gap_y, 1),
        ];
    }

    /**
     * Ukuran satu halaman cetak (mm). Label tunggal = ukuran label. Susunan A4 = 210 × 297.
     * Susunan "auto" (gulungan): lebar = margin kiri + kanan + semua label + jarak antar kolom;
     * tinggi = margin atas + tiap baris label beserta celah di bawahnya, jadi satu halaman = satu langkah umpan kertas.
     *
     * @return array{0: float, 1: float}
     */
    public function sheetDimensions(): array
    {
        if (! $this->isGrid()) {
            return $this->dimensions();
        }

        if ($this->sheet_page === 'A4') {
            return [210.0, 297.0];
        }

        [$w, $h] = $this->dimensions();
        $c = $this->cols();
        $r = $this->rows();

        return [
            round(2 * (float) $this->margin_left + $c * $w + ($c - 1) * (float) $this->gap_x, 1),
            round((float) $this->margin_top + $r * ($h + (float) $this->gap_y), 1),
        ];
    }

    /**
     * Pojok kiri atas label ke-$slot (mulai 0, urut kiri ke kanan lalu ke bawah) di dalam halaman, dalam mm.
     *
     * @return array{0: float, 1: float}
     */
    public function cellOrigin(int $slot): array
    {
        if (! $this->isGrid()) {
            return [0.0, 0.0];
        }

        [$w, $h] = $this->dimensions();
        $col = $slot % $this->cols();
        $row = intdiv($slot, $this->cols());

        return [
            round((float) $this->margin_left + $col * ($w + (float) $this->gap_x), 2),
            round((float) $this->margin_top + $row * ($h + (float) $this->gap_y), 2),
        ];
    }

    /** Nilai untuk CSS @page size. */
    public function pageSize(): string
    {
        if ($this->isGrid()) {
            [$sw, $sh] = $this->sheetDimensions();

            return round($sw, 1).'mm '.round($sh, 1).'mm';
        }

        if ((self::PAPERS[$this->paper] ?? null) === null) {
            [$w, $h] = $this->dimensions();

            return "{$w}mm {$h}mm";
        }

        return $this->paper.' '.$this->orientation;
    }

    /** Teks tiap isian dari data pengiriman; satu isian = satu data. */
    public static function values(Shipment $s, ?CompanyProfile $c, ?string $origin, ?string $userName = null): array
    {
        $s->loadMissing(['sender', 'expedition', 'contact']);
        $weight = number_format((float) $s->weight_kg, 3, ',', '.'); // selalu 3 desimal, mis. 1,500

        // Pengirim pribadi: kop diisi data pengirimnya sendiri, bukan perusahaan.
        $p = $s->sender?->is_personal ? $s->sender : null;

        return [
            'recipient_name' => (string) $s->recipient_name,
            'recipient_address' => (string) $s->recipient_address,
            'recipient_contact' => (string) $s->recipient_contact,
            'recipient_phone' => (string) $s->recipient_phone,
            'recipient_email' => (string) $s->recipient_email,
            // Alamat lengkap penerima diambil dari Kontak master (kiriman yang kontaknya diubah ikut berubah).
            'recipient_city' => (string) $s->contact?->city,
            'recipient_province' => (string) $s->contact?->province,
            'recipient_postal_code' => (string) $s->contact?->postal_code,
            'recipient_country' => (string) $s->contact?->country,
            'recipient_fax' => (string) $s->contact?->fax,
            'recipient_code' => (string) $s->contact?->code,
            'destination_code' => (string) $s->contact?->destination_code,
            'sender' => (string) $s->sender?->name,
            'sender_code' => (string) $s->sender?->code,
            'company_name' => (string) ($p ? $p->name : $c?->name),
            'company_address' => (string) ($p ? $p->address : $c?->address),
            'company_city' => (string) ($p ? $p->city : $c?->city),
            'company_province' => (string) ($p ? null : $c?->province),
            'company_postal_code' => (string) ($p ? null : $c?->postal_code),
            'company_phone' => (string) ($p ? $p->phone : $c?->phone),
            'company_email' => (string) ($p ? null : $c?->email),
            'origin' => (string) $origin,
            'transaction_no' => (string) $s->transaction_no,
            'date' => $s->transaction_date->format('d/m/Y'),
            'service_type' => (string) $s->service_type?->label(),
            'expedition' => (string) $s->carrierName(),
            'tracking_no' => (string) $s->tracking_no,
            'payment' => $s->payment_method->label(),
            'note' => (string) $s->note,
            'item_type' => $s->item_type->label(),
            'item_detail' => (string) $s->item_detail,
            'quantity' => (string) $s->quantity,
            'weight' => $weight,
            'dimensions' => (string) $s->dimensionsLabel(),
            'user_name' => (string) $userName, // pengguna yang sedang mencetak (bukan pembuat pengiriman)
        ] + self::STATIC_TEXT;
    }

    /** Contoh isi untuk pratinjau bila belum ada data pengiriman. */
    public static function dummyValues(): array
    {
        return [
            'recipient_name' => 'PT. Penerima Contoh',
            'recipient_address' => "Jl. Penerima No. 25, Kel. Contoh, Kec. Contoh\nJakarta Selatan 12345",
            'recipient_contact' => 'Bpk. Budi', 'recipient_phone' => '0812-3456-7890', 'recipient_email' => 'budi@contoh.co.id',
            'recipient_code' => 'K0001', 'destination_code' => 'JKT',
            'recipient_city' => 'Jakarta Selatan', 'recipient_province' => 'DKI Jakarta', 'recipient_postal_code' => '12345',
            'recipient_country' => 'Indonesia', 'recipient_fax' => '021-7654321',
            'sender' => 'MARKETING', 'sender_code' => 'S01',
            'company_name' => 'PT. Contoh Perusahaan', 'company_address' => 'Jl. Contoh No. 1',
            'company_city' => 'Bandung', 'company_province' => 'Jawa Barat', 'company_postal_code' => '40111',
            'company_phone' => '022-1234567', 'company_email' => 'info@contoh.co.id',
            'origin' => 'BDO', 'transaction_no' => 'EXP-2026-00001', 'date' => now()->format('d/m/Y'),
            'service_type' => 'Domestik', 'expedition' => 'NAMA EKSPEDISI', 'tracking_no' => '1234567890',
            'payment' => 'Kredit', 'note' => 'Mohon hati-hati',
            'item_type' => 'Paket', 'item_detail' => 'Dokumen & sparepart', 'quantity' => '2', 'weight' => '1,50', 'dimensions' => '30 × 20 × 10 cm',
            'user_name' => 'Nama Pengguna',
        ] + self::STATIC_TEXT;
    }
}
