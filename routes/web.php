<?php

use App\Http\Controllers\Admin\{ActivityLogController, CompanyController, PrintTemplateController, RoleController, SettingsController, UserController};
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceConfirmationController;
use App\Http\Controllers\Master\{ContactController, CurrencyController, ExpeditionController, SenderController};
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\ShipmentPrintController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1');
});

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Ganti password (semua pengguna login)
    Route::get('/profile/password', [ProfileController::class, 'edit'])->name('profile.password.edit');
    Route::put('/profile/password', [ProfileController::class, 'update'])->name('profile.password.update');

    // Master
    Route::resource('expeditions', ExpeditionController::class);
    Route::post('currencies/refresh-rates', [CurrencyController::class, 'refresh'])->name('currencies.refresh');
    Route::resource('currencies', CurrencyController::class);
    Route::resource('senders', SenderController::class);
    Route::resource('contacts', ContactController::class);

    // Pengiriman Barang (cetak label massal harus didaftarkan sebelum resource agar tidak dianggap {shipment})
    Route::get('shipments/print-labels', [ShipmentPrintController::class, 'labels'])->name('shipments.print-labels');
    Route::resource('shipments', ShipmentController::class);
    Route::get('shipments/{shipment}/print/{type}', [ShipmentPrintController::class, 'show'])
        ->whereIn('type', ['form', 'label', 'envelope'])->name('shipments.print');

    // Konfirmasi Tagihan
    Route::prefix('invoice-confirmations')->name('invoice-confirmations.')->group(function () {
        Route::post('add', [InvoiceConfirmationController::class, 'add'])->name('add');
        Route::delete('draft/{shipmentId}', [InvoiceConfirmationController::class, 'remove'])->name('remove');
        Route::delete('draft', [InvoiceConfirmationController::class, 'clear'])->name('clear');
        Route::delete('issues', [InvoiceConfirmationController::class, 'dismissIssues'])->name('issues.clear');
    });
    Route::resource('invoice-confirmations', InvoiceConfirmationController::class)
        ->only(['index', 'create', 'store', 'show', 'destroy']);

    // Tautan lama: Laporan sudah digabung ke halaman daftar (ekspor lewat ?export=xlsx|pdf)
    Route::redirect('reports/shipments', '/shipments');
    Route::redirect('reports/invoice-confirmations', '/invoice-confirmations');

    // Pengelolaan
    Route::resource('users', UserController::class);
    Route::resource('roles', RoleController::class);
    Route::resource('companies', CompanyController::class);
    Route::redirect('settings/company', '/companies'); // tautan lama Profil Perusahaan
    Route::get('settings', [SettingsController::class, 'general'])->name('settings.general');
    Route::put('settings', [SettingsController::class, 'updateGeneral'])->name('settings.general.update');
    Route::prefix('print-templates')->name('print-templates.')->group(function () {
        Route::get('/', [PrintTemplateController::class, 'index'])->name('index');
        Route::get('background/{printTemplate}', [PrintTemplateController::class, 'background'])->whereNumber('printTemplate')->name('background');
        // Default semua ekspedisi: harus didaftarkan sebelum {expedition}/{type}.
        Route::put('default/{type}', [PrintTemplateController::class, 'updateDefault'])->whereIn('type', ['form', 'label', 'envelope'])->name('update-default');
        Route::delete('default/{type}', [PrintTemplateController::class, 'destroyDefault'])->whereIn('type', ['form', 'label', 'envelope'])->name('destroy-default');
        // Antar Langsung (tanpa ekspedisi): juga sebelum {expedition}/{type}.
        Route::put('direct/{type}', [PrintTemplateController::class, 'updateDirect'])->whereIn('type', ['form', 'label', 'envelope'])->name('update-direct');
        Route::delete('direct/{type}', [PrintTemplateController::class, 'destroyDirect'])->whereIn('type', ['form', 'label', 'envelope'])->name('destroy-direct');
        Route::put('{expedition}/{type}', [PrintTemplateController::class, 'update'])->whereIn('type', ['form', 'label', 'envelope'])->name('update');
        Route::delete('{expedition}/{type}', [PrintTemplateController::class, 'destroy'])->whereIn('type', ['form', 'label', 'envelope'])->name('destroy');
    });
    Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
});
