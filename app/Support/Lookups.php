<?php

namespace App\Support;

use App\Models\Account;
use App\Models\AccountGrade;
use App\Models\Currency;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Small shared queries used by many screens. */
class Lookups
{
    /** @return Collection<int, Currency> */
    public static function currencies(bool $activeOnly = true): Collection
    {
        return once(fn () => Currency::query()->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->orderByDesc('is_base')->orderBy('sort')->orderBy('id')->get());
    }

    /** @return Collection<int, AccountGrade> */
    public static function grades(): Collection
    {
        return once(fn () => AccountGrade::query()->where('is_active', true)->orderBy('sort')->orderBy('code')->get());
    }

    /**
     * Balance of one account per currency, from the balance cache: credit − debit (debit − credit for cash and expenses).
     *
     * @return array<int,string> currency_id => balance
     */
    public static function balances(Account $account): array
    {
        $sign = $account->isDebitNormal() ? '-1' : '1';

        return DB::table('account_balances')->where('account_id', $account->id)->where('line_count', '!=', 0)
            ->get(['currency_id', 'credit_total', 'debit_total'])
            ->mapWithKeys(fn ($b) => [$b->currency_id => bcmul(bcsub((string) $b->credit_total, (string) $b->debit_total, 4), $sign, 4)])
            ->all();
    }

    /** Cash in the till per currency (debit − credit of the cash account). @return array<int,string> */
    public static function cash(): array
    {
        return self::balances(Account::system(Account::CASH));
    }

    public static function forgetCounters(): void
    {
        Cache::forget('tenant:'.tenant('id').':pending_in');
    }
}
