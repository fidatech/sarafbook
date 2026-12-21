<?php

namespace App\Livewire\Tenant\Settings;

use App\Models\Currency;
use App\Models\ExchangeRate;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Currencies and their rates (units per 1 USD). The rates value balances and exchange profit in USD. */
class Currencies extends Component
{
    /** @var array<int,string> */
    public array $rates = [];

    public bool $adding = false;

    public string $code = '';

    public string $symbol = '';

    public string $name_ps = '';

    public string $name_fa = '';

    public string $name_en = '';

    public string $rate = '';

    public function mount(): void
    {
        $this->loadRates();
    }

    private function loadRates(): void
    {
        $this->rates = Currency::query()->pluck('rate_to_usd', 'id')->map(fn ($r) => rtrim(rtrim((string) $r, '0'), '.'))->all();
    }

    public function saveRate(int $id): void
    {
        abort_unless(auth()->user()->can('rates.manage'), 403);
        $c = Currency::query()->findOrFail($id);
        $rate = parse_amount($this->rates[$id] ?? '');
        if ($c->is_base) {
            return;
        }
        if ($rate === '' || bccomp($rate, '0', 8) <= 0) {
            $this->addError('rates.'.$id, __('Enter a rate greater than zero.'));

            return;
        }
        $c->update(['rate_to_usd' => $rate]);
        ExchangeRate::query()->create(['currency_id' => $c->id, 'rate' => $rate, 'effective_at' => now(), 'user_id' => auth()->id()]);
        activity('rates')->performedOn($c)->withProperties(['rate' => $rate])->log('rate changed');
        $this->dispatch('toast', message: __(':code rate saved.', ['code' => $c->code]));
    }

    public function toggle(int $id): void
    {
        abort_unless(auth()->user()->can('currencies.manage'), 403);
        $c = Currency::query()->findOrFail($id);
        abort_if($c->is_base, 422);
        $c->update(['is_active' => ! $c->is_active]);
    }

    public function move(int $id, int $dir): void
    {
        abort_unless(auth()->user()->can('currencies.manage'), 403);
        $list = Currency::query()->orderByDesc('is_base')->orderBy('sort')->orderBy('id')->get()->values();
        $i = $list->search(fn ($c) => $c->id === $id);
        $j = $i + $dir;
        if ($i === false || $j < 0 || $j >= $list->count() || $list[$j]->is_base || $list[$i]->is_base) {
            return;
        }
        $items = $list->all();
        [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        foreach ($items as $n => $c) {
            $c->update(['sort' => $n]);
        }
    }

    public function add(): void
    {
        abort_unless(auth()->user()->can('currencies.manage'), 403);
        $this->code = strtoupper(trim($this->code));
        $data = $this->validate([
            'code' => ['required', 'alpha', 'size:3', Rule::unique('currencies', 'code')],
            'symbol' => 'nullable|string|max:10',
            'name_ps' => 'nullable|string|max:50', 'name_fa' => 'nullable|string|max:50', 'name_en' => 'required|string|max:50',
            'rate' => 'required',
        ]);
        $rate = parse_amount($this->rate);
        if ($rate === '' || bccomp($rate, '0', 8) <= 0) {
            $this->addError('rate', __('Enter a rate greater than zero.'));

            return;
        }
        $c = Currency::query()->create(['code' => $data['code'], 'symbol' => $data['symbol'] ?: null, 'name_ps' => $data['name_ps'] ?: null,
            'name_fa' => $data['name_fa'] ?: null, 'name_en' => $data['name_en'], 'rate_to_usd' => $rate, 'sort' => (int) Currency::query()->max('sort') + 1]);
        ExchangeRate::query()->create(['currency_id' => $c->id, 'rate' => $rate, 'effective_at' => now(), 'user_id' => auth()->id()]);
        $this->reset('adding', 'code', 'symbol', 'name_ps', 'name_fa', 'name_en', 'rate');
        $this->loadRates();
        $this->dispatch('toast', message: __('Currency added.'));
    }

    public function render()
    {
        return view('livewire.tenant.settings.currencies', [
            'currencies' => Currency::query()->orderByDesc('is_base')->orderBy('sort')->orderBy('id')->get(),
            'history' => ExchangeRate::query()->with('currency:id,code')->latest('effective_at')->limit(10)->get(),
        ])->title(__('Currencies & rates'))->layoutData(['back' => route('administration')]);
    }
}
