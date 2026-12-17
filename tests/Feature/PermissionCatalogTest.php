<?php

use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\{Permission, Role};
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(fn () => Make::seed());

/** Semua nama izin yang dipakai di kode (controller dan view). */
function permissionsUsedInCode(): array
{
    $used = [];
    $patterns = [
        "/\bcan\(\s*'([a-z_]+\.[a-z_]+)'/",            // can('x.y'), @can('x.y'), ->can('x.y')
        "/\ballow\(\s*'([a-z_]+\.[a-z_]+)'/",          // $this->allow('x.y') di controller admin
    ];

    foreach ([app_path(), resource_path('views')] as $dir) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $code = file_get_contents($file->getPathname());
            foreach ($patterns as $re) {
                preg_match_all($re, $code, $m);
                foreach ($m[1] as $name) {
                    $used[$name][] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
                }
            }
            // Menu samping: [['izin', 'route'], ...]
            if (str_ends_with($file->getPathname(), 'layouts'.DIRECTORY_SEPARATOR.'app.blade.php')) {
                preg_match_all("/\['([a-z_]+\.[a-z_]+)',\s*'[a-z\-\.]+'\]/", $code, $m);
                foreach ($m[1] as $name) {
                    $used[$name][] = 'layouts/app.blade.php (menu)';
                }
            }
        }
    }

    return $used;
}

it('semua izin yang dipakai di kode ada di katalog', function () {
    $used = permissionsUsedInCode();
    $unknown = array_diff_key($used, array_flip(Permissions::names()));

    expect($used)->not->toBeEmpty()
        ->and($unknown)->toBe([], 'Izin tak dikenal: '.json_encode($unknown));
});

it('setiap izin di katalog benar-benar dibuat di database', function () {
    expect(Permission::pluck('name')->sort()->values()->all())
        ->toBe(collect(Permissions::names())->sort()->values()->all());
});

it('izin lama users.manage sudah tidak ada', function () {
    expect(Permission::where('name', 'users.manage')->exists())->toBeFalse();
});

it('grup ADM memegang semua izin', function () {
    $adm = Role::findByName('ADM');

    foreach (Permissions::names() as $name) {
        expect($adm->hasPermissionTo($name))->toBeTrue($name);
    }
});

it('grup EKS awal dapat mengatur template cetak tetapi tidak pengelolaan sistem', function () {
    $eks = Role::findByName('EKS');

    expect($eks->hasPermissionTo('templates.view'))->toBeTrue()
        ->and($eks->hasPermissionTo('templates.manage'))->toBeTrue()
        ->and($eks->hasPermissionTo('shipments.export'))->toBeTrue()
        ->and($eks->hasPermissionTo('company.manage'))->toBeFalse()
        ->and($eks->hasPermissionTo('settings.manage'))->toBeFalse()
        ->and($eks->hasPermissionTo('users.view'))->toBeFalse()
        ->and($eks->hasPermissionTo('roles.view'))->toBeFalse();
});

it('menyeeding ulang tidak menimpa hak akses EKS yang sudah diubah', function () {
    $eks = Role::findByName('EKS');
    $eks->revokePermissionTo('templates.manage');

    Make::seed();

    expect($eks->fresh()->hasPermissionTo('templates.manage'))->toBeFalse();
});

it('izin Lihat dilengkapi otomatis oleh normalize', function () {
    expect(Permissions::normalize(['shipments.print']))->toBe(['shipments.print', 'shipments.view'])
        ->and(Permissions::normalize(['currencies.refresh']))->toBe(['currencies.refresh', 'currencies.view'])
        ->and(Permissions::normalize(['settings.manage']))->toBe(['settings.manage'])   // tidak punya "Lihat"
        ->and(Permissions::normalize(['ngawur.x', 'logs.view']))->toBe(['logs.view']);
});
