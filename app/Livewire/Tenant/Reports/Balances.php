<?php

namespace App\Livewire\Tenant\Reports;

use App\Models\Currency;
use App\Support\Lookups;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Debtors (they owe us) or creditors (we owe them): one page each, every currency in its own column.
 * The route decides the side: /reports/debtors or /reports/creditors.
 */
class Balances extends Component
{
    public string $side = 'debit';

    #[Url(as: 'c', except: '')]
    public string $currency = '';

    #[Url(except: '')]
    public string $grade = '';

    #[Url(except: '')]
    public string $q = '';

    public function mount(string $side = 'debit'): void
    {
        $this->side = $side === 'credit' ? 'credit' : 'debit';
    }

    /** Accounts of one side in one currency, biggest first. */
    public static function rows(string $side, int $currencyId, string $grade = '', string $q = '', int $limit = 500)
    {
        return DB::table('account_balances as b')->join('accounts as a', 'a.id', '=', 'b.account_id')
            ->leftJoin('account_grades as g', 'g.id', '=', 'a.grade_id')
            ->where('a.is_system', false)->whereIn('a.type', ['customer', 'saraf', 'bank'])->where('b.currency_id', $currencyId)
            ->when($grade !== '', fn ($w) => $w->where('a.grade_id', $grade))
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('a.name', 'like', "%{$q}%")->orWhere('a.phone', 'like', "%{$q}%")->orWhere('a.number', $q)))
            ->whereRaw($side === 'debit' ? 'b.debit_total > b.credit_total' : 'b.credit_total > b.debit_total')
            ->selectRaw('a.id, a.name, a.number, a.phone, a.whatsapp, a.type, g.code grade, ABS(b.credit_total - b.debit_total) amount, b.updated_at')
            ->orderByDesc('amount')->limit($limit)->get();
    }

    /**
     * Every account that is on this side in at least one currency, with its amount in each currency
     * (nothing where it is not on this side in that currency) and the value of all of them in dollars.
     * Biggest first: by the chosen currency when one is given, otherwise by the dollar value.
     *
     * @return array{accounts:Collection, currencies:Collection, sums:array<int,string>, usd:string}
     */
    public static function matrix(string $side, string $grade = '', string $q = '', ?int $currencyId = null): array
    {
        $all = Lookups::currencies(false)->keyBy('id');
        $rows = DB::table('account_balances as b')->join('accounts as a', 'a.id', '=', 'b.account_id')
            ->leftJoin('account_grades as g', 'g.id', '=', 'a.grade_id')
            ->where('a.is_system', false)->whereIn('a.type', ['customer', 'saraf', 'bank'])
            ->when($grade !== '', fn ($w) => $w->where('a.grade_id', $grade))
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('a.name', 'like', "%{$q}%")->orWhere('a.phone', 'like', "%{$q}%")->orWhere('a.number', $q)))
            ->whereRaw($side === 'debit' ? 'b.debit_total > b.credit_total' : 'b.credit_total > b.debit_total')
            ->selectRaw('a.id, a.name, a.number, a.phone, a.whatsapp, a.type, g.code grade, b.currency_id, ABS(b.credit_total - b.debit_total) amount')
            ->get();

        $accounts = $rows->groupBy('id')->map(function ($g) use ($all) {
            $amounts = [];
            $usd = '0';
            foreach ($g as $r) {
                if (isset($all[$r->currency_id])) {
                    $amounts[$r->currency_id] = (string) $r->amount;
                    $usd = bcadd($usd, $all[$r->currency_id]->toUsd((string) $r->amount), 4);
                }
            }

            return (object) ['id' => $g[0]->id, 'name' => $g[0]->name, 'number' => $g[0]->number, 'phone' => $g[0]->phone, 'whatsapp' => $g[0]->whatsapp,
                'type' => $g[0]->type, 'grade' => $g[0]->grade, 'amounts' => $amounts, 'usd' => $usd];
        })->filter(fn ($a) => $a->amounts && (! $currencyId || isset($a->amounts[$currencyId])))
            ->sortByDesc(fn ($a) => (float) ($currencyId ? $a->amounts[$currencyId] : $a->usd))->values();

        $sums = [];
        $usd = '0';
        foreach ($accounts as $a) {
            $usd = bcadd($usd, $a->usd, 4);
            foreach ($a->amounts as $cid => $amount) {
                $sums[$cid] = bcadd($sums[$cid] ?? '0', $amount, 4);
            }
        }

        return ['accounts' => $accounts, 'sums' => $sums, 'usd' => $usd,
            'currencies' => $all->filter(fn ($c) => isset($sums[$c->id]))->sortBy(fn ($c) => [$c->is_base ? 0 : 1, $c->sort, $c->id])->values()];
    }

    /** Count and total of one side for every currency. @return array<int, object{n:int,total:string}> */
    public static function totals(string $side): array
    {
        return DB::table('account_balances as b')->join('accounts as a', 'a.id', '=', 'b.account_id')
            ->where('a.is_system', false)->whereIn('a.type', ['customer', 'saraf', 'bank'])
            ->whereRaw($side === 'debit' ? 'b.debit_total > b.credit_total' : 'b.credit_total > b.debit_total')
            ->selectRaw('b.currency_id, COUNT(*) n, SUM(ABS(b.credit_total - b.debit_total)) total')->groupBy('b.currency_id')
            ->get()->keyBy('currency_id')->all();
    }

    public function render()
    {
        $all = Lookups::currencies(false);
        $totals = self::totals($this->side);
        $cur = $this->currency !== '' ? $all->firstWhere('id', (int) $this->currency) : null;
        $m = self::matrix($this->side, $this->grade, trim($this->q), $cur?->id);
        $usd = '0';
        foreach ($totals as $cid => $t) {
            if ($c = $all->firstWhere('id', $cid)) {
                $usd = bcadd($usd, $c->toUsd((string) $t->total), 4);
            }
        }
        $debtors = $this->side === 'debit';

        return view('livewire.tenant.reports.balances', [
            'tabs' => $all->filter(fn (Currency $c) => isset($totals[$c->id]))->values(),
            'rows' => $m['accounts'], 'columns' => $m['currencies'], 'sums' => $m['sums'], 'listUsd' => $m['usd'],
            'totals' => $totals, 'cur' => $cur, 'usd' => $usd, 'grades' => Lookups::grades(), 'debtors' => $debtors,
        ])->title($debtors ? __('Debtors') : __('Creditors'))
            ->layoutData(['back' => route('reports'), 'subtitle' => $debtors ? __('They owe us') : __('We owe them')]);
    }
}
