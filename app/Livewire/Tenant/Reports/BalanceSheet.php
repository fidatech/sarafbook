<?php

namespace App\Livewire\Tenant\Reports;

use App\Support\Lookups;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The balance sheet, laid out as in the old system: one column per currency, and down the page
 *   the balance of all accounts (credit less debit),
 *   the hawalas that are not paid out yet,
 *   the cash in the till,
 *   the total (accounts + unpaid hawalas - cash),
 *   the rate (currency per dollar, which can be changed on the page to try another rate),
 *   the total in dollars,
 * and under it one final balance in dollars, positive or negative.
 */
class BalanceSheet extends Component
{
    /** The day the sheet is drawn for; empty means now. */
    #[Url(except: '')]
    public string $date = '';

    /**
     * @return array{columns:array<int,array{id:int,code:string,name:string,rate:string,accounts:string,pending:string,cash:string,total:string,usd:string}>, final:string, day:?string}
     */
    public static function compute(?string $date = null): array
    {
        $day = null;
        try {
            $day = $date ? Carbon::parse($date)->endOfDay() : null;
        } catch (\Throwable) {
            // a date that cannot be read means now
        }
        // credit less debit per kind of account and currency: from the running totals for now, from the lines for a past day
        $per = $day
            ? DB::table('transaction_lines as l')->join('accounts as a', 'a.id', '=', 'l.account_id')->where('l.status', 'posted')->where('l.posted_at', '<=', $day)
                ->whereIn('a.type', ['cash', 'customer', 'saraf', 'bank'])
                ->selectRaw("IF(a.type = 'cash', 'cash', 'accounts') k, l.currency_id, SUM(l.credit) - SUM(l.debit) v")->groupBy('k', 'l.currency_id')->get()
            : DB::table('account_balances as b')->join('accounts as a', 'a.id', '=', 'b.account_id')->whereIn('a.type', ['cash', 'customer', 'saraf', 'bank'])
                ->selectRaw("IF(a.type = 'cash', 'cash', 'accounts') k, b.currency_id, SUM(b.credit_total) - SUM(b.debit_total) v")->groupBy('k', 'b.currency_id')->get();
        // incoming hawalas still waiting to be paid out: they enter the books only when paid
        $pending = DB::table('hawalas')->where('direction', 'in')->where('status', 'pending')
            ->when($day, fn ($w) => $w->where('posted_at', '<=', $day))
            ->selectRaw('currency_id, SUM(amount) v')->groupBy('currency_id')->pluck('v', 'currency_id');

        $accounts = $per->where('k', 'accounts')->pluck('v', 'currency_id');
        $cash = $per->where('k', 'cash')->pluck('v', 'currency_id');
        $columns = [];
        $final = '0';
        foreach (Lookups::currencies(false) as $c) {
            $a = (string) ($accounts[$c->id] ?? '0');
            $p = (string) ($pending[$c->id] ?? '0');
            $k = bcmul((string) ($cash[$c->id] ?? '0'), '-1', 4);     // cash is held on the debit side: shown as a plain amount
            if (bccomp($a, '0', 4) === 0 && bccomp($p, '0', 4) === 0 && bccomp($k, '0', 4) === 0) {
                continue;
            }
            $total = bcsub(bcadd($a, $p, 4), $k, 4);
            $usd = $c->toUsd($total);
            $final = bcadd($final, $usd, 4);
            $columns[] = ['id' => $c->id, 'code' => $c->code, 'name' => $c->name(), 'rate' => (string) $c->rate_to_usd, 'accounts' => $a, 'pending' => $p, 'cash' => $k, 'total' => $total, 'usd' => $usd];
        }

        return ['columns' => $columns, 'final' => $final, 'day' => $day?->toDateString()];
    }

    public function render()
    {
        return view('livewire.tenant.reports.balance-sheet', self::compute($this->date))
            ->title(__('Balance sheet'))->layoutData(['back' => route('reports')]);
    }
}
