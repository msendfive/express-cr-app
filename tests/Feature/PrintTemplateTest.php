<?php

use App\Models\{PrintLog, PrintTemplate};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

/** Isian lengkap untuk simpan template; $on = kunci isian yang dinyalakan. */
function payloadFor(string $type, array $on, array $over = []): array
{
    $fields = [];
    foreach (PrintTemplate::layout($type) as $key => $d) {
        $fields[$key] = ['x' => $d[0], 'y' => $d[1], 'w' => $d[2], 'size' => $d[3]] + (in_array($key, $on, true) ? ['on' => 1] : []);
    }

    return $over + ['paper' => 'Custom', 'width_mm' => 120, 'height_mm' => 60, 'orientation' => 'portrait', 'offset_x' => 0, 'offset_y' => 0, 'fields' => $fields];
}

// ---- Label bawaan

it('label bawaan berukuran 100 × 50 mm dan hanya memuat penerima dan pengirim', function () {
    $t = PrintTemplate::blank('label');

    expect($t->dimensions())->toBe([100.0, 50.0]);

    $on = array_keys(array_filter($t->fieldsResolved(), fn ($f) => $f['on']));

    expect($on)->toEqualCanonicalizing([
        'heading_to', 'recipient_name', 'recipient_address', 'recipient_contact', 'recipient_phone',
        'heading_from', 'sender', 'company_name', 'company_address', 'company_city', 'company_phone',
    ]);
});

it('semua isian bawaan label berada di dalam kertas 100 × 50 mm', function () {
    foreach (PrintTemplate::blank('label')->fieldsResolved() as $key => $f) {
        if (! $f['on']) {
            continue;
        }
        expect($f['x'] + $f['w'])->toBeLessThanOrEqual(100.0, $key)
            ->and($f['y'])->toBeLessThan(50.0, $key);
    }
});

it('formulir, label, dan amplop sama-sama menyediakan semua isian', function () {
    foreach (array_keys(PrintTemplate::TYPES) as $type) {
        expect(array_keys(PrintTemplate::layout($type)))->toBe(array_keys(PrintTemplate::FIELDS));
    }
});

it('formulir dan amplop bawaan tetap menyalakan isian yang dulu tampil', function () {
    $form = PrintTemplate::blank('form')->fieldsResolved();
    $env = PrintTemplate::blank('envelope')->fieldsResolved();

    foreach (['company_name', 'tracking_no', 'recipient_contact', 'recipient_phone', 'item_type', 'item_detail', 'note'] as $k) {
        expect($form[$k]['on'])->toBeTrue($k);
    }
    expect($env['recipient_name']['on'])->toBeTrue()->and($env['tracking_no']['on'])->toBeFalse();
});

it('halaman cetak label menyebut 100 × 50 mm, memuat pengirim dan penerima, dan tanpa cetak lewat PDF', function () {
    $m = Make::master();
    $s = Make::shipment($m, ['recipient_name' => 'PT PENERIMA', 'recipient_contact' => 'Bu Ani', 'recipient_phone' => '0812345', 'tracking_no' => 'RESI-LABEL']);

    $this->actingAs(Make::admin())->get("/shipments/{$s->id}/print/label")
        ->assertOk()
        ->assertSee('100 × 50 mm')
        ->assertSee('PT PENERIMA')->assertSee('Bu Ani')->assertSee('0812345')->assertSee('TEST/MKT')
        ->assertDontSee('RESI-LABEL') // resi tidak menyala di label bawaan
        ->assertDontSee('Cetak lewat PDF');

    expect(PrintLog::where('shipment_id', $s->id)->where('type', 'label')->count())->toBe(1);
});

it('fitur cetak lewat PDF sudah tidak ada', function () {
    $s = Make::shipment(Make::master());

    $this->actingAs(Make::admin())->get("/shipments/{$s->id}/print/label/pdf")->assertNotFound();
});

// ---- Data dipisah

