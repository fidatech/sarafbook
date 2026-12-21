<?php

namespace App\Livewire\Tenant\Hawalas;

use App\Models\Account;
use App\Models\Currency;
use App\Services\Ledger\Posting;
use App\Support\Lookups;
use InvalidArgumentException;
use Livewire\Component;

class Create extends Component
{
    public string $direction = 'out';

    public ?int $partnerId = null;

    public ?int $customerId = null;

    public ?int $currencyId = null;

    public string $amount = '';

    public string $commission = '';

    public string $funding = 'cash';

    public string $number = '';

    public string $sender_name = '';

    public string $sender_phone = '';

    public string $receiver_name = '';

    public string $receiver_phone = '';

    public string $destination = '';

    public string $notes = '';

    public function mount(): void
    {
        $this->direction = request('direction') === 'in' ? 'in' : 'out';
        $this->currencyId = Lookups::currencies()->first()?->id;
    }

    public function save(Posting $posting)
    {
        $amount = parse_amount($this->amount);
        $commission = parse_amount($this->commission) ?: '0';
        $this->validate([
            'partnerId' => ['required', 'exists:accounts,id'],
            'currencyId' => ['required', 'exists:currencies,id'],
            'customerId' => [$this->direction === 'out' && $this->funding === 'account' ? 'required' : 'nullable', 'exists:accounts,id'],
            'receiver_name' => ['required', 'string', 'max:150'],
            'number' => ['nullable', 'string', 'max:50'],
        ], [], ['partnerId' => __('partner saraf'), 'customerId' => __('account'), 'receiver_name' => __('receiver')]);
        if ($amount === '' || bccomp($amount, '0', 4) <= 0) {
            $this->addError('amount', __('Enter an amount greater than zero.'));

            return null;
        }

        $partner = Account::query()->findOrFail($this->partnerId);
        $currency = Currency::query()->findOrFail($this->currencyId);
        $details = $this->only(['number', 'sender_name', 'sender_phone', 'receiver_name', 'receiver_phone', 'destination', 'notes']);
        $details = array_map(fn ($v) => $v === '' ? null : $v, $details);

        try {
            $h = $this->direction === 'out'
                ? $posting->hawalaOut($partner, $currency, $amount, $commission, $this->funding, $this->customerId ? Account::query()->find($this->customerId) : null, $details)
                : $posting->hawalaIn($partner, $currency, $amount, $commission, $details);
        } catch (InvalidArgumentException $e) {
            $this->addError('amount', $e->getMessage());

            return null;
        }
        Lookups::forgetCounters();
        session()->flash('ok', __('Hawala saved.'));

        return $this->redirectRoute('hawalas.index', ['tab' => $this->direction === 'out' ? 'out' : 'pending'], navigate: true);
    }

    public function render()
    {
        return view('livewire.tenant.hawalas.create', [
            'currencies' => Lookups::currencies(),
            'partner' => $this->partnerId ? Account::query()->find($this->partnerId) : null,
            'customer' => $this->customerId ? Account::query()->find($this->customerId) : null,
            'total' => bcadd(parse_amount($this->amount) ?: '0', parse_amount($this->commission) ?: '0', 4),
            'cur' => Currency::query()->find($this->currencyId),
        ])->title(__('New hawala'))->layoutData(['back' => route('hawalas.index')]);
    }
}
