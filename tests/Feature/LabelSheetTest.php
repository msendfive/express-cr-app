<?php

use App\Models\{PrintLog, PrintTemplate};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

/** Data simpan template untuk jenis $type: label 100 × 50 mm, susunan 2 kolom; $over menimpa isiannya. */
function sheetPayload(array $over = [], string $type = 'label'): array
{
    $fields = [];
    foreach (PrintTemplate::layout($type) as $key => $d) {
        $fields[$key] = ['x' => $d[0], 'y' => $d[1], 'w' => $d[2], 'size' => $d[3]] + (in_array($key, ['recipient_name', 'sender'], true) ? ['on' => 1] : []);
    }

    return $over + [
        'paper' => 'Custom', 'width_mm' => 100, 'height_mm' => 50, 'orientation' => 'portrait', 'offset_x' => 0, 'offset_y' => 0,
        'fields' => $fields,
        'sheet_cols' => 2, 'sheet_rows' => 1, 'gap_x' => 3, 'gap_y' => 2, 'margin_left' => 1, 'margin_top' => 0, 'sheet_page' => 'auto',
    ];
}

function gridTemplate(array $over = []): PrintTemplate
{
    return new PrintTemplate($over + [
        'type' => 'label', 'paper' => 'Custom', 'width_mm' => 100, 'height_mm' => 50,
        'sheet_cols' => 2, 'sheet_rows' => 1, 'gap_x' => 3, 'gap_y' => 2, 'margin_left' => 1, 'margin_top' => 0, 'sheet_page' => 'auto',
    ]);
}

function savedGrid(object $test, array $over = []): void
{
    $test->actingAs(Make::admin())->put('/print-templates/default/label', sheetPayload($over))->assertRedirect();
}

// ---- Model

it('label tanpa susunan tetap satu label per halaman', function () {
    $t = PrintTemplate::blank('label');

    expect($t->isGrid())->toBeFalse()
        ->and($t->perSheet())->toBe(1)
        ->and($t->sheetDimensions())->toBe([100.0, 50.0])
        ->and($t->cellOrigin(0))->toBe([0.0, 0.0]);
});

it('susunan 2 kolom: ukuran halaman gulungan dan posisi tiap sel', function () {
    $t = gridTemplate();

    expect($t->isGrid())->toBeTrue()
        ->and($t->perSheet())->toBe(2)
        ->and($t->sheetDimensions())->toBe([205.0, 52.0]) // 2×1 margin + 2×100 + 3 jarak; 50 + 2 celah
        ->and($t->pageSize())->toBe('205mm 52mm')
        ->and($t->cellOrigin(0))->toBe([1.0, 0.0])
        ->and($t->cellOrigin(1))->toBe([104.0, 0.0]);
});

it('susunan di lembar A4 memakai halaman 210 × 297 mm dan baris berikutnya turun satu langkah', function () {
    $t = gridTemplate(['sheet_rows' => 5, 'sheet_page' => 'A4', 'height_mm' => 40, 'margin_top' => 10]);

    expect($t->sheetDimensions())->toBe([210.0, 297.0])
        ->and($t->pageSize())->toBe('210mm 297mm')
        ->and($t->perSheet())->toBe(10)
        ->and($t->cellOrigin(2))->toBe([1.0, 52.0]) // baris ke-2: margin atas 10 + 40 label + 2 jarak
        ->and($t->footprint())->toBe([204.0, 218.0]); // 1 + 2×100 + 3 ; 10 + 5×40 + 4×2
});

it('jenis selain label tidak pernah bersusunan', function () {
    $t = new PrintTemplate(['type' => 'form', 'paper' => 'A4', 'orientation' => 'portrait', 'sheet_cols' => 3, 'sheet_rows' => 3]);

    expect($t->isGrid())->toBeFalse()->and($t->perSheet())->toBe(1);
});

// ---- Simpan template

it('menyimpan susunan lembar pada template label', function () {
    savedGrid($this);

    $t = PrintTemplate::default('label');

    expect($t->sheet_cols)->toBe(2)->and($t->sheet_rows)->toBe(1)
        ->and($t->gap_x)->toBe(3.0)->and($t->gap_y)->toBe(2.0)->and($t->margin_left)->toBe(1.0)
        ->and($t->sheet_page)->toBe('auto');
});

it('menolak susunan yang melebihi kertas A4', function () {
    $this->actingAs(Make::admin())
        ->put('/print-templates/default/label', sheetPayload(['sheet_cols' => 3, 'sheet_page' => 'A4']))
        ->assertSessionHasErrors('sheet_page');

    expect(PrintTemplate::default('label'))->toBeNull();
});

it('susunan lembar diabaikan untuk formulir', function () {
    $this->actingAs(Make::admin())
        ->put('/print-templates/default/form', sheetPayload(['paper' => 'A4', 'sheet_cols' => 3], 'form'))
        ->assertRedirect();

    expect(PrintTemplate::default('form')->sheet_cols)->toBe(1);
});

