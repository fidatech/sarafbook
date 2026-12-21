<?php

namespace App\Livewire\Tenant\Reports;

use App\Models\Account;
use App\Models\Exchange;
use App\Support\Lookups;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Profit and loss for a period, in USD: exchange profit + hawala commissions − expenses.
 * Amounts in other currencies are valued at the rates in Settings.
 */
class Profit extends Component
{
    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function preset(string $p): void
    {
        [$this->from, $this->to] = match ($p) {
            'today' => [now()->toDateString(), now()->toDateString()],
            'month' => [now()->startOfMonth()->toDateString(), now()->toDateString()],
            'last' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            'year' => [now()->startOfYear()->toDateString(), now()->toDateString()],
        };
    }

    /** Exchange profit, hawala commission and other income, less expenses, in USD between two moments. */
    public static function compute(string $from, string $to): array
    {
        $currencies = Lookups::currencies(false)->keyBy('id');

        $exchange = (string) Exchange::query()->where('status', 'posted')->whereBetween('posted_at', [$from, $to])->sum('profit_usd');
        $exchangeCount = Exchange::query()->where('status', 'posted')->whereBetween('posted_at', [$from, $to])->count();

        $sumUsd = function ($accountIds, bool $debitNormal) use ($from, $to, $currencies) {
            $rows = DB::table('transaction_lines')->whereIn('account_id', $accountIds)->where('status', 'posted')
                ->whereBetween('posted_at', [$from, $to])
                ->selectRaw('account_id, currency_id, SUM(credit) - SUM(debit) net')->groupBy('account_id', 'currency_id')->get();
            $total = '0';
            $by = [];
            foreach ($rows as $r) {
                $net = $debitNormal ? bcmul((string) $r->net, '-1', 4) : (string) $r->net;
                $usd = isset($currencies[$r->currency_id]) ? $currencies[$r->currency_id]->toUsd($net) : '0';
                $total = bcadd($total, $usd, 4);
                $by[$r->account_id] = bcadd($by[$r->account_id] ?? '0', $usd, 4);
            }

            uasort($by, fn ($a, $b) => (float) $b <=> (float) $a);   // the biggest first

            return [$total, $by];
        };

        [$commission] = $sumUsd([Account::system(Account::COMMISSION_INCOME)->id], false);
        $expenseAccounts = Account::query()->where('type', 'expense')->get()->keyBy('id');
        [$expenses, $expenseBy] = $sumUsd($expenseAccounts->keys(), true);
        $income = Account::query()->where('type', 'income')->where('is_system', false)->get()->keyBy('id');
        [$otherIncome] = $income->isEmpty() ? ['0'] : $sumUsd($income->keys(), false);

        $net = bcsub(bcadd(bcadd($exchange, $commission, 4), $otherIncome, 4), $expenses, 4);

        return compact('exchange', 'exchangeCount', 'commission', 'otherIncome', 'expenses', 'expenseBy', 'expenseAccounts', 'net', 'from', 'to');
    }

    public function render()
    {
        $from = ($this->from ?: now()->startOfMonth()->toDateString()).' 00:00:00';
        $to = ($this->to ?: now()->toDateString()).' 23:59:59';

        return view('livewire.tenant.reports.profit', self::compute($from, $to))
            ->title(__('Profit & loss'))->layoutData(['back' => route('reports')]);
    }
}
