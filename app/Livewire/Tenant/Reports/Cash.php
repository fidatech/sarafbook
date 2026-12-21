<?php

namespace App\Livewire\Tenant\Reports;

use App\Models\Account;
use App\Support\Lookups;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Cash in the till per currency, its value in USD, and the day's money in and out. */
class Cash extends Component
{
    #[Url(except: '')]
    public string $date = '';

    /** @return array{rows:Collection, totalUsd:string, day:string} */
    public static function compute(string $date): array
    {
        $cashId = Account::system(Account::CASH)->id;
        $currencies = Lookups::currencies(false)->keyBy('id');
        $balances = Lookups::cash();

        $day = DB::table('transaction_lines')->where('account_id', $cashId)->where('status', 'posted')
            ->whereBetween('posted_at', [$date.' 00:00:00', $date.' 23:59:59'])
            ->selectRaw('currency_id, SUM(debit) cash_in, SUM(credit) cash_out, COUNT(*) n')->groupBy('currency_id')->get()->keyBy('currency_id');

        $rows = collect($currencies)->map(fn ($c) => [
            'currency' => $c,
            'balance' => $balances[$c->id] ?? '0',
            'usd' => $c->toUsd($balances[$c->id] ?? '0'),
            'in' => (string) ($day[$c->id]->cash_in ?? '0'),
            'out' => (string) ($day[$c->id]->cash_out ?? '0'),
        ])->filter(fn ($r) => bccomp($r['balance'], '0', 4) !== 0 || bccomp($r['in'], '0', 4) !== 0 || bccomp($r['out'], '0', 4) !== 0)
            ->sortByDesc(fn ($r) => abs((float) $r['usd']))->values();   // the biggest holding first

        return ['rows' => $rows, 'totalUsd' => $rows->reduce(fn ($c, $r) => bcadd($c, $r['usd'], 4), '0'), 'day' => $date];
    }

    public function render()
    {
        return view('livewire.tenant.reports.cash', self::compute($this->date ?: now()->toDateString()))
            ->title(__('Cash'))->layoutData(['back' => route('reports')]);
    }
}
