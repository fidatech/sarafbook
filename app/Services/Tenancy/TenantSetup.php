<?php

namespace App\Services\Tenancy;

use App\Models\Account;
use App\Models\AccountGrade;
use App\Models\Currency;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Fills a fresh client database with what every client needs: system accounts,
 * default grades, roles and permissions, and (for new clients) default currencies.
 * Safe to run more than once.
 */
class TenantSetup
{
    /** Numbers of system accounts. Cash is 1 and walk-in is 0 to match the old system. */
    public const SYSTEM_ACCOUNTS = [
        Account::CASH => [1, 'cash', 'دخل', 'Cash'],
        Account::WALK_IN => [0, 'customer', 'مشتری بیرونی', 'Walk-in customer'],
        Account::FX_POSITION => [900001, 'system', 'د اسعارو موقف', 'Exchange position'],
        Account::COMMISSION_INCOME => [900002, 'income', 'کمیشن', 'Commission income'],
        Account::GENERAL_EXPENSE => [900003, 'expense', 'عمومي مصارف', 'General expenses'],
        Account::OPENING_EQUITY => [900004, 'equity', 'سرمایه او پرانیستې بیلانسونه', 'Capital and opening balances'],
        Account::LEGACY_CLEARING => [900005, 'system', 'زوړ سیستم - تصفیه', 'Legacy clearing'],
        Account::HAWALA_PAYABLE => [900006, 'system', 'د ورکولو حوالې', 'Hawalas to pay'],
    ];

    public const SYSTEM_NUMBER_FLOOR = 900000;

    public const GRADES = [
        ['A', 'الف', 'الف', 'A', 1],
        ['B', 'ب', 'ب', 'B', 2],
        ['C', 'ج', 'ج', 'C', 3],
    ];

    public const PERMISSIONS = [
        'accounts.view', 'accounts.create', 'accounts.edit', 'accounts.delete',
        'transactions.create', 'transactions.edit', 'transactions.void', 'transactions.view_voided',
        'exchanges.view', 'exchanges.create', 'exchanges.void',
        'hawalas.view', 'hawalas.create', 'hawalas.pay', 'hawalas.cancel',
        'expenses.view', 'expenses.create',
        'reports.view', 'reports.profit',
        'cash.close',
        'currencies.manage', 'rates.manage', 'grades.manage',
        'users.manage', 'roles.manage', 'settings.manage',
    ];

    public const ROLES = [
        'Owner' => '*',
        'Manager' => ['accounts.view', 'accounts.create', 'accounts.edit', 'transactions.create', 'transactions.edit',
            'transactions.void', 'transactions.view_voided', 'exchanges.view', 'exchanges.create', 'exchanges.void',
            'hawalas.view', 'hawalas.create', 'hawalas.pay', 'hawalas.cancel', 'expenses.view', 'expenses.create',
            'reports.view', 'cash.close', 'rates.manage'],
        'Cashier' => ['accounts.view', 'accounts.create', 'transactions.create', 'exchanges.view', 'exchanges.create',
            'hawalas.view', 'hawalas.create', 'hawalas.pay', 'expenses.create'],
        'Viewer' => ['accounts.view', 'exchanges.view', 'hawalas.view', 'expenses.view', 'reports.view'],
    ];

    public const DEFAULT_CURRENCIES = [
        // code, symbol, ps, fa, en, rate per USD, display mode, sort
        ['USD', '$', 'ډالر', 'دالر', 'US Dollar', '1', 'multiply', 1],
        ['AFN', '؋', 'افغانی', 'افغانی', 'Afghani', '70', 'multiply', 2],
        ['PKR', '₨', 'کلداری', 'کلداری', 'Pakistani Rupee', '280', 'divide', 3],
        ['EUR', '€', 'ایرو', 'یورو', 'Euro', '0.92', 'multiply', 4],
        ['AED', 'AED', 'درهم', 'درهم', 'UAE Dirham', '3.6725', 'divide', 5],
        ['SAR', 'SAR', 'ریال', 'ریال', 'Saudi Riyal', '3.75', 'multiply', 6],
        ['GBP', '£', 'پونډ', 'پوند', 'British Pound', '0.79', 'multiply', 7],
    ];

    public function run(bool $withCurrencies = true): void
    {
        DB::transaction(function () use ($withCurrencies) {
            $this->systemAccounts();
            $this->grades();
            $this->rolesAndPermissions();
            if ($withCurrencies) {
                $this->currencies();
            }
        });
    }

    public function systemAccounts(): void
    {
        foreach (self::SYSTEM_ACCOUNTS as $key => [$number, $type, $namePs, $nameEn]) {
            Account::query()->updateOrCreate(['system_key' => $key], [
                'number' => $number,
                'type' => $type,
                'name' => $namePs,
                'notes' => $nameEn,
                'is_system' => true,
            ]);
        }
    }

    public function grades(): void
    {
        foreach (self::GRADES as [$code, $ps, $fa, $en, $sort]) {
            AccountGrade::query()->firstOrCreate(['code' => $code], [
                'name_ps' => $ps, 'name_fa' => $fa, 'name_en' => $en, 'sort' => $sort,
            ]);
        }
    }

    public function rolesAndPermissions(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Asked from the database itself, not from the permission cache: during an import the client's live site
        // may fill that cache again at any moment with the rows of another database.
        $all = collect(self::PERMISSIONS)->mapWithKeys(fn (string $name) => [
            $name => Permission::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web']),
        ]);
        foreach (self::ROLES as $role => $perms) {
            Role::query()->firstOrCreate(['name' => $role, 'guard_name' => 'web'])
                ->syncPermissions(($perms === '*' ? $all : $all->only($perms))->values()->all());
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function currencies(): void
    {
        foreach (self::DEFAULT_CURRENCIES as [$code, $symbol, $ps, $fa, $en, $rate, $mode, $sort]) {
            Currency::query()->firstOrCreate(['code' => $code], [
                'symbol' => $symbol, 'name_ps' => $ps, 'name_fa' => $fa, 'name_en' => $en,
                'rate_to_usd' => $rate, 'display_mode' => $mode, 'is_base' => $code === 'USD', 'sort' => $sort,
            ]);
        }
    }
}