it('tiap data dicetak sebagai isian sendiri, tidak digabung', function () {
    $m = Make::master();
    $m['contact']->update(['destination_code' => 'JKT']);
    $s = Make::shipment($m, [
        'recipient_contact' => 'Bu Ani', 'recipient_phone' => '0812', 'recipient_email' => 'ani@test.id',
        'item_type' => 'document', 'item_detail' => 'Kontrak', 'note' => 'Hati-hati',
    ])->load('sender', 'contact');

    $v = PrintTemplate::values($s, null, 'BDO');

    expect($v['recipient_contact'])->toBe('Bu Ani')
        ->and($v['recipient_phone'])->toBe('0812')
        ->and($v['recipient_email'])->toBe('ani@test.id')
        ->and($v['recipient_code'])->toBe('C01')
        ->and($v['destination_code'])->toBe('JKT')
        ->and($v['item_type'])->toBe('Dokumen')
        ->and($v['item_detail'])->toBe('Kontrak')
        ->and($v['sender'])->toBe('TEST/MKT')
        ->and($v['sender_code'])->toBe('S01')
        ->and($v['service_type'])->toBe('Domestik')
        ->and($v['heading_to'])->toBe('KEPADA:')
        ->and($v)->not->toHaveKey('item')
        ->and(array_keys($v))->toEqualCanonicalizing(array_keys(PrintTemplate::FIELDS));
});

it('judul tetap tidak diberi judul isian saat cetak dengan judul', function () {
    $m = Make::master();
    $e = $m['expedition'];
    PrintTemplate::create([
        'expedition_id' => $e->id, 'type' => 'label', 'paper' => 'Custom', 'width_mm' => 100, 'height_mm' => 50,
        'with_captions' => true, 'fields' => ['heading_to' => ['on' => true, 'x' => 4, 'y' => 3, 'w' => 40, 'size' => 7, 'bold' => true]],
    ]);
    $s = Make::shipment($m);

    $this->actingAs(Make::admin())->get("/shipments/{$s->id}/print/label")
        ->assertOk()->assertSee('KEPADA:')->assertDontSee('Judul');
});

it('template lama: isian baru mati dan isian gabungan dipecah tanpa bergeser', function () {
    $old = [
        'recipient_contact' => ['on' => true, 'x' => 20, 'y' => 40, 'w' => 60, 'size' => 10, 'bold' => false],
        'item' => ['on' => true, 'x' => 50, 'y' => 60, 'w' => 40, 'size' => 10, 'bold' => false],
        'company_address' => ['on' => true, 'x' => 100, 'y' => 30, 'w' => 60, 'size' => 10, 'bold' => false],
        'recipient_name' => ['on' => true, 'x' => 20, 'y' => 30, 'w' => 60, 'size' => 10, 'bold' => false],
    ];

    $up = PrintTemplate::upgradeLegacyFields($old);

    expect($up['recipient_contact']['x'])->toEqual(20)
        ->and($up['recipient_contact']['w'])->toEqual(30)
        ->and($up['recipient_phone']['x'])->toEqual(50)
        ->and($up['recipient_phone']['y'])->toEqual(40)
        ->and($up['recipient_phone']['w'])->toEqual(30)
        ->and($up['recipient_phone']['on'])->toBeTrue()
        ->and($up)->not->toHaveKey('item')
        ->and($up['item_type']['x'])->toEqual(50)
        ->and($up['item_type']['w'])->toEqual(16)
        ->and($up['item_detail']['x'])->toEqual(66)
        ->and($up['item_detail']['w'])->toEqual(24)
        ->and($up['item_detail']['y'])->toEqual(60)
        ->and($up['company_address']['y'])->toEqual(30)
        ->and($up['company_city']['x'])->toEqual(100)
        ->and($up['company_city']['y'])->toEqual(34.4)
        ->and($up['company_city']['on'])->toBeTrue()
        ->and($up['recipient_name'])->toBe($old['recipient_name']);

    $t = new PrintTemplate(['type' => 'form', 'paper' => 'A4', 'orientation' => 'portrait', 'fields' => $up]);
    $t->exists = true;
    $r = $t->fieldsResolved();

    expect($r['recipient_name']['on'])->toBeTrue()
        ->and($r['recipient_phone']['on'])->toBeTrue()
        ->and($r['company_phone']['on'])->toBeFalse()  // isian baru yang belum pernah disimpan: mati
        ->and($r['note']['on'])->toBeFalse();
});

