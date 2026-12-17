<?php

use App\Models\{ActivityLog, CompanyProfile, Contact, Currency, Expedition, InvoiceConfirmation, InvoiceConfirmationItem, PrintLog, PrintTemplate, Sender, Setting, Shipment, User};
use App\Support\Permissions;
use Database\Seeders\{CoreSeeder, DemoSeeder, ExpeditionTrackingUrlSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\{Permission, Role};
use Tests\Support\Make;

uses(RefreshDatabase::class);

describe('CoreSeeder (data wajib)', function () {
    it('membuat izin, grup, ADMIN, mata uang, pengaturan, dan perusahaan induk', function () {
        $this->seed(CoreSeeder::class);

        expect(Permission::count())->toBe(count(Permissions::names()))
            ->and(Role::findByName('ADM')->permissions)->toHaveCount(count(Permissions::names()))
            ->and(Role::findByName('EKS')->permissions->pluck('name')->sort()->values()->all())
            ->toBe(collect(Permissions::EKS_DEFAULT)->sort()->values()->all())
            ->and(User::where('username', 'ADMIN')->firstOrFail()->hasRole('ADM'))->toBeTrue()
            ->and(Currency::count())->toBe(6)
            ->and(Setting::get('origin_code'))->toBe('BDO')
            ->and(CompanyProfile::where('is_parent', true)->count())->toBe(1);
    });

    it('aman dijalankan berulang dan tidak menimpa hak akses grup EKS yang sudah diubah', function () {
        $this->seed(CoreSeeder::class);
        Role::findByName('EKS')->syncPermissions(['dashboard.view']);

        $this->seed(CoreSeeder::class);

        expect(User::where('username', 'ADMIN')->count())->toBe(1)
            ->and(CompanyProfile::count())->toBe(1)
            ->and(Role::findByName('EKS')->permissions->pluck('name')->all())->toBe(['dashboard.view']);
    });

    it('dipakai Make::seed untuk tes lain', function () {
        Make::seed();

        expect(Make::admin()->hasRole('ADM'))->toBeTrue();
    });
});

describe('DemoSeeder (data contoh lengkap)', function () {
    beforeEach(fn () => $this->seed(DemoSeeder::class));

    it('menyediakan grup dan pengguna untuk tiap tingkat akses', function () {
        expect(Role::pluck('name')->sort()->values()->all())->toBe(['ADM', 'AUDIT', 'EKS', 'FIN', 'PRN'])
            ->and(User::where('is_active', false)->pluck('username')->all())->toBe(['OLD1'])
            ->and(User::role('AUDIT')->count())->toBe(0);

        // Satu pengguna hanya satu grup, dan semua izin grup dikenal katalog.
        User::with('roles')->get()->each(fn (User $u) => expect($u->roles->count())->toBeLessThanOrEqual(1));
        foreach (['FIN', 'PRN', 'AUDIT', 'EKS'] as $role) {
            expect(Role::findByName($role)->permissions->pluck('name')->diff(Permissions::names())->all())->toBe([]);
        }

        // PRN1 hanya boleh melihat Template Cetak, tidak mengubahnya.
        $prn = User::where('username', 'PRN1')->firstOrFail();
        expect($prn->can('templates.view'))->toBeTrue()->and($prn->can('templates.manage'))->toBeFalse();
    });

    it('mengisi master untuk setiap variasi', function () {
        // Perusahaan: satu induk, anak aktif (satu punya kode asal sendiri), satu anak nonaktif.
        expect(CompanyProfile::where('is_parent', true)->count())->toBe(1)
            ->and(CompanyProfile::where('is_parent', false)->where('is_active', true)->count())->toBe(2)
            ->and(CompanyProfile::where('is_active', false)->count())->toBe(1)
            ->and(CompanyProfile::where('is_parent', false)->whereNotNull('origin_code')->exists())->toBeTrue()
            ->and(CompanyProfile::where('is_parent', false)->where('is_active', true)->whereNull('origin_code')->exists())->toBeTrue();

        // Pengirim: pribadi tanpa perusahaan, nonaktif, dan tiap perusahaan aktif punya pengirim.
        $pribadi = Sender::where('is_personal', true)->firstOrFail();
        expect($pribadi->company_id)->toBeNull()->and($pribadi->address)->not->toBeEmpty()
            ->and(Sender::where('is_active', false)->exists())->toBeTrue()
            ->and(Sender::where('is_personal', false)->whereNotNull('company_id')->distinct()->count('company_id'))->toBe(3);

        // Ekspedisi: nonaktif, tanpa URL lacak, URL tempel manual, URL ber-{resi}, dan mata uang USD.
        $expeditions = Expedition::get()->keyBy('code');
        expect(Expedition::where('is_active', false)->count())->toBe(1)
            ->and($expeditions['004']->tracking_url)->toBeNull()
            ->and($expeditions['001']->trackingNeedsPaste())->toBeTrue()
            ->and($expeditions['005']->trackingNeedsPaste())->toBeFalse()
            ->and($expeditions['005']->trackingUrl('ABC123'))->toContain('ABC123')
            ->and($expeditions['005']->currency?->code)->toBe('USD');

        // Kontak: dua area, nonaktif, dan tanpa pengirim.
        expect(Contact::where('area', 'international')->exists())->toBeTrue()
            ->and(Contact::where('area', 'domestic')->exists())->toBeTrue()
            ->and(Contact::where('is_active', false)->exists())->toBeTrue()
            ->and(Contact::whereNull('sender_id')->exists())->toBeTrue();

        // Mata uang dan keterangan pembaruan kurs (satu berhasil, satu gagal).
        expect(Currency::where('is_active', false)->pluck('code')->all())->toBe(['MYR'])
            ->and((float) Currency::where('code', 'USD')->value('bank_rate'))->toBeGreaterThan(1)
            ->and(Setting::get('rates.bank.error'))->toBe('')
            ->and(Setting::get('rates.tax.error'))->not->toBeEmpty()
            ->and(Setting::get('default_paper'))->toBe('A4');
    });

    it('mengisi pengiriman untuk semua status, cara kirim, dan jenis pengirim', function () {
        expect(Shipment::where('status', 'draft')->exists())->toBeTrue()
            ->and(Shipment::where('status', 'sent')->exists())->toBeTrue()
            ->and(Shipment::where('status', 'confirmed')->exists())->toBeTrue()
            ->and(Shipment::where('service_type', 'international')->exists())->toBeTrue()
            ->and(Shipment::where('item_type', 'document')->exists())->toBeTrue()
            ->and(Shipment::whereNotNull('note')->exists())->toBeTrue()
            ->and(Shipment::whereDate('transaction_date', today())->exists())->toBeTrue()
            ->and(Shipment::where('transaction_date', '<', now()->subDays(40)->toDateString())->exists())->toBeTrue()
            ->and(PrintLog::count())->toBeGreaterThan(0);

        // Antar langsung: tanpa ekspedisi dan tanpa resi; via ekspedisi: selalu punya resi.
        expect(Shipment::where('delivery_mode', 'direct')->whereNull('expedition_id')->whereNull('tracking_no')->exists())->toBeTrue()
            ->and(Shipment::where('delivery_mode', 'expedition')->where(fn ($q) => $q->whereNull('expedition_id')->orWhereNull('tracking_no'))->exists())->toBeFalse();

        // Pengirim pribadi, anak perusahaan, dan induk semuanya punya kiriman.
        $labels = Shipment::with('sender.company')->get()->map(fn (Shipment $s) => $s->companyLabel())->unique();
        expect($labels->count())->toBeGreaterThanOrEqual(4)->and($labels->contains('Pribadi'))->toBeTrue();

        // Resi kembar di dua ekspedisi, dan satu kiriman arsip di ekspedisi nonaktif.
        expect(Shipment::where('tracking_no', 'DEMO-DUP-0001')->pluck('expedition_id')->unique()->count())->toBe(2)
            ->and(Shipment::onlyTrashed()->count())->toBe(1)
            ->and(Shipment::onlyTrashed()->first()->expedition->is_active)->toBeFalse();

        // Nomor transaksi unik dan resi unik per ekspedisi.
        expect(Shipment::withTrashed()->pluck('transaction_no')->unique()->count())->toBe(Shipment::withTrashed()->count());
    });

    it('mengisi konfirmasi tagihan yang konsisten dengan status kiriman', function () {
        $confirmations = InvoiceConfirmation::with('items')->get();

        expect($confirmations)->toHaveCount(4)
            ->and(Shipment::where('status', 'confirmed')->count())->toBe(InvoiceConfirmationItem::count())
            ->and(Shipment::where('status', 'confirmed')->where('delivery_mode', 'direct')->exists())->toBeFalse();

        foreach ($confirmations as $c) {
            expect($c->items->count())->toBeGreaterThan(0)
                ->and((float) $c->total_amount)->toBe((float) $c->items->sum('amount'))
                ->and($c->confirmed_date->isFuture())->toBeFalse()
                // Tiap ekspedisi masih punya kiriman "Terkirim" untuk mencoba daftar sementara.
                ->and(Shipment::where('expedition_id', $c->expedition_id)->where('status', 'sent')->exists())->toBeTrue();
        }
    });

    it('mengisi Template Cetak di semua lapisan dan semua isian tersedia', function () {
        $default = fn (bool $direct) => PrintTemplate::whereNull('expedition_id')->where('for_direct', $direct)->pluck('type')->sort()->values()->all();

        expect($default(false))->toBe(['form', 'label'])
            ->and($default(true))->toBe(['form', 'label'])
            ->and(PrintTemplate::whereNotNull('expedition_id')->count())->toBe(3);

        PrintTemplate::all()->each(fn (PrintTemplate $t) => expect($t->fieldsResolved())->toHaveCount(count(PrintTemplate::FIELDS)));

        $tiki = Expedition::where('code', '001')->firstOrFail();
        $jne = Expedition::where('code', '002')->firstOrFail();

        // Ekspedisi punya template sendiri > default > bawaan aplikasi; antar langsung punya template sendiri.
        expect(PrintTemplate::resolve($tiki->id, 'form')->width_mm)->toBe(210.0)
            ->and(PrintTemplate::resolve($jne->id, 'form')->width_mm)->toBe(230.0)
            ->and(PrintTemplate::resolve($tiki->id, 'envelope')->exists)->toBeFalse()
            ->and(PrintTemplate::resolve(null, 'form', 'A4', true)->paper)->toBe('A5')
            ->and(PrintTemplate::resolve(null, 'label', 'A4', true)->fieldsResolved()['expedition']['on'])->toBeTrue()
            ->and(PrintTemplate::resolve($tiki->id, 'form')->fieldsResolved()['tracking_no']['on'])->toBeTrue()
            ->and(PrintTemplate::resolve($jne->id, 'form')->fieldsResolved()['tracking_no']['on'])->toBeFalse();
    });

    it('mengisi log aktivitas untuk semua kejadian dan jenis objek', function () {
        $seeded = ActivityLog::whereIn('ip_address', ['192.0.2.10', '192.0.2.11']);

        expect((clone $seeded)->distinct()->pluck('event')->sort()->values()->all())
            ->toBe(collect(array_keys(ActivityLog::EVENTS))->sort()->values()->all())
            ->and((clone $seeded)->whereNotNull('subject_type')->distinct()->pluck('subject_type')->sort()->values()->all())
            ->toBe(collect(array_keys(ActivityLog::SUBJECTS))->sort()->values()->all())
            ->and((clone $seeded)->whereNotNull('properties')->where('event', 'updated')->exists())->toBeTrue()
            ->and((clone $seeded)->distinct()->count('user_id'))->toBeGreaterThanOrEqual(3);
    });

    it('aman dijalankan ulang tanpa menggandakan data', function () {
        $count = fn () => [
            Shipment::withTrashed()->count(), InvoiceConfirmation::count(), PrintTemplate::count(), ActivityLog::count(),
            Contact::count(), Expedition::count(), Sender::count(), User::count(), CompanyProfile::count(),
            Currency::count(), Setting::count(), Role::count(), PrintLog::count(),
        ];
        $before = $count();

        $this->seed(DemoSeeder::class);

        expect($count())->toBe($before);
    });

    it('membuka semua halaman utama dengan data contoh', function () {
        $this->actingAs(Make::admin());

        foreach (['dashboard', 'shipments.index', 'invoice-confirmations.index', 'expeditions.index', 'currencies.index', 'senders.index',
            'contacts.index', 'companies.index', 'users.index', 'roles.index', 'print-templates.index', 'activity-logs.index', 'settings.general'] as $name) {
            $this->get(route($name))->assertOk();
        }

        $this->get('/shipments?export=xlsx')->assertOk();
        $this->get('/shipments?expedition_id=direct')->assertOk();
        $this->get('/shipments?company_id=personal')->assertOk();

        InvoiceConfirmation::all()->each(fn ($c) => $this->get(route('invoice-confirmations.show', $c))->assertOk());

        // Detail dan cetak untuk satu kiriman antar langsung, satu pribadi, dan satu internasional.
        $samples = [
            Shipment::where('delivery_mode', 'direct')->firstOrFail(),
            Shipment::whereHas('sender', fn ($q) => $q->where('is_personal', true))->firstOrFail(),
            Shipment::where('service_type', 'international')->firstOrFail(),
        ];
        foreach ($samples as $shipment) {
            $this->get(route('shipments.show', $shipment))->assertOk();
            foreach (['form', 'label', 'envelope'] as $type) {
                $this->get(route('shipments.print', [$shipment, $type]))->assertOk();
            }
        }
    });
});

describe('ExpeditionTrackingUrlSeeder', function () {
    it('mengisi URL yang kosong tanpa menimpa URL buatan sendiri', function () {
        $this->seed(DemoSeeder::class);
        Expedition::where('code', '001')->update(['tracking_url' => 'https://contoh.example/lacak']);

        $this->seed(ExpeditionTrackingUrlSeeder::class);

        expect(Expedition::where('code', '001')->value('tracking_url'))->toBe('https://contoh.example/lacak')
            ->and(Expedition::where('code', '004')->value('tracking_url'))->toBe('https://www.sicepat.com/checkAwb');
    });
});
