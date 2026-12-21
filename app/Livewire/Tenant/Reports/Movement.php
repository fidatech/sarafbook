<?php

namespace App\Livewire\Tenant\Reports;

use App\Support\Lookups;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Account movements: between two dates, what each account was credited and debited, per currency.
 * One block per account (the account that moved the most first), one row per currency.
 */
class Movement extends Component
{
    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(as: 'c', except: '')]
    public string $currency = '';

    #[Url(except: '')]
    public string $q = '';

    public function mount(): void
    {
        if (! request()->hasAny(['from', 'to'])) {
            $this->from = $this->to = now()->toDateString();
        }
    }

    public function period(string $what): void
    {
        [$this->from, $this->to] = match ($what) {
            'yesterday' => [now()->subDay()->toDateString(), now()->subDay()->toDateString()],
            'week' => [now()->subDays(6)->toDateString(), now()->toDateString()],
            'month' => [now()->startOfMonth()->toDateString(), now()->toDateString()],
            'last' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            default => [now()->toDateString(), now()->toDateString()],
        };
    }

    /**
     * @param  array{from?:?string,to?:?string,type?:?string,currency?:?string,q?:?string}  $f
     * @return array{from:Carbon,to:Carbon,accounts:Collection,totals:Collection,count:int}
     */
    public static function compute(array $f): array
    {
        $day = function (?string $d, Carbon $fallback): Carbon {
            try {
                return $d ? Carbon::parse($d) : $fallback;
            } catch (\Throwable) {
                return $fallback;
            }
        };
        $from = $day($f['from'] ?? null, now())->startOfDay();
        $to = $day($f['to'] ?? null, now())->endOfDay();
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        $q = trim((string) ($f['q'] ?? ''));
        $type = in_array($f['type'] ?? '', ['customer', 'saraf', 'bank'], true) ? $f['type'] : null;
        $cur = (int) ($f['currency'] ?? 0) ?: null;
        $currencies = Lookups::currencies(false)->keyBy('id');

        $lines = DB::table('transaction_lines as l')->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('l.status', 'posted')->where('a.is_system', false)
            ->whereIn('a.type', $type ? [$type] : ['customer', 'saraf', 'bank'])
            ->whereBetween('l.posted_at', [$from->toDateTimeString(), $to->toDateTimeString()])
            ->when($cur, fn ($w) => $w->where('l.currency_id', $cur))
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('a.name', 'like', "%{$q}%")->orWhere('a.number', $q)->orWhere('a.phone', 'like', "%{$q}%")))
            ->selectRaw('a.id, a.number, a.name, a.type, l.currency_id, SUM(l.credit) cr, SUM(l.debit) dr, COUNT(*) n')
            ->groupBy('a.id', 'a.number', 'a.name', 'a.type', 'l.currency_id')
            ->orderBy('a.number')->orderBy('a.id')->orderBy('l.currency_id')->get();

        $row = fn ($r) => ['currency' => $currencies[$r->currency_id] ?? null, 'credit' => (string) $r->cr, 'debit' => (string) $r->dr,
            'net' => bcsub((string) $r->cr, (string) $r->dr, 4), 'n' => (int) $r->n];
        $accounts = $lines->groupBy('id')->map(fn ($g) => [
            'id' => $g[0]->id, 'number' => $g[0]->number, 'name' => $g[0]->name, 'type' => $g[0]->type,
            'rows' => $g->map($row)->filter(fn ($r) => $r['currency'])->values(),
        ])->map(fn ($a) => $a + ['usd' => (float) $a['rows']->reduce(fn ($t, $r) => bcadd($t, $r['currency']->toUsd(bcadd($r['credit'], $r['debit'], 4)), 4), '0')])
            ->sortByDesc('usd')->values();   // the account that moved the most money (valued in dollars) first
        $totals = $lines->groupBy('currency_id')->map(fn ($g, $id) => [
            'currency' => $currencies[$id] ?? null,
            'credit' => (string) $g->reduce(fn ($c, $r) => bcadd($c, (string) $r->cr, 4), '0'),
            'debit' => (string) $g->reduce(fn ($c, $r) => bcadd($c, (string) $r->dr, 4), '0'),
            'n' => (int) $g->sum('n'), 'accounts' => $g->count(),
        ])->filter(fn ($r) => $r['currency'])->map(fn ($r) => $r + ['net' => bcsub($r['credit'], $r['debit'], 4)])
            ->sortBy(fn ($r) => $r['currency']->sort ?? $r['currency']->id)->values();

        return ['from' => $from, 'to' => $to, 'accounts' => $accounts, 'totals' => $totals, 'count' => (int) $lines->sum('n')];
    }

    public function render()
    {
        $data = self::compute(['from' => $this->from, 'to' => $this->to, 'type' => $this->type, 'currency' => $this->currency, 'q' => $this->q]);
        $today = now()->toDateString();

        return view('livewire.tenant.reports.movement', ['start' => $data['from'], 'end' => $data['to']] + $data + [
            'currencies' => Lookups::currencies(),
            'quick' => $this->from === $today && $this->to === $today ? 'today' : '',
            'query' => array_filter(['from' => $data['from']->toDateString(), 'to' => $data['to']->toDateString(), 'type' => $this->type, 'c' => $this->currency, 'q' => trim($this->q)]),
        ])->title(__('Account movements'));
    }
}
