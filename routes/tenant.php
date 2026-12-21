<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant\AuthController;
use App\Http\Controllers\Tenant\BackupController;
use App\Http\Controllers\Tenant\BrandController;
use App\Http\Controllers\Tenant\EnterController;
use App\Http\Controllers\Tenant\ExportController;
use App\Http\Controllers\Tenant\LookupController;
use App\Http\Controllers\Tenant\StatementExportController;
use App\Livewire\Tenant;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
| Client (sarafi) routes. Each client has its own domain and its own database.
*/

Route::middleware(['web', InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class, 'locale'])->group(function () {
    Route::get('/manifest.webmanifest', [AuthController::class, 'manifest'])->name('manifest');
    Route::get('/brand/logo.png', [BrandController::class, 'logo'])->name('brand.logo');

    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    });
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/language/{locale}', [AuthController::class, 'language'])->name('language');
    Route::get('/enter/{token}', EnterController::class)->middleware('throttle:10,1')->name('enter');

    Route::middleware(['auth', 'seen', 'subscription'])->group(function () {
        Route::get('/subscription-expired', [AuthController::class, 'expired'])->name('subscription.expired');

        Route::get('/calendar/{calendar}', [AuthController::class, 'calendar'])->name('calendar');
        Route::get('/lookup/accounts', [LookupController::class, 'accounts'])->name('lookup.accounts');
        Route::get('/', Tenant\Dashboard::class)->name('dashboard');
        Route::get('/more', Tenant\More::class)->name('more');

        Route::get('/accounts', Tenant\Accounts\Index::class)->middleware('permission:accounts.view')->name('accounts.index');
        Route::get('/accounts/new', Tenant\Accounts\Form::class)->middleware('permission:accounts.create')->name('accounts.create');
        Route::get('/accounts/{account}/edit', Tenant\Accounts\Form::class)->middleware('permission:accounts.edit')->name('accounts.edit');
        Route::get('/accounts/{account}', Tenant\Accounts\Show::class)->middleware('permission:accounts.view')->name('accounts.show');
        Route::get('/accounts/{account}/statement.csv', [StatementExportController::class, 'csv'])->middleware('permission:accounts.view')->name('accounts.csv');

        Route::get('/entry', Tenant\Entries\Create::class)->middleware('permission:transactions.create')->name('entries.create');
        Route::get('/journal', Tenant\Journal::class)->middleware('permission:accounts.view')->name('journal');

        Route::get('/exchanges', Tenant\Exchanges\Index::class)->middleware('permission:exchanges.view')->name('exchanges.index');
        Route::get('/exchanges/new', Tenant\Exchanges\Create::class)->middleware('permission:exchanges.create')->name('exchanges.create');

        Route::get('/hawalas', Tenant\Hawalas\Index::class)->middleware('permission:hawalas.view')->name('hawalas.index');
        Route::get('/hawalas/new', Tenant\Hawalas\Create::class)->middleware('permission:hawalas.create')->name('hawalas.create');

        Route::get('/expenses', Tenant\Expenses::class)->middleware('permission:expenses.view|expenses.create')->name('expenses.index');

        Route::get('/reports', Tenant\ReportsHub::class)->middleware('permission:reports.view')->name('reports');
        Route::get('/administration', Tenant\AdministrationHub::class)->name('administration');
        Route::get('/reports/cash', Tenant\Reports\Cash::class)->middleware('permission:reports.view')->name('reports.cash');
        Route::get('/reports/debtors', Tenant\Reports\Balances::class)->middleware('permission:reports.view')->defaults('side', 'debit')->name('reports.debtors');
        Route::get('/reports/creditors', Tenant\Reports\Balances::class)->middleware('permission:reports.view')->defaults('side', 'credit')->name('reports.creditors');
        Route::redirect('/reports/balances', '/reports/debtors')->name('reports.balances');
        Route::get('/reports/balance-sheet', Tenant\Reports\BalanceSheet::class)->middleware('permission:reports.view')->name('reports.balance-sheet');
        Route::get('/reports/balances-usd', Tenant\Reports\UsdBalances::class)->middleware('permission:reports.view')->name('reports.usd-balances');
        Route::get('/reports/commissions', Tenant\Reports\Commissions::class)->middleware('permission:reports.view')->name('reports.commissions');
        Route::get('/reports/closing-balances', Tenant\Reports\ClosingBalances::class)->middleware('permission:reports.view')->name('reports.closing-balances');
        Route::get('/reports/deleted', Tenant\Reports\Changes::class)->middleware('permission:transactions.view_voided')->defaults('kind', 'deleted')->name('reports.deleted');
        Route::get('/reports/updated', Tenant\Reports\Changes::class)->middleware('permission:transactions.view_voided')->defaults('kind', 'updated')->name('reports.updated');
        Route::get('/backup/download', [BackupController::class, 'download'])->middleware(['permission:settings.manage', 'throttle:4,10'])->name('backup.download');
        Route::get('/reports/movement', Tenant\Reports\Movement::class)->middleware('permission:reports.view')->name('reports.movement');

        // PDF and Excel files, slips and WhatsApp messages
        Route::controller(ExportController::class)->group(function () {
            Route::get('/export/statement/{account}.{format}', 'statement')->middleware('permission:accounts.view')->name('export.statement');
            Route::get('/export/journal.{format}', 'journal')->middleware('permission:accounts.view')->name('export.journal');
            Route::get('/export/{side}.{format}', 'balances')->whereIn('side', ['debtors', 'creditors'])->middleware('permission:reports.view')->name('export.balances');
            Route::get('/export/balance-sheet.{format}', 'balanceSheet')->middleware('permission:reports.view')->name('export.balance-sheet');
            Route::get('/export/balances-usd.{format}', 'usdBalances')->middleware('permission:reports.view')->name('export.usd-balances');
            Route::get('/export/commissions.{format}', 'commissions')->middleware('permission:reports.view')->name('export.commissions');
            Route::get('/export/closing-balances.{format}', 'closingBalances')->middleware('permission:reports.view')->name('export.closing-balances');
            Route::get('/export/movement.{format}', 'movement')->middleware('permission:reports.view')->name('export.movement');
            Route::get('/export/cash.{format}', 'cash')->middleware('permission:reports.view')->name('export.cash');
            Route::get('/export/profit.{format}', 'profit')->middleware('permission:reports.profit')->name('export.profit');
            Route::get('/transactions/{transaction}/slip', 'slip')->middleware('permission:accounts.view')->name('tx.slip');
            Route::get('/transactions/{transaction}/whatsapp', 'whatsapp')->middleware('permission:accounts.view')->name('tx.whatsapp');
        });
        Route::get('/reports/profit', Tenant\Reports\Profit::class)->middleware('permission:reports.profit')->name('reports.profit');

        Route::get('/notifications', Tenant\Notifications::class)->name('notifications');
        Route::get('/support', Tenant\Support::class)->name('support');
        Route::get('/profile', Tenant\Profile::class)->name('profile');

        Route::get('/settings', Tenant\Settings\Company::class)->middleware('permission:settings.manage')->name('settings.company');
        Route::get('/settings/currencies', Tenant\Settings\Currencies::class)->middleware('permission:currencies.manage|rates.manage')->name('settings.currencies');
        Route::get('/settings/grades', Tenant\Settings\Grades::class)->middleware('permission:grades.manage')->name('settings.grades');
        Route::get('/settings/users', Tenant\Settings\Users::class)->middleware('permission:users.manage')->name('settings.users');
        Route::get('/settings/roles', Tenant\Settings\Roles::class)->middleware('permission:roles.manage')->name('settings.roles');
        Route::get('/settings/activity', Tenant\Settings\Activity::class)->middleware('permission:users.manage')->name('settings.activity');
    });
});
