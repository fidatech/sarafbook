<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Reseller\ResellerAuthController;
use App\Livewire\Admin;
use App\Livewire\Reseller;
use Illuminate\Support\Facades\Route;

/*
| Control panel of Fida Technologies (central domains only): clients, billing, resellers, support and the system.
| Each group needs an ability of the staff member's role (App\Support\Central\Staff).
*/

Route::middleware('locale')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
        Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    });
    Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');

    Route::middleware(['auth', 'staff'])->prefix('admin')->group(function () {
        Route::get('/', Admin\Dashboard::class)->middleware('staff:dashboard')->name('admin.home');

        Route::middleware('staff:clients.view')->group(function () {
            Route::get('/clients', Admin\Clients::class)->name('admin.tenants');
            Route::get('/clients/{tenant}', Admin\ClientShow::class)->name('admin.clients.show');
            Route::get('/clients/{tenant}/preview/{section?}', Admin\ClientPreview::class)->name('admin.clients.preview');
            Route::get('/sign-ups', Admin\Signups::class)->name('admin.signups');
        });
        Route::middleware('staff:clients.manage')->group(function () {
            Route::get('/clients-new', Admin\ClientForm::class)->name('admin.clients.create');
            Route::get('/clients/{tenant}/import', Admin\Import::class)->name('admin.import');
            Route::post('/clients/{tenant}/import', [ImportController::class, 'upload'])->name('admin.import.upload');
        });
        Route::post('/clients/{tenant}/enter', [DocumentController::class, 'enter'])->middleware('staff:enter')->name('admin.clients.enter');

        Route::middleware('staff:billing.view')->group(function () {
            Route::get('/invoices', Admin\Invoices::class)->name('admin.invoices');
            Route::get('/invoices/{invoice}/print', [DocumentController::class, 'invoice'])->name('admin.invoices.print');
            Route::get('/payments', Admin\Payments::class)->name('admin.payments');
            Route::get('/payments/{payment}/receipt', [DocumentController::class, 'receipt'])->name('admin.payments.receipt');
            Route::get('/subscriptions', Admin\Subscriptions::class)->name('admin.subscriptions');
            Route::get('/renewals', Admin\Renewals::class)->name('admin.renewals');
            Route::get('/plans', Admin\Plans::class)->name('admin.plans');
            Route::get('/resellers', Admin\Sellers::class)->name('admin.sellers');
            Route::get('/resellers/{seller}', Admin\SellerShow::class)->name('admin.sellers.show');
        });
        Route::get('/income', Admin\Income::class)->middleware('staff:reports')->name('admin.income');

        Route::get('/announcements', Admin\Announcements::class)->middleware('staff:announcements')->name('admin.announcements');
        Route::middleware('staff:tickets')->group(function () {
            Route::get('/tickets', Admin\Tickets::class)->name('admin.tickets');
            Route::get('/tickets/{ticket}', Admin\TicketShow::class)->name('admin.tickets.show');
        });

        Route::middleware('staff:backups')->group(function () {
            Route::get('/backups', Admin\Backups::class)->name('admin.backups');
            Route::get('/backups/{backup}/download', [DocumentController::class, 'backup'])->name('admin.backups.download');
        });
        Route::get('/health', Admin\Health::class)->middleware('staff:health')->name('admin.health');
        Route::get('/logs', Admin\Logs::class)->middleware('staff:logs')->name('admin.logs');
        Route::get('/staff', Admin\StaffPage::class)->middleware('staff:staff')->name('admin.staff');
        Route::get('/settings', Admin\SettingsPage::class)->middleware('staff:settings')->name('admin.settings');
    });

    // The resellers' own panel: their clients, payments, commission and account with us.
    Route::prefix('reseller')->group(function () {
        Route::middleware('guest:seller')->group(function () {
            Route::get('/login', [ResellerAuthController::class, 'showLogin'])->name('reseller.login');
            Route::post('/login', [ResellerAuthController::class, 'login'])->middleware('throttle:10,1');
        });
        Route::post('/logout', [ResellerAuthController::class, 'logout'])->name('reseller.logout');
        Route::get('/', Reseller\Home::class)->middleware('auth:seller')->name('reseller.home');
    });
});