// ---- Default semua ekspedisi / pilih salah satu

it('template default berlaku untuk semua ekspedisi, template sendiri mengalahkannya', function () {
    $m = Make::master();
    $a = $m['expedition'];
    $b = Make::expedition('E02', 'JNE');
    $admin = Make::admin();

    expect(PrintTemplate::resolve($a->id, 'label')->exists)->toBeFalse();

    $this->actingAs($admin)->put('/print-templates/default/label', payloadFor('label', ['recipient_name'], ['width_mm' => 90, 'height_mm' => 40]))->assertRedirect();

    expect(PrintTemplate::whereNull('expedition_id')->where('type', 'label')->count())->toBe(1)
        ->and(PrintTemplate::resolve($a->id, 'label')->dimensions())->toBe([90.0, 40.0])
        ->and(PrintTemplate::resolve($b->id, 'label')->dimensions())->toBe([90.0, 40.0])
        ->and(PrintTemplate::resolve(null, 'label')->dimensions())->toBe([90.0, 40.0])
        ->and(PrintTemplate::resolve($a->id, 'form')->exists)->toBeFalse(); // jenis lain tidak terpengaruh

    $this->put("/print-templates/{$b->id}/label", payloadFor('label', ['sender'], ['width_mm' => 70, 'height_mm' => 35]))->assertRedirect();

    expect(PrintTemplate::resolve($b->id, 'label')->dimensions())->toBe([70.0, 35.0])
        ->and(PrintTemplate::resolve($a->id, 'label')->dimensions())->toBe([90.0, 40.0]);

    // Simpan ulang default tidak membuat baris ganda.
    $this->put('/print-templates/default/label', payloadFor('label', ['recipient_name']))->assertRedirect();
    expect(PrintTemplate::whereNull('expedition_id')->where('type', 'label')->count())->toBe(1);
});

it('simpan default dengan "terapkan ke semua" mengganti template khusus ekspedisi (hanya jenis itu)', function () {
    $m = Make::master();
    $a = $m['expedition'];
    $b = Make::expedition('E02', 'JNE');
    $admin = Make::admin();

    $this->actingAs($admin);
    $this->put("/print-templates/{$a->id}/label", payloadFor('label', ['sender'], ['width_mm' => 70, 'height_mm' => 35]))->assertRedirect();
    $this->put("/print-templates/{$b->id}/label", payloadFor('label', ['sender'], ['width_mm' => 60, 'height_mm' => 30]))->assertRedirect();
    $this->put("/print-templates/{$a->id}/form", payloadFor('form', ['recipient_name'], ['width_mm' => 200, 'height_mm' => 90]))->assertRedirect();

    // Tanpa centang: template ekspedisi tetap menang.
    $this->put('/print-templates/default/label', payloadFor('label', ['recipient_name'], ['width_mm' => 90, 'height_mm' => 40]))->assertRedirect();
    expect(PrintTemplate::resolve($a->id, 'label')->dimensions())->toBe([70.0, 35.0]);

    // Dengan centang: semua ekspedisi ikut default (ukuran kertas + isian).
    $this->put('/print-templates/default/label', payloadFor('label', ['recipient_name'], ['width_mm' => 90, 'height_mm' => 40, 'apply_all' => 1]))->assertRedirect();

    expect(PrintTemplate::whereNotNull('expedition_id')->where('type', 'label')->count())->toBe(0)
        ->and(PrintTemplate::resolve($a->id, 'label')->dimensions())->toBe([90.0, 40.0])
        ->and(PrintTemplate::resolve($b->id, 'label')->dimensions())->toBe([90.0, 40.0])
        ->and(PrintTemplate::resolve($b->id, 'label')->fieldsResolved()['recipient_name']['on'])->toBeTrue()
        ->and(PrintTemplate::resolve($a->id, 'form')->dimensions())->toBe([200.0, 90.0]); // jenis lain tidak tersentuh
});

