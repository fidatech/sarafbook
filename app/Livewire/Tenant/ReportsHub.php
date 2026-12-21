<?php

namespace App\Livewire\Tenant;

use App\Livewire\Tenant\Reports\Balances;
use App\Models\Account;
use App\Models\Exchange;
use App\Models\Hawala;
use App\Models\Transaction;
use App\Support\Lookups;
use App\Support\Nav;
use Livewire\Component;

/** Reports page: big cards (QuickBooks style), each with one live figure, opening the report behind it. */
class ReportsHub extends Component
{
    public function render()
    {
        $groups = collect(Nav::reports())
            ->map(fn ($g) => ['items' => array_values(array_filter($g['items'], [Nav::class, 'allowed']))] + $g)
            ->filter(fn ($g) => $g['items'])->values();
        $wanted = $groups->flatMap(fn ($g) => array_column($g['items'], 'figure'))->filter()->all();

        $figures = $this->figures($wanted);
        $stats = [];
        foreach ([['cash', __('Cash in the till'), 'cash', 'brand', 'reports.cash'], ['debtors', __('They owe us'), 'down', 'debit', 'reports.debtors'],
            ['creditors', __('We owe them'), 'up', 'credit', 'reports.creditors'], ['profit', __('Exchange profit this month'), 'trend', 'accent', 'reports.profit']] as [$k, $label, $icon, $tone, $route]) {
            if (isset($figures[$k])) {
                $stats[] = ['label' => $label, 'value' => $figures[$k][0], 'icon' => $icon, 'tone' => $tone, 'href' => route($route)];
            }
        }

        return view('livewire.tenant.hub', [
            'groups' => $groups,
            'figures' => $figures,
            'stats' => $stats,
            'intro' => __('Pick a report. The figure on each card is for today or this month.'),
        ])->title(__('Reports'));
    }

    /** @param  list<string>  $wanted  @return array<string, array{0:string,1:string}> value, caption */
    private function figures(array $wanted): array
    {
        $f = [];
        $today = now()->startOfDay();
        $month = now()->startOfMonth();
        $currencies = null;

        if (in_array('cash', $wanted)) {
            $currencies ??= Lookups::currencies(false)->keyBy('id');
            $usd = '0';
            foreach (Lookups::cash() as $id => $amount) {
                if (isset($currencies[$id])) {
                    $usd = bcadd($usd, $currencies[$id]->toUsd($amount), 4);
                }
            }
            $f['cash'] = ['$'.money($usd, 0), __('cash, in dollars')];
        }
        foreach (['debtors' => 'debit', 'creditors' => 'credit'] as $key => $side) {
            if (in_array($key, $wanted)) {
                $currencies ??= Lookups::currencies(false)->keyBy('id');
                $usd = '0';
                $n = 0;
                foreach (Balances::totals($side) as $cid => $t) {
                    $n += $t->n;
                    $usd = isset($currencies[$cid]) ? bcadd($usd, $currencies[$cid]->toUsd((string) $t->total), 4) : $usd;
                }
                $f[$key] = ['$'.money($usd, 0), trans_choice(':count account|:count accounts', $n, ['count' => $n])];
            }
        }
        if (in_array('accounts', $wanted)) {
            $f['accounts'] = [number_format(Account::query()->where('is_system', false)->where('is_active', true)->count()), __('active accounts')];
        }
        if (in_array('profit', $wanted)) {
            $f['profit'] = ['$'.money((string) Exchange::query()->where('status', 'posted')->where('posted_at', '>=', $month)->sum('profit_usd'), 0), __('exchange profit this month')];
        }
        if (in_array('exchanges', $wanted)) {
            $f['exchanges'] = [number_format(Exchange::query()->where('status', 'posted')->where('posted_at', '>=', $today)->count()), __('exchanges today')];
        }
        if (in_array('hawalas', $wanted)) {
            $f['hawalas'] = [number_format(Hawala::query()->where('status', 'pending')->count()), __('waiting to be paid')];
        }
        if (in_array('expenses', $wanted)) {
            $f['expenses'] = [number_format(Transaction::query()->where('status', Transaction::POSTED)->where('type', 'expense')->where('posted_at', '>=', $month)->count()), __('expenses this month')];
        }
        if (in_array('today', $wanted)) {
            $f['today'] = [number_format(Transaction::query()->where('status', Transaction::POSTED)->where('posted_at', '>=', $today)->count()), __('transactions today')];
        }

        return $f;
    }
}
