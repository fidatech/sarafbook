<?php

namespace App\Livewire\Tenant\Reports;

use App\Models\Account;
use App\Models\Hawala;
use App\Support\Lookups;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Commission earned on hawalas: every hawala that carried a commission and is in the books (an outgoing one from
 * the day it was sent, an incoming one from the day it was paid), with totals by currency and by saraf.
 */
class Commissions extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(as: 'c', except: '')]
    public string $currency = '';

    #[Url(except: '')]
    public string $saraf = '';

    #[Url(except: '')]
    public string $direction = '';

    public function mount(): void
    {
        if ($this->from === '' && $this->to === '' && ! request()->has('from')) {
            $this->from = now()->startOfMonth()->toDateString();
            $this->to = now()->toDateString();
        }
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    /** @param  array{from?:?string,to?:?string,currency?:?string,saraf?:?string,direction?:?string}  $f */
    public static function filtered(array $f)
    {
        $day = function (?string $d, bool $end): ?Carbon {
            try {
                return $d ? ($end ? Carbon::parse($d)->endOfDay() : Carbon::parse($d)->startOfDay()) : null;
            } catch (\Throwable) {
                return null;
            }
        };
        $from = $day($f['from'] ?? null, false);
        $to = $day($f['to'] ?? null, true);
        $when = 'COALESCE(paid_at, posted_at)';

        return Hawala::query()->where('status', 'paid')->where('commission', '>', 0)
            ->when($from, fn ($w) => $w->whereRaw("$when >= ?", [$from]))
            ->when($to, fn ($w) => $w->whereRaw("$when <= ?", [$to]))
            ->when((int) ($f['currency'] ?? 0), fn ($w) => $w->where('currency_id', (int) $f['currency']))
            ->when((int) ($f['saraf'] ?? 0), fn ($w) => $w->where('partner_account_id', (int) $f['saraf']))
            ->when(in_array($f['direction'] ?? '', ['in', 'out'], true), fn ($w) => $w->where('direction', $f['direction']));
    }

    /**
     * @return array{totals:Collection, usd:string, sarafs:Collection, count:int}
     */
    public static function summary(array $f): array
    {
        $currencies = Lookups::currencies(false)->keyBy('id');
        $by = self::filtered($f)->selectRaw('currency_id, partner_account_id, COUNT(*) n, SUM(commission) commission, SUM(amount) amount')->groupBy('currency_id', 'partner_account_id')->get();
        $usd = '0';
        $totals = $by->groupBy('currency_id')->map(function ($g, $cid) use ($currencies, &$usd) {
            $c = $currencies[$cid] ?? null;
            $sum = $g->reduce(fn ($s, $r) => bcadd($s, (string) $r->commission, 4), '0');
            $inUsd = $c && bccomp((string) $c->rate_to_usd, '0', 8) > 0 ? bcdiv($sum, (string) $c->rate_to_usd, 4) : '0';
            $usd = bcadd($usd, $inUsd, 4);

            return ['currency' => $c, 'commission' => $sum, 'amount' => $g->reduce(fn ($s, $r) => bcadd($s, (string) $r->amount, 4), '0'), 'n' => (int) $g->sum('n'), 'usd' => $inUsd];
        })->filter(fn ($t) => $t['currency'])->sortByDesc(fn ($t) => (float) $t['usd'])->values();
        $names = Account::query()->whereIn('id', $by->pluck('partner_account_id')->unique())->pluck('name', 'id');
        $sarafs = $by->groupBy('partner_account_id')->map(function ($g, $id) use ($currencies, $names) {
            $usd = '0';
            $per = [];
            foreach ($g as $r) {
                $c = $currencies[$r->currency_id] ?? null;
                if (! $c) {
                    continue;
                }
                $per[$c->code] = (string) $r->commission;
                $usd = bccomp((string) $c->rate_to_usd, '0', 8) > 0 ? bcadd($usd, bcdiv((string) $r->commission, (string) $c->rate_to_usd, 4), 4) : $usd;
            }

            return ['id' => (int) $id, 'name' => $names[$id] ?? '—', 'per' => $per, 'n' => (int) $g->sum('n'), 'usd' => $usd];
        })->sortByDesc(fn ($s) => (float) $s['usd'])->values();

        return ['totals' => $totals, 'usd' => $usd, 'sarafs' => $sarafs, 'count' => (int) $by->sum('n')];
    }

    public function render()
    {
        $f = ['from' => $this->from, 'to' => $this->to, 'currency' => $this->currency, 'saraf' => $this->saraf, 'direction' => $this->direction];

        return view('livewire.tenant.reports.commissions', self::summary($f) + [
            'rows' => self::filtered($f)->with('partner:id,name,number', 'currency:id,code', 'creator:id,name')->orderByRaw('COALESCE(paid_at, posted_at) DESC')->orderByDesc('id')->paginate(50),
            'currencies' => Lookups::currencies(false),
            'sarafList' => Account::query()->where('type', 'saraf')->orderBy('name')->get(['id', 'name']),
            'query' => array_filter(['from' => $this->from, 'to' => $this->to, 'c' => $this->currency, 'saraf' => $this->saraf, 'direction' => $this->direction]),
        ])->title(__('Commissions'));
    }
}