it('"terapkan ke semua" hanya ada di default dan tidak menghapus template ekspedisi lain saat simpan ekspedisi', function () {
    $m = Make::master();
    $a = $m['expedition'];
    $b = Make::expedition('E02', 'JNE');

    $this->actingAs(Make::admin());
    $this->put("/print-templates/{$b->id}/label", payloadFor('label', ['sender'], ['width_mm' => 60, 'height_mm' => 30]))->assertRedirect();
    $this->put("/print-templates/{$a->id}/label", payloadFor('label', ['sender'], ['width_mm' => 70, 'height_mm' => 35, 'apply_all' => 1]))->assertRedirect();

    expect(PrintTemplate::resolve($b->id, 'label')->dimensions())->toBe([60.0, 30.0]);

    $this->get('/print-templates?type=label&expedition_id=default')->assertOk()->assertSee('Terapkan ke semua ekspedisi');
    $this->get("/print-templates?type=label&expedition_id={$a->id}")->assertOk()->assertDontSee('Terapkan ke semua ekspedisi');
});

it('mencetak memakai template default bila ekspedisi belum punya template sendiri', function () {
    $m = Make::master();
    $s = Make::shipment($m, ['recipient_name' => 'PT PENERIMA DEFAULT']);
    $admin = Make::admin();

    $this->actingAs($admin)->put('/print-templates/default/label', payloadFor('label', ['recipient_name'], ['width_mm' => 90, 'height_mm' => 40]))->assertRedirect();

    $this->get("/shipments/{$s->id}/print/label")->assertOk()->assertSee('90 × 40 mm')->assertSee('PT PENERIMA DEFAULT');
});

it('mengembalikan template ekspedisi ke default, dan default ke bawaan', function () {
    $e = Make::expedition();
    $admin = Make::admin();
    $this->actingAs($admin);

    $this->put('/print-templates/default/label', payloadFor('label', ['recipient_name'], ['width_mm' => 90, 'height_mm' => 40]));
    $this->put("/print-templates/{$e->id}/label", payloadFor('label', ['sender'], ['width_mm' => 70, 'height_mm' => 35]));

    $this->delete("/print-templates/{$e->id}/label")->assertRedirect();
    expect(PrintTemplate::resolve($e->id, 'label')->dimensions())->toBe([90.0, 40.0]);

    $this->delete('/print-templates/default/label')->assertRedirect();
    expect(PrintTemplate::resolve($e->id, 'label')->dimensions())->toBe([100.0, 50.0]);
});

it('halaman Template Cetak menawarkan default semua ekspedisi dan mengelompokkan isian', function () {
    $e = Make::expedition();

    $this->actingAs(Make::admin())->get('/print-templates?type=label')
        ->assertOk()->assertSee('Semua ekspedisi (default)')
        ->assertSee('Sesuaikan isian ke ukuran baru')
        ->assertSee('Telp. Penerima')->assertSee('Kontak Penerima')->assertSee('Keterangan Barang')->assertSee('Kota Perusahaan')
        ->assertDontSee('Kontak / Telp. Penerima');

    $this->get("/print-templates?type=label&expedition_id={$e->id}")->assertOk()->assertSee('Berlaku untuk');
});

it('izin lihat tidak cukup untuk menyimpan atau mengembalikan template default', function () {
    $this->actingAs(Make::userWith(['templates.view'], 'TPL9'));

    $this->get('/print-templates')->assertOk()->assertDontSee('Simpan template');
    $this->put('/print-templates/default/label', payloadFor('label', ['recipient_name']))->assertForbidden();
    $this->delete('/print-templates/default/label')->assertForbidden();

    expect(PrintTemplate::count())->toBe(0);
});

// ---- Gambar latar

/** PNG 1×1 sungguhan (tanpa butuh ekstensi GD). */
function bgFile(string $name = 'resi.png'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
}

