<?php

namespace App\Livewire\Tenant;

use App\Livewire\Tenant\Reports\Balances;
use App\Livewire\Tenant\Reports\Profit;
use App\Models\ClosingBalance;
use App\Models\Currency;
use App\Models\Exchange;
use App\Models\Hawala;
use App\Models\Transaction;
use App\Support\Cal;
use App\Support\Lookups;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The home page: where the business stands (cash, owed, owing, profit) and how the chosen period went,
 * with charts drawn as plain SVG (no chart library to download).
 */
class Dashboard extends Component
{
    /** today, 7, 30, month, last, custom */
    #[Url(except: '7')]
    public string $period = '7';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    /** Currency of the credit/debit chart and the top lists. */

    /** Open the two date boxes, starting from the period on screen. */
    public function custom(): void
    {
        [$from, $to] = $this->range();
        $this->from = $from->toDateString();
        $this->to = $to->toDateString();
        $this->period = 'custom';
    }

    public function updatedFrom(): void
    {
        $this->period = 'custom';
    }

    public function updatedTo(): void
    {
        $this->period = 'custom';
    }

    /** Keep the final balance of one currency as it is at this moment (double-click on its card). */
    public function close(int $currencyId): void
    {
        abort_unless(auth()->user()->can('reports.view'), 403);
        $currency = Currency::query()->findOrFail($currencyId);
        $credit = (string) (Balances::totals('credit')[$currencyId]->total ?? '0');
        $debit = (string) (Balances::totals('debit')[$currencyId]->total ?? '0');
        ClosingBalance::query()->create([
            'currency_id' => $currency->id, 'credit' => $credit, 'debit' => $debit, 'balance' => bcsub($credit, $debit, 4),
            'cash' => (string) (Lookups::cash()[$currencyId] ?? '0'), 'rate_to_usd' => $currency->rate_to_usd, 'closed_at' => now(), 'user_id' => auth()->id(),
        ]);
        $this->dispatch('toast', message: __('Closing balance of :code saved. See it in Reports → Closing balances.', ['code' => $currency->code]));
    }

    /** @return array{0:Carbon,1:Carbon} */
    private function range(): array
    {
        $today = now()->startOfDay();

        return match ($this->period) {
            'today' => [$today, now()->endOfDay()],
            '30' => [$today->copy()->subDays(29), now()->endOfDay()],
            'month' => [now()->startOfMonth(), now()->endOfDay()],
            'last' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'custom' => [
                $this->from !== '' ? Carbon::parse($this->from)->startOfDay() : $today->copy()->subDays(6),
                $this->to !== '' ? Carbon::parse($this->to)->endOfDay() : now()->endOfDay(),
            ],
            default => [$today->copy()->subDays(6), now()->endOfDay()],
        };
    }

