<?php

namespace App\Livewire\Tenant\Exchanges;

use App\Models\Account;
use App\Models\Currency;
use App\Services\Ledger\Posting;
use App\Support\Lookups;
use InvalidArgumentException;
use Livewire\Component;

/**
 * Currency exchange. The rate is written the way sarafs say it: 1 of the stronger currency = X of the other
 * (1 USD = 69.4 AFN), whichever side the customer is on.
 */
class Create extends Component
{
    public string $settlement = 'cash';

    public ?int $accountId = null;

    public ?int $buyId = null;      // the customer gives us

    public ?int $sellId = null;     // the customer receives

    public string $buyAmount = '';

    public string $sellAmount = '';

    public string $rate = '';

    public string $description = '';

    public string $lastEdited = 'buy';

    public function mount(): void
    {
        $cs = Lookups::currencies();
        $this->buyId = $cs->firstWhere('code', 'USD')?->id ?? $cs->first()?->id;
        $this->sellId = $cs->firstWhere('code', 'AFN')?->id ?? $cs->skip(1)->first()?->id;
        $this->accountId = request()->integer('account') ?: null;
        if ($this->accountId) {
            $this->settlement = 'account';
        }
        $this->suggestRate();
    }

    private function pair(): array
    {
        $buy = Currency::query()->find($this->buyId);
        $sell = Currency::query()->find($this->sellId);

        return [$buy, $sell];
    }

    /** True when the currency the customer gives is the stronger one (fewer units per USD). */
    private function buyIsStrong(Currency $buy, Currency $sell): bool
    {
        return bccomp((string) $buy->rate_to_usd, (string) $sell->rate_to_usd, 8) <= 0;
    }

    public function suggestRate(): void
    {
        [$buy, $sell] = $this->pair();
        if (! $buy || ! $sell || $buy->is($sell)) {
            return;
        }
        [$strong, $weak] = $this->buyIsStrong($buy, $sell) ? [$buy, $sell] : [$sell, $buy];
        $r = bcdiv((string) $weak->rate_to_usd, (string) $strong->rate_to_usd ?: '1', 6);
        $this->rate = rtrim(rtrim($r, '0'), '.');
        $this->recalc();
    }

    public function swap(): void
    {
        [$this->buyId, $this->sellId] = [$this->sellId, $this->buyId];
        [$this->buyAmount, $this->sellAmount] = [$this->sellAmount, $this->buyAmount];
        $this->suggestRate();
    }

    public function updated(string $field): void
    {
        if (in_array($field, ['buyId', 'sellId'], true)) {
            if ($this->buyId === $this->sellId) {
                $this->sellId = Lookups::currencies()->firstWhere('id', '!=', $this->buyId)?->id;
            }
            $this->suggestRate();
        }
        if ($field === 'buyAmount' || $field === 'sellAmount') {
            $this->lastEdited = $field === 'buyAmount' ? 'buy' : 'sell';
            $this->recalc();
        }
        if ($field === 'rate') {
            $this->recalc();
        }
    }

    private function recalc(): void
    {
        [$buy, $sell] = $this->pair();
        $rate = parse_amount($this->rate);
        if (! $buy || ! $sell || $rate === '' || bccomp($rate, '0', 8) <= 0) {
            return;
        }
        $strongGives = $this->buyIsStrong($buy, $sell);
        if ($this->lastEdited === 'buy' && ($b = parse_amount($this->buyAmount)) !== '') {
            $v = $strongGives ? bcmul($b, $rate, 4) : bcdiv($b, $rate, 4);
            $this->sellAmount = money($v, max(2, (int) $sell->decimals));
        } elseif ($this->lastEdited === 'sell' && ($s = parse_amount($this->sellAmount)) !== '') {
            $v = $strongGives ? bcdiv($s, $rate, 4) : bcmul($s, $rate, 4);
            $this->buyAmount = money($v, max(2, (int) $buy->decimals));
        }
    }

    public function save(Posting $posting)
    {
        $buyAmount = parse_amount($this->buyAmount);
        $sellAmount = parse_amount($this->sellAmount);
        $this->validate([
            'buyId' => ['required', 'exists:currencies,id'],
            'sellId' => ['required', 'exists:currencies,id', 'different:buyId'],
            'accountId' => [$this->settlement === 'account' ? 'required' : 'nullable', 'exists:accounts,id'],
            'settlement' => ['in:cash,account'],
        ]);
        if ($buyAmount === '' || $sellAmount === '') {
            $this->addError('buyAmount', __('Enter both amounts.'));

            return null;
        }

        [$buy, $sell] = $this->pair();
        try {
            $ex = $posting->exchange($this->accountId ? Account::query()->find($this->accountId) : null, $buy, $buyAmount, $sell, $sellAmount, $this->settlement, parse_amount($this->rate) ?: null, $this->description ?: null);
        } catch (InvalidArgumentException $e) {
            $this->addError('buyAmount', $e->getMessage());

            return null;
        }

        session()->flash('ok', __('Exchange #:n saved.', ['n' => $ex->number]));

        return $this->redirectRoute('exchanges.index', navigate: true);
    }

    public function render()
    {
        [$buy, $sell] = $this->pair();
        $profit = null;
        if ($buy && $sell && ($b = parse_amount($this->buyAmount)) !== '' && ($s = parse_amount($this->sellAmount)) !== '') {
            $profit = bcsub($buy->toUsd($b), $sell->toUsd($s), 4);
        }
        $strong = $buy && $sell ? ($this->buyIsStrong($buy, $sell) ? $buy : $sell) : null;
        $weak = $strong ? ($strong->is($buy) ? $sell : $buy) : null;

        return view('livewire.tenant.exchanges.create', [
            'currencies' => Lookups::currencies(),
            'account' => $this->accountId ? Account::query()->find($this->accountId) : null,
            'buy' => $buy, 'sell' => $sell, 'strong' => $strong, 'weak' => $weak, 'profit' => $profit,
        ])->title(__('New exchange'))->layoutData(['back' => route('exchanges.index')]);
    }
}