it('gambar latar diunggah bersama template, tampil di pratinjau, lalu bisa diganti, dipertahankan, dan dihapus', function () {
    Storage::fake('local');
    $this->actingAs(Make::admin());

    $this->put('/print-templates/default/form', payloadFor('form', ['recipient_name'], ['background' => bgFile()]))->assertRedirect();
    $t = PrintTemplate::default('form');
    $first = $t->background_path;
    expect($first)->not->toBeNull();
    Storage::disk('local')->assertExists($first);

    $this->get('/print-templates?type=form&expedition_id=default')->assertOk()->assertSee("print-templates/background/{$t->id}", false);
    $this->get("/print-templates/background/{$t->id}")->assertOk();

    // Simpan lagi tanpa file: latar tetap.
    $this->put('/print-templates/default/form', payloadFor('form', ['recipient_name']))->assertRedirect();
    expect($t->fresh()->background_path)->toBe($first);

    // Ganti dengan file baru: yang lama dihapus dari penyimpanan.
    $this->put('/print-templates/default/form', payloadFor('form', ['recipient_name'], ['background' => bgFile('baru.png')]))->assertRedirect();
    $second = $t->fresh()->background_path;
    expect($second)->not->toBe($first);
    Storage::disk('local')->assertMissing($first);
    Storage::disk('local')->assertExists($second);

    // Hapus.
    $this->put('/print-templates/default/form', payloadFor('form', ['recipient_name'], ['remove_background' => 1]))->assertRedirect();
    expect($t->fresh()->background_path)->toBeNull();
    Storage::disk('local')->assertMissing($second);
    $this->get("/print-templates/background/{$t->id}")->assertNotFound();
});

it('gambar latar yang bukan JPG/PNG/WebP ditolak', function () {
    Storage::fake('local');
    $this->actingAs(Make::admin());

    $this->put('/print-templates/default/form', payloadFor('form', ['recipient_name'], ['background' => UploadedFile::fake()->create('resi.pdf', 10, 'application/pdf')]))
        ->assertSessionHasErrors('background');

    expect(PrintTemplate::count())->toBe(0);
});

it('template ekspedisi baru menyalin latar default, dan "terapkan ke semua" membuang latar milik ekspedisi', function () {
    Storage::fake('local');
    $a = Make::master()['expedition'];
    $this->actingAs(Make::admin());

    $this->put('/print-templates/default/form', payloadFor('form', ['recipient_name'], ['background' => bgFile()]))->assertRedirect();
    $defaultPath = PrintTemplate::default('form')->background_path;

    $this->put("/print-templates/{$a->id}/form", payloadFor('form', ['recipient_name']))->assertRedirect();
    $ownPath = PrintTemplate::where('expedition_id', $a->id)->where('type', 'form')->first()->background_path;
    expect($ownPath)->not->toBeNull()->and($ownPath)->not->toBe($defaultPath);
    Storage::disk('local')->assertExists($ownPath);

    $this->put('/print-templates/default/form', payloadFor('form', ['recipient_name'], ['apply_all' => 1]))->assertRedirect();
    Storage::disk('local')->assertMissing($ownPath);
    Storage::disk('local')->assertExists($defaultPath);
});

it('mengembalikan template ke bawaan ikut menghapus file latarnya, dan pengguna lihat-saja boleh melihat latar', function () {
    Storage::fake('local');
    $this->actingAs(Make::admin());
    $this->put('/print-templates/default/label', payloadFor('label', ['recipient_name'], ['background' => bgFile()]))->assertRedirect();
    $t = PrintTemplate::default('label');
    $path = $t->background_path;

    $this->actingAs(Make::userWith(['templates.view'], 'TPL8'));
    $this->get("/print-templates/background/{$t->id}")->assertOk();

    $this->actingAs(Make::admin());
    $this->delete('/print-templates/default/label')->assertRedirect();
    Storage::disk('local')->assertMissing($path);
});

// ---- Antar Langsung (tanpa ekspedisi)

