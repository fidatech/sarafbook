<?php

namespace App\Livewire\Tenant\Accounts;

use App\Models\Account;
use App\Models\Currency;
use App\Services\Ledger\Posting;
use App\Support\Lookups;
use InvalidArgumentException;
use Livewire\Component;

/**
 * Exchange inside one account: the holder turns part of the balance of one currency into another
 * (100 USD of the balance become 6,680 AFN of the balance). No cash moves. The dialog opens and
 * works out the amounts in the browser; only saving goes to the server.
 */
class ExchangeForm extends Component
{
    public Account $account;

    public bool $open = false;

    public ?int $fromId = null;      // the currency the account gives

    public ?int $toId = null;        // the currency the account receives

    public string $fromAmount = '';

    public string $toAmount = '';

    public string $rate = '';

    public string $description = '';

    /** @var array<int,string> */
    public array $balances = [];

    public function mount(Account $account): void
    {
        $this->account = $account;
        $cs = Lookups::currencies();
        $this->fromId = $cs->firstWhere('code', 'USD')?->id ?? $cs->first()?->id;
        $this->toId = $cs->firstWhere('code', 'AFN')?->id ?? $cs->firstWhere('id', '!=', $this->fromId)?->id;
        $this->balances = array_map('strval', Lookups::balances($account));
    }

    public function save(Posting $posting): void
    {
        abort_unless(auth()->user()->can('exchanges.create'), 403);
        $this->open = true;     // the browser closes a complete form at once; anything wrong opens it again
        $from = parse_amount($this->fromAmount);
        $to = parse_amount($this->toAmount);
        $this->validate([
            'fromId' => ['required', 'exists:currencies,id'],
            'toId' => ['required', 'exists:currencies,id', 'different:fromId'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [], ['fromId' => __('currency'), 'toId' => __('currency')]);
        if ($from === '' || $to === '' || bccomp($from, '0', 4) <= 0 || bccomp($to, '0', 4) <= 0) {
            $this->addError('fromAmount', __('Enter both amounts.'));

            return;
        }
        try {
            $ex = $posting->exchange($this->account, Currency::query()->findOrFail($this->fromId), $from, Currency::query()->findOrFail($this->toId), $to,
                'account', parse_amount($this->rate) ?: null, $this->description ?: null);
        } catch (InvalidArgumentException $e) {
            $this->addError('fromAmount', $e->getMessage());

            return;
        }
        $this->reset('fromAmount', 'toAmount', 'description');
        $this->open = false;
        $this->balances = array_map('strval', Lookups::balances($this->account));
        $this->dispatch('toast', message: __('Exchange #:n saved.', ['n' => $ex->number]));
        $this->dispatch('entry-saved', last: null);
    }

    public function render()
    {
        return view('livewire.tenant.accounts.exchange-form', ['currencies' => Lookups::currencies()]);
    }
}