    public function render()
    {
        $user = auth()->user();
        [$from, $to] = $this->range();
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        if ($from->diffInDays($to) > 92) {
            $from = $to->copy()->subDays(92)->startOfDay(); // one bar a day stays readable up to about three months
        }
        $range = [$from->toDateTimeString(), $to->toDateTimeString()];
        $all = Lookups::currencies(false)->keyBy('id');
        $active = Lookups::currencies();
        $canReports = $user->can('reports.view');
        $canProfit = $user->can('reports.profit');

        // cash now
        $cash = collect(Lookups::cash())->filter(fn ($v) => bccomp($v, '0', 4) !== 0)
            ->map(fn ($amount, $id) => isset($all[$id]) ? ['currency' => $all[$id], 'amount' => $amount, 'usd' => $all[$id]->toUsd($amount)] : null)
            ->filter()->sortByDesc(fn ($r) => (float) $r['usd'])->values();
        $cashUsd = $cash->reduce(fn ($c, $r) => bcadd($c, $r['usd'], 4), '0');

        // owed and owing in dollars, and the final balance of every currency (all customers, sarafs and banks together)
        $owe = ['debit' => ['usd' => '0', 'n' => 0], 'credit' => ['usd' => '0', 'n' => 0]];
        $positions = collect();
        if ($canReports || $user->can('accounts.view')) {
            $sides = ['debit' => Balances::totals('debit'), 'credit' => Balances::totals('credit')];
            foreach ($sides as $side => $totals) {
                foreach ($totals as $cid => $t) {
                    $owe[$side]['n'] += $t->n;
                    $owe[$side]['usd'] = isset($all[$cid]) ? bcadd($owe[$side]['usd'], $all[$cid]->toUsd((string) $t->total), 4) : $owe[$side]['usd'];
                }
            }
            $positions = $all->map(function ($c) use ($sides) {
                $cr = (string) ($sides['credit'][$c->id]->total ?? '0');
                $dr = (string) ($sides['debit'][$c->id]->total ?? '0');

                return ['currency' => $c, 'credit' => $cr, 'debit' => $dr, 'net' => bcsub($cr, $dr, 4)];
            })->filter(fn ($r) => bccomp($r['credit'], '0', 4) !== 0 || bccomp($r['debit'], '0', 4) !== 0)
                ->sortByDesc(fn ($r) => abs((float) $r['currency']->toUsd($r['net'])))->values();
        }

        // every day of the period
        $days = [];
        for ($d = $from->copy()->startOfDay(); $d->lte($to); $d->addDay()) {
            $days[$d->toDateString()] = ['date' => $d->copy(), 'cr' => 0.0, 'dr' => 0.0, 'profit' => 0.0, 'n' => 0];
        }
        // credit and debit of every currency together, valued in dollars at today's rates
        $flow = DB::table('transaction_lines as l')->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('l.status', 'posted')->where('a.is_system', false)->whereIn('a.type', ['customer', 'saraf', 'bank'])
            ->whereBetween('l.posted_at', $range)
            ->selectRaw('DATE(l.posted_at) d, l.currency_id, SUM(l.credit) cr, SUM(l.debit) dr')->groupBy('d', 'l.currency_id')->get();
        foreach ($flow as $r) {
            if (isset($days[$r->d], $all[$r->currency_id])) {
                $days[$r->d]['cr'] += (float) $all[$r->currency_id]->toUsd((string) $r->cr);
                $days[$r->d]['dr'] += (float) $all[$r->currency_id]->toUsd((string) $r->dr);
            }
        }
        if ($canProfit) {
            foreach (Exchange::query()->where('status', 'posted')->whereBetween('posted_at', $range)->selectRaw('DATE(posted_at) d, SUM(profit_usd) p')->groupBy('d')->get() as $r) {
                if (isset($days[$r->d])) {
                    $days[$r->d]['profit'] = (float) $r->p;
                }
            }
        }
        $byType = Transaction::query()->where('status', Transaction::POSTED)->whereBetween('posted_at', $range)
            ->selectRaw('type, COUNT(*) n')->groupBy('type')->orderByDesc('n')->pluck('n', 'type');
        $txCount = (int) $byType->sum();
        foreach (Transaction::query()->where('status', Transaction::POSTED)->whereBetween('posted_at', $range)->selectRaw('DATE(posted_at) d, COUNT(*) n')->groupBy('d')->get() as $r) {
            if (isset($days[$r->d])) {
                $days[$r->d]['n'] = (int) $r->n;
            }
        }
        $days = array_values($days);

        // every account's balance in all its currencies as one dollar figure: the biggest who owe us and whom we owe
        $top = collect();
        if ($canReports) {
            $top = DB::table('account_balances as b')->join('accounts as a', 'a.id', '=', 'b.account_id')
                ->where('a.is_system', false)->where('a.is_active', true)->whereIn('a.type', ['customer', 'saraf', 'bank'])->whereRaw('b.credit_total <> b.debit_total')
                ->get(['a.id', 'a.name', 'b.currency_id', 'b.credit_total', 'b.debit_total'])->groupBy('id')
                ->map(fn ($g) => (object) ['id' => $g[0]->id, 'name' => $g[0]->name,
                    'usd' => (float) $g->reduce(fn ($s, $r) => isset($all[$r->currency_id]) ? bcadd($s, $all[$r->currency_id]->toUsd(bcsub((string) $r->credit_total, (string) $r->debit_total, 4)), 4) : $s, '0')]);
        }
        $profit = $canProfit ? Profit::compute($range[0], $range[1]) : null;

        return view('livewire.tenant.dashboard', [
            'start' => $from, 'end' => $to,
            'positions' => $positions, 'lastClosed' => $canReports ? ClosingBalance::query()->selectRaw('currency_id, MAX(closed_at) at')->groupBy('currency_id')->pluck('at', 'currency_id') : collect(), 'cash' => $cash, 'cashUsd' => $cashUsd, 'owe' => $owe, 'days' => $days,
            'totalCr' => array_sum(array_column($days, 'cr')), 'totalDr' => array_sum(array_column($days, 'dr')),
            'byType' => $byType, 'txCount' => $txCount, 'profit' => $profit,
            'canReports' => $canReports, 'canProfit' => $canProfit,
            'topDebtors' => $top->where('usd', '<', 0)->sortBy('usd')->take(5)->values(),
            'topCreditors' => $top->where('usd', '>', 0)->sortByDesc('usd')->take(5)->values(),
            'recent' => Transaction::query()->withSummary()->where('status', Transaction::POSTED)->orderByDesc('posted_at')->orderByDesc('id')->limit(7)->get(),
            'pendingIn' => Hawala::query()->where('direction', 'in')->where('status', 'pending')->count(),
            'pendingOut' => Hawala::query()->where('direction', 'out')->where('status', 'pending')->count(),
            'periodLabel' => $from->isSameDay($to) ? Cal::format($from) : Cal::format($from).' → '.Cal::format($to),
        ])->title(__('Dashboard'));
    }
}
