<?php

namespace App\Livewire\Tenant;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Ledger\Posting;
use App\Support\Cal;
use App\Support\Lookups;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Every transaction, newest first, with filters. */
class Journal extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $user = '';

    #[Url(except: '')]
    public string $date = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(as: 'c', except: '')]
    public string $currency = '';

    #[Url(except: '')]
    public string $account = '';

    /** rows on a page: 25, 50, 100 or all */
    #[Url(except: '25')]
    public string $per = '25';

    public const ALL_ROWS = 5000;

    #[Url(except: 'posted')]
    public string $status = 'posted';

    public function mount(): void
    {
        if ($this->date !== '') {          // older links: ?date=2026-12-16
            $this->from = $this->to = $this->date;
            $this->date = '';
        }
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function period(string $what): void
    {
        [$this->from, $this->to] = match ($what) {
            'today' => [now()->toDateString(), now()->toDateString()],
            'yesterday' => [now()->subDay()->toDateString(), now()->subDay()->toDateString()],
            'week' => [now()->subDays(6)->toDateString(), now()->toDateString()],
            'month' => [now()->startOfMonth()->toDateString(), now()->toDateString()],
            default => ['', ''],
        };
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('q', 'type', 'user', 'from', 'to', 'currency', 'account');
        $this->resetPage();
    }

    /** The filters as the exports take them. */
    public function filters(): array
    {
        $canVoided = auth()->user()->can('transactions.view_voided');

        return ['q' => trim($this->q), 'type' => $this->type, 'user' => $this->user, 'from' => $this->from, 'to' => $this->to,
            'currency' => $this->currency, 'account' => $this->account, 'status' => $canVoided && $this->status === 'voided' ? 'voided' : 'posted'];
    }

    public function void(int $id): void
    {
        abort_unless(auth()->user()->can('transactions.void'), 403);
        $tx = Transaction::query()->findOrFail($id);
        app(Posting::class)->void($tx);
        $this->dispatch('toast', message: __('Transaction #:n deleted.', ['n' => $tx->number]));
    }

    public function restore(int $id): void
    {
        abort_unless(auth()->user()->can('transactions.void'), 403);
        $tx = Transaction::query()->findOrFail($id);
        app(Posting::class)->restore($tx);
        $this->dispatch('toast', message: __('Transaction #:n restored.', ['n' => $tx->number]));
    }

    /**
     * جمع and بنام of the customers, sarafs and banks on the chosen day (today if none) and the day before,
     * per currency with its dollar value, and the difference between the two days.
     *
     * @return array{day:Carbon, prev:Carbon, rows:list<array>, usd:array}
     */
    private function days(): array
    {
        $day = $this->to !== '' ? Carbon::parse($this->to)->startOfDay() : now()->startOfDay();   // the last day of the range, or today
        $prev = $day->copy()->subDay();
        $sums = DB::table('transaction_lines as l')->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('l.status', 'posted')->where('a.is_system', false)->whereIn('a.type', ['customer', 'saraf', 'bank'])
            ->whereBetween('l.posted_at', [$prev->toDateTimeString(), $day->copy()->endOfDay()->toDateTimeString()])
            ->when($this->user !== '', fn ($w) => $w->join('transactions as t', 't.id', '=', 'l.transaction_id')->where('t.created_by', $this->user))
            ->selectRaw('l.currency_id, DATE(l.posted_at) d, SUM(l.credit) cr, SUM(l.debit) dr')
            ->groupBy('l.currency_id', 'd')->get();
        $currencies = Lookups::currencies(false)->keyBy('id');
        $zero = ['cr' => '0', 'dr' => '0', 'bal' => '0'];
        $usd = ['today' => $zero, 'prev' => $zero, 'diff' => $zero];
        $rows = [];
        foreach ($sums->groupBy('currency_id') as $cid => $list) {
            if (! ($c = $currencies[$cid] ?? null)) {
                continue;
            }
            $pick = function (Carbon $d) use ($list) {
                $r = $list->firstWhere('d', $d->toDateString());
                $cr = (string) ($r->cr ?? '0');
                $dr = (string) ($r->dr ?? '0');

                return ['cr' => $cr, 'dr' => $dr, 'bal' => bcsub($cr, $dr, 4)];
            };
            $t = $pick($day);
            $p = $pick($prev);
            $d = ['cr' => bcsub($t['cr'], $p['cr'], 4), 'dr' => bcsub($t['dr'], $p['dr'], 4), 'bal' => bcsub($t['bal'], $p['bal'], 4)];
            $rows[] = ['currency' => $c, 'today' => $t, 'prev' => $p, 'diff' => $d];
            foreach (['today' => $t, 'prev' => $p, 'diff' => $d] as $k => $v) {
                foreach (['cr', 'dr', 'bal'] as $f) {
                    $usd[$k][$f] = bcadd($usd[$k][$f], $c->toUsd($v[$f]), 4);
                }
            }
        }
        usort($rows, fn ($a, $b) => [$a['currency']->is_base ? 0 : 1, $a['currency']->sort] <=> [$b['currency']->is_base ? 0 : 1, $b['currency']->sort]);

        return ['day' => $day, 'prev' => $prev, 'rows' => $rows, 'usd' => $usd];
    }

    /**
     * The journal query, shared with the PDF and Excel exports.
     * Keys: q, type, user, date, from, to, status, currency, account.
     * The search (q) looks in the number, the description, the account names, the amounts, the currency code and the date.
     */
    public static function filtered(array $f)
    {
        $q = trim((string) ($f['q'] ?? ''));
        $from = ($f['date'] ?? '') ?: ($f['from'] ?? '');
        $to = ($f['date'] ?? '') ?: ($f['to'] ?? '');
        $currency = (int) ($f['currency'] ?? 0);
        $account = (int) ($f['account'] ?? 0);

        return Transaction::query()->withSummary()
            ->where('status', ($f['status'] ?? 'posted') === 'voided' ? 'voided' : 'posted')
            ->when(($f['type'] ?? '') !== '', fn ($w) => $w->where('type', $f['type']))
            ->when(($f['user'] ?? '') !== '', fn ($w) => $w->where('created_by', $f['user']))
            ->when($from !== '', fn ($w) => $w->where('posted_at', '>=', $from.' 00:00:00'))
            ->when($to !== '', fn ($w) => $w->where('posted_at', '<=', $to.' 23:59:59'))
            ->when($currency || $account, fn ($w) => $w->whereHas('lines', fn ($l) => $l
                ->when($currency, fn ($x) => $x->where('currency_id', $currency))->when($account, fn ($x) => $x->where('account_id', $account))))
            ->when($q !== '', function ($w) use ($q) {
                $amount = parse_amount($q);
                $isAmount = $amount !== '' && is_numeric($amount) && preg_match('/^[\d.,\s٬٫۰-۹٠-٩]+$/u', $q);
                $day = Cal::parse($q);
                $code = preg_match('/^[A-Za-z]{3}$/', $q) ? strtoupper($q) : null;
                $w->where(function ($w) use ($q, $amount, $isAmount, $day, $code) {
                    $w->where('description', 'like', "%{$q}%")
                        ->orWhereHas('lines', fn ($l) => $l->whereHas('account', fn ($a) => $a->where('name', 'like', "%{$q}%")));
                    if (ctype_digit($q)) {
                        $w->orWhere('number', $q);
                    }
                    if ($isAmount) {
                        $w->orWhereHas('lines', fn ($l) => $l->where('credit', $amount)->orWhere('debit', $amount));
                    }
                    if ($code) {
                        $w->orWhereHas('lines', fn ($l) => $l->whereHas('currency', fn ($c) => $c->where('code', $code)));
                    }
                    if ($day) {
                        $w->orWhereBetween('posted_at', [$day->toDateTimeString(), $day->copy()->endOfDay()->toDateTimeString()]);
                    }
                });
            })
            ->orderByDesc('posted_at')->orderByDesc('id');
    }

    /** Credit and debit of customers, sarafs and banks in a list of transactions, per currency (for the paper and the page). */
    public static function totals(iterable $txs): array
    {
        $t = [];
        foreach ($txs as $tx) {
            foreach ($tx->lines as $l) {
                if (! $l->account || $l->account->is_system || ! in_array($l->account->type, ['customer', 'saraf', 'bank'], true)) {
                    continue;
                }
                $code = $l->currency?->code ?? '';
                $t[$code] ??= ['credit' => '0', 'debit' => '0'];
                $t[$code]['credit'] = bcadd($t[$code]['credit'], (string) $l->credit, 4);
                $t[$code]['debit'] = bcadd($t[$code]['debit'], (string) $l->debit, 4);
            }
        }
        ksort($t);

        return $t;
    }

    public function render()
    {
        $canVoided = auth()->user()->can('transactions.view_voided');
        $per = in_array($this->per, ['25', '50', '100'], true) ? (int) $this->per : ($this->per === 'all' ? self::ALL_ROWS : 25);
        $filters = $this->filters();
        $txs = self::filtered($filters)->paginate($per);

        return view('livewire.tenant.journal', [
            'txs' => $txs,
            'days' => $this->days(),
            'types' => ['deposit', 'withdrawal', 'transfer', 'exchange', 'hawala_out', 'hawala_in', 'expense', 'legacy'],
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'currencies' => Lookups::currencies(false),
            'pickedAccount' => $this->account !== '' ? Account::query()->find((int) $this->account) : null,
            'canVoided' => $canVoided,
            'export' => array_filter(['q' => $filters['q'], 'type' => $this->type, 'user' => $this->user, 'from' => $this->from, 'to' => $this->to,
                'c' => $this->currency, 'account' => $this->account, 'status' => $filters['status'] === 'voided' ? 'voided' : null]),
            'active' => count(array_filter([$filters['q'], $this->type, $this->user, $this->from, $this->to, $this->currency, $this->account])),
        ])->title(__('Journal'));
    }
}