it('kiriman antar langsung memakai template Antar Langsung; belum diatur ikut default; ekspedisi tidak terpengaruh', function () {
    $m = Make::master();
    $a = $m['expedition'];
    $direct = Make::shipment($m, ['delivery_mode' => 'direct', 'expedition_id' => null, 'tracking_no' => null, 'recipient_name' => 'PT ANTAR SENDIRI']);
    $this->actingAs(Make::admin());

    // Belum ada apa pun: bawaan.
    $this->get("/shipments/{$direct->id}/print/label")->assertOk()->assertSee('100 × 50 mm');

    // Hanya default: antar langsung ikut default.
    $this->put('/print-templates/default/label', payloadFor('label', ['recipient_name'], ['width_mm' => 90, 'height_mm' => 40]))->assertRedirect();
    $this->get("/shipments/{$direct->id}/print/label")->assertOk()->assertSee('90 × 40 mm');

    // Template Antar Langsung sendiri mengalahkan default, tanpa mengubah default/ekspedisi.
    $this->put('/print-templates/direct/label', payloadFor('label', ['recipient_name'], ['width_mm' => 70, 'height_mm' => 35]))->assertRedirect();
    $this->get("/shipments/{$direct->id}/print/label")->assertOk()->assertSee('70 × 35 mm')->assertSee('PT ANTAR SENDIRI');

    expect(PrintTemplate::default('label')->dimensions())->toBe([90.0, 40.0])
        ->and(PrintTemplate::direct('label')->for_direct)->toBeTrue()
        ->and(PrintTemplate::resolve($a->id, 'label')->dimensions())->toBe([90.0, 40.0])
        ->and(PrintTemplate::whereNull('expedition_id')->where('type', 'label')->count())->toBe(2);

    // Simpan default + "terapkan ke semua" tidak menghapus template Antar Langsung.
    $this->put('/print-templates/default/label', payloadFor('label', ['recipient_name'], ['width_mm' => 90, 'height_mm' => 40, 'apply_all' => 1]))->assertRedirect();
    expect(PrintTemplate::direct('label'))->not->toBeNull();

    // Halaman editor tersedia, tanpa kotak "terapkan ke semua".
    $this->get('/print-templates?type=label&expedition_id=direct')->assertOk()
        ->assertSee('Antar Langsung (tanpa ekspedisi)')->assertSee('print-templates/direct/label', false)
        ->assertDontSee('Terapkan ke semua ekspedisi');

    // Kembalikan: kembali ke default, default tetap.
    $this->delete('/print-templates/direct/label')->assertRedirect();
    expect(PrintTemplate::direct('label'))->toBeNull()->and(PrintTemplate::default('label'))->not->toBeNull();
    $this->get("/shipments/{$direct->id}/print/label")->assertOk()->assertSee('90 × 40 mm');
});

it('template Antar Langsung baru menyalin latar default, dan izin ubah tetap dibutuhkan', function () {
    Storage::fake('local');
    $this->actingAs(Make::admin());
    $this->put('/print-templates/default/form', payloadFor('form', ['recipient_name'], ['background' => bgFile()]))->assertRedirect();
    $defaultPath = PrintTemplate::default('form')->background_path;

    $this->put('/print-templates/direct/form', payloadFor('form', ['recipient_name']))->assertRedirect();
    $own = PrintTemplate::direct('form')->background_path;
    expect($own)->not->toBeNull()->and($own)->not->toBe($defaultPath);
    Storage::disk('local')->assertExists($own);

    $this->actingAs(Make::userWith(['templates.view'], 'TPL7'));
    $this->put('/print-templates/direct/form', payloadFor('form', ['recipient_name']))->assertForbidden();
    $this->delete('/print-templates/direct/form')->assertForbidden();
});

// ---- Tanda tangan (nama pengguna)

it('formulir bawaan mencetak nama pengguna yang mencetak sebagai tanda tangan; label dan amplop tidak', function () {
    expect(PrintTemplate::blank('form')->fieldsResolved()['user_name']['on'])->toBeTrue()
        ->and(PrintTemplate::blank('label')->fieldsResolved()['user_name']['on'])->toBeFalse()
        ->and(PrintTemplate::blank('envelope')->fieldsResolved()['user_name']['on'])->toBeFalse();

    $s = Make::shipment(Make::master());
    $user = Make::userWith(['shipments.view', 'shipments.print'], 'TTD1');

    $this->actingAs($user)->get("/shipments/{$s->id}/print/form")
        ->assertOk()->assertSee($user->name);

    expect(PrintTemplate::values($s->load('sender'), null, 'BDO', 'BUDI')['user_name'])->toBe('BUDI');
});
