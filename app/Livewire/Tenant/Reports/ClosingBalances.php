<?php

namespace App\Livewire\Tenant\Reports;

use App\Models\ClosingBalance;
use App\Support\Lookups;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** The closing balances saved from the dashboard: what each currency stood at, at the moment it was closed. */
class ClosingBalances extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(as: 'c', except: '')]
    public string $currency = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function remove(int $id): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);
        ClosingBalance::query()->whereKey($id)->delete();
        $this->dispatch('toast', message: __('Closing balance deleted.'));
    }

    /** @param  array{from?:?string,to?:?string,currency?:?string}  $f */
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

        return ClosingBalance::query()->with('currency:id,code,name_en,name_fa,name_ps', 'user:id,name')
            ->when($from, fn ($w) => $w->where('closed_at', '>=', $from))
            ->when($to, fn ($w) => $w->where('closed_at', '<=', $to))
            ->when((int) ($f['currency'] ?? 0), fn ($w) => $w->where('currency_id', (int) $f['currency']))
            ->orderByDesc('closed_at')->orderByDesc('id');
    }

    public function render()
    {
        return view('livewire.tenant.reports.closing-balances', [
            'rows' => self::filtered(['from' => $this->from, 'to' => $this->to, 'currency' => $this->currency])->paginate(50),
            'currencies' => Lookups::currencies(false),
            'canDelete' => auth()->user()->can('settings.manage'),
            'query' => array_filter(['from' => $this->from, 'to' => $this->to, 'c' => $this->currency]),
        ])->title(__('Closing balances'));
    }
}
