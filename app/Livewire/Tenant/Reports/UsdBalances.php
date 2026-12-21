<?php

namespace App\Livewire\Tenant\Reports;

use App\Support\Lookups;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Last balance of each account in dollars: an account may be in credit in some currencies and in debit
 * in others; every balance is valued at today's rate and added up to one final figure per account.
 */
class UsdBalances extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $type = '';

    /** '', credit, debit */
    #[Url(except: '')]
    public string $side = '';

    /** amount (biggest final balance first), credit (biggest credit first), debit (biggest debit first), number */
    #[Url(except: 'amount')]
    public string $sort = 'amount';

    #[Url(except: '')]
    public string $q = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    /**
     * @param  array{type?:?string,side?:?string,sort?:?string,q?:?string}  $f
     * @return array{accounts:Collection,codes:list<string>,credit:string,debit:string,net:string,creditors:int,debtors:int}
     */
    public static function compute(array $f): array
    {
        $q = trim((string) ($f['q'] ?? ''));
        $type = in_array($f['type'] ?? '', ['customer', 'saraf', 'bank'], true) ? $f['type'] : null;
        $currencies = Lookups::currencies(false)->keyBy('id');

        $rows = DB::table('account_balances as b')->join('accounts as a', 'a.id', '=', 'b.account_id')
            ->where('a.is_system', false)->whereIn('a.type', $type ? [$type] : ['customer', 'saraf', 'bank'])
            ->whereRaw('b.credit_total <> b.debit_total')
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('a.name', 'like', "%{$q}%")->orWhere('a.number', $q)->orWhere('a.phone', 'like', "%{$q}%")))
            ->selectRaw('a.id, a.number, a.name, a.type, a.phone, b.currency_id, b.credit_total - b.debit_total bal')
            ->orderBy('a.number')->orderBy('a.id')->get();

        $accounts = $rows->groupBy('id')->map(function ($g) use ($currencies) {
            $credit = '0';   // dollars we owe this account, over the currencies where it is in credit
            $debit = '0';    // dollars it owes us, over the currencies where it is in debit
            $parts = [];
            foreach ($g as $r) {
                $c = $currencies[$r->currency_id] ?? null;
                if (! $c) {
                    continue;
                }
                $usd = $c->toUsd((string) $r->bal);
                bccomp($usd, '0', 4) >= 0 ? $credit = bcadd($credit, $usd, 4) : $debit = bcadd($debit, ltrim($usd, '-'), 4);
                $parts[] = ['code' => $c->code, 'amount' => (string) $r->bal, 'sort' => $c->sort ?? $c->id];
            }
            usort($parts, fn ($a, $b) => $a['sort'] <=> $b['sort']);

            return ['id' => $g[0]->id, 'number' => $g[0]->number, 'name' => $g[0]->name, 'type' => $g[0]->type, 'phone' => $g[0]->phone,
                'parts' => $parts, 'credit' => $credit, 'debit' => $debit, 'net' => bcsub($credit, $debit, 4)];
        })->values();

        // the totals count every account that matches the type and search, whichever side is listed
        $sum = fn (Collection $c) => (string) $c->reduce(fn ($t, $a) => bcadd($t, ltrim($a['net'], '-'), 4), '0');
        $creditors = $accounts->filter(fn ($a) => bccomp($a['net'], '0', 2) > 0);
        $debtors = $accounts->filter(fn ($a) => bccomp($a['net'], '0', 2) < 0);
        $totals = ['credit' => $sum($creditors), 'debit' => $sum($debtors), 'creditors' => $creditors->count(), 'debtors' => $debtors->count()];
        $totals['net'] = bcsub($totals['credit'], $totals['debit'], 4);

        $accounts = match ($f['side'] ?? '') {
            'credit' => $creditors->values(), 'debit' => $debtors->values(), default => $accounts,
        };
        $accounts = match ($f['sort'] ?? '') {
            'credit' => $accounts->sortByDesc(fn ($a) => (float) $a['net'])->values(),
            'debit' => $accounts->sortBy(fn ($a) => (float) $a['net'])->values(),
            'number' => $accounts,
            default => $accounts->sortByDesc(fn ($a) => abs((float) $a['net']))->values(),   // the biggest balance first, whichever side
        };
        // one column per currency that any listed account has a balance in
        $codes = [];
        foreach ($accounts as $a) {
            foreach ($a['parts'] as $p) {
                $codes[$p['code']] = $p['sort'];
            }
        }
        asort($codes);
        $totals['codes'] = array_keys($codes);

        return ['accounts' => $accounts] + $totals;
    }

    public function render()
    {
        $data = self::compute(['type' => $this->type, 'side' => $this->side, 'sort' => $this->sort, 'q' => $this->q]);
        $per = 100;
        $page = $this->getPage();
        $list = new LengthAwarePaginator($data['accounts']->forPage($page, $per)->values(), $data['accounts']->count(), $per, $page, ['path' => request()->url()]);

        return view('livewire.tenant.reports.usd-balances', $data + [
            'list' => $list,
            'query' => array_filter(['type' => $this->type, 'side' => $this->side, 'sort' => $this->sort === 'amount' ? '' : $this->sort, 'q' => trim($this->q)]),
        ])->title(__('Final balances in dollars'));
    }
}
