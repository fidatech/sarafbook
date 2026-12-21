<?php

namespace App\Livewire\Tenant\Hawalas;

use App\Models\Account;
use App\Models\Hawala;
use App\Services\Ledger\Posting;
use App\Support\Lookups;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Hawalas in three lists: pending (every hawala still waiting, whatever its date), outgoing and all
 * (both start on today). Each list filters by dates, currency and saraf.
 */
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'pending';      // pending, out, in, all

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(as: 'c', except: '')]
    public string $currency = '';

    #[Url(except: '')]
    public string $saraf = '';

    public ?int $payId = null;

    public string $payFunding = 'cash';

    public ?int $payAccountId = null;

    public function mount(): void
    {
        if (! in_array($this->tab, ['pending', 'out', 'in', 'all'], true)) {
            $this->tab = 'pending';
        }
        if (! request()->hasAny(['from', 'to'])) {
            $this->defaultDates();
        }
    }

    /** Outgoing and all start on today; pending shows everything that waits. */
    private function defaultDates(): void
    {
        $this->from = $this->to = $this->tab === 'pending' ? '' : now()->toDateString();
    }

    public function show(string $tab): void
    {
        $this->tab = in_array($tab, ['pending', 'out', 'in', 'all'], true) ? $tab : 'pending';
        $this->defaultDates();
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
        $this->reset('q', 'currency', 'saraf');
        $this->defaultDates();
        $this->resetPage();
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function startPay(int $id): void
    {
        $this->payId = $id;
        $this->payFunding = 'cash';
        $this->payAccountId = null;
    }

    public function pay(Posting $posting): void
    {
        abort_unless(auth()->user()->can('hawalas.pay'), 403);
        $h = Hawala::query()->findOrFail($this->payId);
        try {
            $posting->payHawala($h, $this->payFunding, $this->payAccountId ? Account::query()->find($this->payAccountId) : null);
        } catch (InvalidArgumentException $e) {
            $this->addError('pay', $e->getMessage());

            return;
        }
        Lookups::forgetCounters();
        $this->payId = null;
        $this->dispatch('toast', message: $h->direction === 'in' ? __('Hawala paid.') : __('Hawala confirmed.'));
    }

    public function cancel(int $id, Posting $posting): void
    {
        abort_unless(auth()->user()->can('hawalas.cancel'), 403);
        try {
            $posting->cancelHawala(Hawala::query()->findOrFail($id), 'hawala cancelled');
        } catch (InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage());

            return;
        }
        Lookups::forgetCounters();
        $this->dispatch('toast', message: __('Hawala cancelled.'));
    }

    private function day(string $date, bool $end): ?Carbon
    {
        try {
            return $date === '' ? null : ($end ? Carbon::parse($date)->endOfDay() : Carbon::parse($date)->startOfDay());
        } catch (\Throwable) {
            return null;
        }
    }

    public function render()
    {
        $q = trim($this->q);
        $from = $this->day($this->from, false);
        $to = $this->day($this->to, true);
        $base = Hawala::query()
            ->when($this->tab === 'pending', fn ($w) => $w->where('status', 'pending'))
            ->when($this->tab === 'out', fn ($w) => $w->where('direction', 'out'))
            ->when($this->tab === 'in', fn ($w) => $w->where('direction', 'in')->where('status', 'paid'))   // received and paid out
            ->when($from, fn ($w) => $w->where('posted_at', '>=', $from))
            ->when($to, fn ($w) => $w->where('posted_at', '<=', $to))
            ->when($this->currency !== '', fn ($w) => $w->where('currency_id', (int) $this->currency))
            ->when($this->saraf !== '', fn ($w) => $w->where('partner_account_id', (int) $this->saraf))
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('number', $q)->orWhere('sender_name', 'like', "%{$q}%")
                ->orWhere('receiver_name', 'like', "%{$q}%")->orWhere('receiver_phone', 'like', "%{$q}%")));

        $currencies = Lookups::currencies(false)->keyBy('id');
        $totals = (clone $base)->where('status', '!=', 'cancelled')->selectRaw('currency_id, direction, COUNT(*) n, SUM(amount) total, SUM(commission) commission')
            ->groupBy('currency_id', 'direction')->get()->groupBy('currency_id')
            ->map(fn ($g, $cid) => ['currency' => $currencies[$cid] ?? null, 'in' => $g->firstWhere('direction', 'in'), 'out' => $g->firstWhere('direction', 'out')])
            ->filter(fn ($r) => $r['currency'])->values();

        return view('livewire.tenant.hawalas.index', [
            'hawalas' => $base->with('partner:id,name,number', 'customer:id,name', 'currency:id,code', 'creator:id,name')->orderByDesc('posted_at')->orderByDesc('id')->paginate(30),
            'totals' => $totals,
            'pending' => Hawala::query()->where('status', 'pending')->count(),
            'currencies' => Lookups::currencies(),
            'sarafs' => Account::query()->where(fn ($w) => $w->where('type', 'saraf')->orWhereIn('id', Hawala::query()->select('partner_account_id')->distinct()))
                ->where('is_system', false)->orderBy('name')->get(['id', 'name', 'number']),
            'filtered' => $q !== '' || $this->currency !== '' || $this->saraf !== '',
            'paying' => $this->payId ? Hawala::query()->with('currency', 'partner')->find($this->payId) : null,
            'payAccount' => $this->payAccountId ? Account::query()->find($this->payAccountId) : null,
        ])->title(__('Hawala'));
    }
}
