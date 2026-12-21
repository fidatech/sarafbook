<?php

namespace App\Livewire\Tenant;

use App\Models\Currency;
use App\Models\ExchangeRate;
use Livewire\Component;

/**
 * Today's rates, one click away in the top bar. Everyone can read them; users who may manage rates
 * change them here too. The rows come with the page (two small queries), so the dialog opens at once in the browser.
 */
class Rates extends Component
{
    public bool $open = false;

    /** @var array<int,string> */
    public array $rates = [];

    public function mount(): void
    {
        // the boxes start empty: only a rate that is typed is a new price
        $this->rates = Currency::query()->where('is_active', true)->where('is_base', false)->pluck('id')->mapWithKeys(fn ($id) => [$id => ''])->all();
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('rates.manage'), 403);
        $this->resetErrorBag();
        $currencies = Currency::query()->where('is_active', true)->where('is_base', false)->get()->keyBy('id');
        $new = [];
        foreach ($currencies as $id => $c) {
            if (trim((string) ($this->rates[$id] ?? '')) === '') {
                continue;
            }
            $rate = parse_amount($this->rates[$id]);
            if ($rate === '' || bccomp($rate, '0', 8) <= 0) {
                $this->addError('rates.'.$id, __('Enter a rate greater than zero.'));

                continue;
            }
            if (bccomp($rate, (string) $c->rate_to_usd, 8) !== 0) {
                $new[$id] = $rate;
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }
        foreach ($new as $id => $rate) {
            $c = $currencies[$id];
            $c->update(['rate_to_usd' => $rate]);
            ExchangeRate::query()->create(['currency_id' => $id, 'rate' => $rate, 'effective_at' => now(), 'user_id' => auth()->id()]);
            activity('rates')->performedOn($c)->withProperties(['rate' => $rate])->log('rate changed');
        }
        $this->open = false;
        $this->mount();
        $this->dispatch('toast', message: $new ? trans_choice(':count rate saved.|:count rates saved.', count($new), ['count' => count($new)]) : __('No rate was changed.'));
        if ($new) {
            $this->redirect(request()->header('Referer') ?: route('dashboard'), navigate: true); // figures on the page use the new rates
        }
    }

    /** The other way round: how many dollars one unit is worth, to five significant digits. */
    public static function inverse(string $rate): string
    {
        $r = (float) $rate;
        if ($r <= 0) {
            return '0';
        }
        $v = 1 / $r;
        $decimals = max(2, 4 - (int) floor(log10($v)));

        return self::plain(number_format($v, min(8, $decimals), '.', ''));
    }

    public static function plain(string $rate): string
    {
        return str_contains($rate, '.') ? rtrim(rtrim($rate, '0'), '.') : $rate;
    }

    public function render()
    {

        $currencies = Currency::query()->where('is_active', true)->where('is_base', false)->orderBy('sort')->orderBy('id')->get();
        // the last two rates of each currency: the one in force and the one before it
        $history = ExchangeRate::query()->whereIn('currency_id', $currencies->pluck('id'))
            ->orderByDesc('effective_at')->orderByDesc('id')->limit(400)->get()->groupBy('currency_id');
        $rows = $currencies->map(function ($c) use ($history) {
            $h = $history[$c->id] ?? collect();
            $last = $h->first();
            $prev = $h->first(fn ($r) => bccomp((string) $r->rate, (string) $c->rate_to_usd, 8) !== 0);

            return ['currency' => $c, 'last' => $last, 'prev' => $prev ? (string) $prev->rate : null,
                'today' => (bool) $last?->effective_at->isToday(),
                'move' => $prev ? bccomp((string) $c->rate_to_usd, (string) $prev->rate, 8) : 0];
        });

        return view('livewire.tenant.rates', ['rows' => $rows, 'base' => Currency::query()->where('is_base', true)->first(),
            'canEdit' => auth()->user()->can('rates.manage')]);
    }
}
