<?php

namespace App\Livewire\Tenant\Accounts;

use App\Models\Account;
use App\Models\Transaction;
use App\Services\Ledger\Posting;
use App\Services\Ledger\Statement;
use App\Support\Lookups;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Account statement: balances per currency, then every line of every currency (or of the chosen one) with the running balance of its currency, newest first. */
class Show extends Component
{
    public Account $account;

    #[Url(as: 'c')]
    public ?int $currency = null;

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public int $limit = 100;

    public bool $showVoided = false;

    public function mount(Account $account): void
    {
        $this->account = $account;
    }

    /** A dialog on this page saved something: show it. */
    #[On('entry-saved')]
    public function saved(): void {}

    public function clearDates(): void
    {
        $this->from = $this->to = '';
    }

    public function more(): void
    {
        $this->limit += 200;
    }

    public function void(int $txId, string $reason = ''): void
    {
        abort_unless(auth()->user()->can('transactions.void'), 403);
        $tx = Transaction::query()->findOrFail($txId);
        app(Posting::class)->void($tx, $reason ?: null);
        $this->dispatch('toast', message: __('Transaction #:n deleted.', ['n' => $tx->number]));
    }

    public function restore(int $txId): void
    {
        abort_unless(auth()->user()->can('transactions.void'), 403);
        $tx = Transaction::query()->findOrFail($txId);
        app(Posting::class)->restore($tx);
        $this->dispatch('toast', message: __('Transaction #:n restored.', ['n' => $tx->number]));
    }

    public function render()
    {
        $currencies = Lookups::currencies(false)->keyBy('id');
        $balances = Lookups::balances($this->account);
        $totals = DB::table('account_balances')->where('account_id', $this->account->id)->get(['currency_id', 'credit_total', 'debit_total'])->keyBy('currency_id');
        $used = $totals->keys()->all();
        // the summary: every currency with what came in, what went out, where it stands and its value in dollars
        $summary = [];
        $usd = '0';
        foreach ($currencies as $id => $c) {
            if (! isset($totals[$id])) {
                continue;
            }
            $balance = $balances[$id] ?? '0';
            $value = $c->toUsd($balance);
            $usd = bcadd($usd, $value, 4);
            $summary[] = ['currency' => $c, 'credit' => (string) $totals[$id]->credit_total, 'debit' => (string) $totals[$id]->debit_total, 'balance' => $balance, 'usd' => $value];
        }

        // every currency in one list unless one is chosen (a card, or a link with ?c=)
        if ($this->currency && ! in_array($this->currency, $used, true)) {
            $this->currency = null;
        }

        $statement = app(Statement::class)->for($this->account, $this->currency, $this->from ?: null, $this->to ? $this->to.' 23:59:59' : null);
        $lines = collect($statement['lines'] ?? [])->reverse()->values();
        $total = $lines->count();
        $lines = $lines->take($this->limit);

        $voided = $this->showVoided && auth()->user()->can('transactions.view_voided')
            ? DB::table('transaction_lines as l')->join('transactions as t', 't.id', '=', 'l.transaction_id')
                ->where('l.account_id', $this->account->id)->when($this->currency, fn ($w) => $w->where('l.currency_id', $this->currency))->where('l.status', 'voided')
                ->orderByDesc('t.voided_at')->limit(100)
                ->get(['t.id as transaction_id', 't.number', 't.type', 'l.posted_at', 'l.currency_id', 'l.debit', 'l.credit', 't.description', 't.void_reason', 't.voided_at'])
            : collect();

        $creators = Transaction::query()->whereIn('id', $lines->pluck('transaction_id'))->with('creator:id,name')->get(['id', 'created_by'])
            ->mapWithKeys(fn ($t) => [$t->id => $t->creator?->name]);

        return view('livewire.tenant.accounts.show', [
            'currencies' => $currencies,
            'balances' => $balances,
            'used' => $used,
            'summary' => $summary,
            'usd' => $usd,
            'statement' => $statement,
            'lines' => $lines,
            'total' => $total,
            'voided' => $voided,
            'creators' => $creators,
            'share' => $this->shareText($balances, $currencies),
        ])->title($this->account->name)
            ->layoutData(['back' => route('accounts.index'), 'subtitle' => __('Account').' #'.$this->account->number.' · '.__('account.'.$this->account->type)]);
    }

    private function shareText(array $balances, $currencies): string
    {
        $lines = [setting('company_name', tenant('name')), $this->account->name.' (#'.$this->account->number.')', now()->format('Y-m-d H:i'), ''];
        foreach ($balances as $id => $v) {
            if (bccomp($v, '0', 4) === 0) {
                continue;
            }
            $lines[] = ($currencies[$id]->code ?? '').': '.money(ltrim($v, '-')).' '.(bccomp($v, '0', 4) > 0 ? __('credit') : __('debit'));
        }

        return implode("\n", $lines);
    }
}
