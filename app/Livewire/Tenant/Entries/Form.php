<?php

namespace App\Livewire\Tenant\Entries;

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Services\Ledger\Posting;
use App\Support\Lookups;
use App\Support\WhatsApp;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Livewire\Component;

/**
 * The dialog for one credit (جمع), debit (بنام) or transfer. It is always on the page and opens in the browser,
 * so opening it, switching its kind or its currency never waits for the server; only choosing an account
 * (to fetch its balances) and saving do. Also edits a simple entry (void + repost).
 */
class Form extends Component
{
    public bool $open = false;

    public string $mode = 'entry';     // entry, transfer

    public string $side = 'credit';    // credit = جمع, debit = بنام

    public ?int $accountId = null;

    public ?int $toAccountId = null;

    public ?int $currencyId = null;

    public string $amount = '';

    public bool $cash = true;

    public string $description = '';

    public string $date = '';

    public ?int $editId = null;

    /** @var array<int,string> balances of the chosen account, per currency */
    public array $balances = [];

    /** On an account's own page the form is tied to that account. */
    public ?int $fixedAccount = null;

    public function mount(?int $fixedAccount = null): void
    {
        $this->fixedAccount = $fixedAccount;
        $this->side = request('side') === 'debit' ? 'debit' : 'credit';
        $this->mode = request('mode') === 'transfer' ? 'transfer' : 'entry';
        $this->accountId = $fixedAccount ?: (request()->integer('account') ?: null);
        $this->currencyId = request()->integer('c') ?: Lookups::currencies()->first()?->id;
        $this->date = now()->format('Y-m-d\TH:i');
        // links such as /entry?side=debit&account=5 open the form straight away
        $this->open = ! $fixedAccount && (request()->hasAny(['side', 'account']) || request('mode') === 'transfer');

        if (! $fixedAccount && ($id = request()->integer('edit'))) {
            abort_unless(auth()->user()->can('transactions.edit'), 403);
            $tx = Transaction::query()->with('lines.account')->findOrFail($id);
            abort_unless($tx->status === Transaction::POSTED && in_array($tx->type, ['deposit', 'withdrawal', 'transfer'], true) && $tx->lines->count() === 2, 422);
            $this->editId = $tx->id;
            $this->description = (string) $tx->description;
            $this->date = $tx->posted_at->format('Y-m-d\TH:i');
            if ($tx->type === 'transfer') {
                $from = $tx->lines->first(fn ($l) => bccomp((string) $l->debit, '0', 4) > 0);
                $to = $tx->lines->first(fn ($l) => bccomp((string) $l->credit, '0', 4) > 0);
                $this->mode = 'transfer';
                $this->accountId = $from->account_id;
                $this->toAccountId = $to->account_id;
                $this->currencyId = $from->currency_id;
                $this->amount = money($from->debit, 4);
            } else {
                $main = $tx->lines->first(fn ($l) => ! $l->account->is_system) ?? $tx->lines->first();
                $other = $tx->lines->first(fn ($l) => $l->id !== $main->id);
                $this->mode = 'entry';
                $this->accountId = $main->account_id;
                $this->currencyId = $main->currency_id;
                $this->side = bccomp((string) $main->credit, '0', 4) > 0 ? 'credit' : 'debit';
                $this->amount = money($this->side === 'credit' ? $main->credit : $main->debit, 4);
                $this->cash = $other->account->system_key === Account::CASH;
            }
            $this->open = true;
        }
        $this->loadBalances();
    }

    public function updatedAccountId(): void
    {
        $this->loadBalances();
    }

    private function loadBalances(): void
    {
        $account = $this->accountId ? Account::query()->find($this->accountId) : null;
        $this->balances = $account ? array_map('strval', Lookups::balances($account)) : [];
    }

    public function save(Posting $posting, bool $again = false)
    {
        abort_unless(auth()->user()->can($this->editId ? 'transactions.edit' : 'transactions.create'), 403);
        $this->mode = $this->mode === 'transfer' ? 'transfer' : 'entry';
        $this->side = $this->side === 'debit' ? 'debit' : 'credit';
        $amount = parse_amount($this->amount);
        // the browser may already have closed the dialog (it does for a complete entry): anything wrong opens it again
        $this->open = true;
        $this->validate([
            'accountId' => ['required', 'exists:accounts,id'],
            'toAccountId' => [$this->mode === 'transfer' ? 'required' : 'nullable', 'exists:accounts,id', 'different:accountId'],
            'currencyId' => ['required', 'exists:currencies,id'],
            'amount' => ['required', function ($a, $v, $fail) use ($amount) {
                if ($amount === '' || bccomp($amount, '0', 4) <= 0) {
                    $fail(__('Enter an amount greater than zero.'));
                }
            }],
            'description' => ['nullable', 'string', 'max:500'],
            'date' => ['required', 'date', 'before_or_equal:'.now()->addDay()->toDateString()],
        ], [], ['accountId' => __('account'), 'toAccountId' => __('receiving account')]);

        $account = Account::query()->findOrFail($this->accountId);
        $currency = Currency::query()->findOrFail($this->currencyId);
        $postedAt = Carbon::parse($this->date);
        if ($postedAt->isSameMinute(now()) || $postedAt->gt(now())) {
            $postedAt = now();
        }

        try {
            if ($this->editId) {
                $old = Transaction::query()->findOrFail($this->editId);
                $tx = $this->mode === 'transfer'
                    ? $posting->editTransfer($old, $account, Account::query()->findOrFail($this->toAccountId), $currency, $amount, $this->description ?: null, $postedAt)
                    : $posting->editEntry($old, $account, $currency, $amount, $this->side, $this->cash, $this->description ?: null, $postedAt);
                session()->flash('ok', __('Transaction updated (#:n).', ['n' => $tx->number]));

                return $this->redirectRoute('accounts.show', ['account' => $account, 'c' => $currency->id], navigate: true);
            }

            if ($this->mode === 'transfer') {
                $to = Account::query()->findOrFail($this->toAccountId);
                $tx = $posting->transfer($account, $to, $currency, $amount, $this->description ?: null, $postedAt);
            } else {
                $tx = $posting->entry($account, $currency, $amount, $this->side, $this->cash, $this->description ?: null, $postedAt);
            }
        } catch (InvalidArgumentException $e) {
            $this->addError('amount', $e->getMessage());

            return null;
        }

        $this->reset('amount', 'description');
        if ($this->fixedAccount) {
            $this->accountId = $this->fixedAccount;
        }
        $this->date = now()->format('Y-m-d\TH:i');
        $this->open = $again;
        $this->loadBalances();
        $this->dispatch('toast', message: __('Saved as #:n.', ['n' => $tx->number]));
        // the page behind lists it and offers the slip and WhatsApp
        $this->dispatch('entry-saved', last: ['id' => $tx->id, 'wa' => (bool) WhatsApp::number($account->whatsapp ?: $account->phone), 'number' => $tx->number,
            'account' => $account->id, 'name' => $account->name, 'currency' => $currency->id]);

        return null;
    }

    public function render()
    {
        return view('livewire.tenant.entries.form', [
            'account' => $this->accountId ? Account::query()->find($this->accountId) : null,
            'to' => $this->toAccountId ? Account::query()->find($this->toAccountId) : null,
            'currencies' => Lookups::currencies(),
        ]);
    }
}
