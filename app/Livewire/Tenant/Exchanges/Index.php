<?php

namespace App\Livewire\Tenant\Exchanges;

use App\Models\Exchange;
use App\Models\Transaction;
use App\Services\Ledger\Posting;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $date = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function void(int $id): void
    {
        abort_unless(auth()->user()->can('exchanges.void'), 403);
        $ex = Exchange::query()->findOrFail($id);
        foreach ($ex->transactions()->where('status', Transaction::POSTED)->get() as $tx) {
            app(Posting::class)->void($tx);
        }
        $ex->update(['status' => 'voided']);
        $this->dispatch('toast', message: __('Exchange #:n deleted.', ['n' => $ex->number]));
    }

    public function render()
    {
        $base = Exchange::query()->where('status', 'posted')
            ->when($this->date !== '', fn ($w) => $w->whereBetween('posted_at', [$this->date.' 00:00:00', $this->date.' 23:59:59']));

        return view('livewire.tenant.exchanges.index', [
            'exchanges' => (clone $base)->with('account:id,name,number', 'buyCurrency:id,code', 'sellCurrency:id,code')
                ->orderByDesc('posted_at')->orderByDesc('id')->paginate(30),
            'profit' => auth()->user()->can('reports.profit') ? (string) (clone $base)->sum('profit_usd') : null,
            'count' => (clone $base)->count(),
        ])->title(__('Exchange'));
    }
}