it('editor template label menampilkan susunan lembar, formulir tidak', function () {
    $this->actingAs(Make::admin());

    $this->get('/print-templates?type=label')->assertOk()->assertSee('Susunan lembar label')->assertSee('Label per baris (kolom)');
    $this->get('/print-templates?type=form')->assertOk()->assertDontSee('Susunan lembar label');
});

// ---- Cetak satu label di lembar bersusunan

it('cetak satu label di template bersusunan mengisi sel pertama atau sel yang dipilih lewat start', function () {
    savedGrid($this);
    $s = Make::shipment(Make::master(), ['recipient_name' => 'PT SATU']);

    $html = $this->get("/shipments/{$s->id}/print/label")->assertOk()->assertSee('PT SATU')->assertSee('205 × 52 mm')->getContent();
    expect(substr_count($html, 'class="cell"'))->toBe(1)->and(substr_count($html, 'class="cell ghost"'))->toBe(1);

    $html = $this->get("/shipments/{$s->id}/print/label?start=2")->assertOk()->getContent();
    expect(strpos($html, 'class="cell ghost"'))->toBeLessThan(strpos($html, 'class="cell"')); // sel kiri kosong, label di sel kanan
});

// ---- Cetak label massal

it('cetak label terpilih mengisi sel berurutan dan mencatat riwayat tiap pengiriman', function () {
    savedGrid($this);
    $m = Make::master();
    $a = Make::shipment($m, ['recipient_name' => 'PT SATU']);
    $b = Make::shipment($m, ['recipient_name' => 'PT DUA']);

    $html = $this->get("/shipments/print-labels?ids[]={$a->id}&ids[]={$b->id}")
        ->assertOk()->assertSeeInOrder(['PT SATU', 'PT DUA'])->assertSee('2 label di 1 halaman')->getContent();

    expect(substr_count($html, 'class="cell"'))->toBe(2)->and(substr_count($html, 'class="page"'))->toBe(1)
        ->and(PrintLog::where('type', 'label')->whereIn('shipment_id', [$a->id, $b->id])->count())->toBe(2);
});

it('posisi mulai melewati sel yang sudah terpakai dan bisa menambah halaman', function () {
    savedGrid($this);
    $m = Make::master();
    $a = Make::shipment($m, ['recipient_name' => 'PT SATU']);
    $b = Make::shipment($m, ['recipient_name' => 'PT DUA']);

    $html = $this->get("/shipments/print-labels?ids[]={$a->id}&ids[]={$b->id}&start=2")
        ->assertOk()->assertSee('mulai dari label ke-2')->assertSee('2 label di 2 halaman')->getContent();

    expect(substr_count($html, 'class="cell"'))->toBe(2)->and(substr_count($html, 'class="cell ghost"'))->toBe(2);
});

it('cetak label terpilih tanpa susunan: satu label per halaman', function () {
    $m = Make::master();
    $a = Make::shipment($m, ['recipient_name' => 'PT SATU']);
    $b = Make::shipment($m, ['recipient_name' => 'PT DUA']);

    $html = $this->actingAs(Make::admin())->get("/shipments/print-labels?ids[]={$a->id}&ids[]={$b->id}")
        ->assertOk()->assertSee('100 × 50 mm')->getContent();

    expect(substr_count($html, 'class="page"'))->toBe(2)->and(substr_count($html, 'class="cell"'))->toBe(2);
});

it('menolak cetak massal bila template label pengiriman berbeda', function () {
    savedGrid($this);
    $m = Make::master();
    $other = Make::expedition('E02', 'JNE');
    $a = Make::shipment($m, ['recipient_name' => 'PT SATU']);
    $b = Make::shipment($m, ['recipient_name' => 'PT DUA', 'expedition_id' => $other->id]);
    $this->put("/print-templates/{$other->id}/label", sheetPayload(['sheet_cols' => 1, 'gap_x' => 0]))->assertRedirect();

    $this->get("/shipments/print-labels?ids[]={$a->id}&ids[]={$b->id}")->assertSessionHasErrors('ids');
});

it('cetak massal: wajib pilih, maksimal 100, dan butuh izin cetak', function () {
    $this->actingAs(Make::admin());

    $this->get('/shipments/print-labels')->assertSessionHasErrors('ids');
    $this->get('/shipments/print-labels?'.http_build_query(['ids' => range(1, 101)]))->assertSessionHasErrors('ids');

    $this->actingAs(Make::userWith(['shipments.view']))->get('/shipments/print-labels?ids[]=1')->assertForbidden();
});

// ---- Daftar pengiriman

it('daftar pengiriman menampilkan pilihan massal hanya untuk yang boleh mencetak', function () {
    Make::shipment(Make::master());

    $this->actingAs(Make::admin())->get('/shipments')->assertOk()->assertSee('Cetak label terpilih')->assertSee('class="sel"', false);
    $this->actingAs(Make::userWith(['shipments.view']))->get('/shipments')->assertOk()->assertDontSee('Cetak label terpilih');
});
