<?php

namespace App\Livewire\Tenant\Reports;

use App\Models\Transaction;
use App\Models\User;
use App\Services\Ledger\Posting;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Two reports from the history that the ledger keeps: deleted entries (who deleted what, when and why, with a way
 * back), and updated entries (what an entry was before it was changed and what it is now). The route decides which.
 */
class Changes extends Component
{
    use WithPagination;

    public string $kind = 'deleted';     // deleted, updated

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(except: '')]
    public string $user = '';

    #[Url(except: '')]
    public string $q = '';

    public function mount(string $kind = 'deleted'): void
    {
        $this->kind = $kind === 'updated' ? 'updated' : 'deleted';
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function restore(int $id, Posting $posting): void
    {
        abort_unless(auth()->user()->can('transactions.void'), 403);
        $tx = Transaction::query()->where('status', Transaction::VOIDED)->findOrFail($id);
        abort_if(str_starts_with((string) $tx->void_reason, 'edited'), 422);
        $posting->restore($tx);
        $this->dispatch('toast', message: __('Transaction #:n restored.', ['n' => $tx->number]));
    }

    public function render()
    {
        $day = function (string $d, bool $end): ?Carbon {
            try {
                return $d === '' ? null : ($end ? Carbon::parse($d)->endOfDay() : Carbon::parse($d)->startOfDay());
            } catch (\Throwable) {
                return null;
            }
        };
        $q = trim($this->q);
        $rows = Transaction::query()->withSummary()->with('voider:id,name')
            ->where('status', Transaction::VOIDED)
            ->when($this->kind === 'updated', fn ($w) => $w->where('void_reason', 'like', 'edited%'), fn ($w) => $w->where(fn ($w) => $w->whereNull('void_reason')->orWhere('void_reason', 'not like', 'edited%')))
            ->when($day($this->from, false), fn ($w, $d) => $w->where('voided_at', '>=', $d))
            ->when($day($this->to, true), fn ($w, $d) => $w->where('voided_at', '<=', $d))
            ->when($this->user !== '', fn ($w) => $w->where('voided_by', (int) $this->user))
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('description', 'like', "%{$q}%")->orWhere('void_reason', 'like', "%{$q}%")
                ->orWhereHas('lines', fn ($l) => $l->whereHas('account', fn ($a) => $a->where('name', 'like', "%{$q}%")))
                ->when(ctype_digit($q), fn ($w) => $w->orWhere('number', $q))))
            ->orderByDesc('voided_at')->orderByDesc('id')->paginate(40);

        // an updated entry points at its replacement: "edited → #123"
        $replacements = collect();
        if ($this->kind === 'updated') {
            $numbers = $rows->getCollection()->map(fn ($t) => (int) preg_replace('/\D+/', '', (string) strstr((string) $t->void_reason, '#')))->filter()->all();
            $replacements = Transaction::query()->withSummary()->whereIn('number', $numbers)->get()->keyBy('number');
        }

        return view('livewire.tenant.reports.changes', [
            'rows' => $rows, 'replacements' => $replacements, 'updated' => $this->kind === 'updated',
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ])->title($this->kind === 'updated' ? __('Updated entries') : __('Deleted entries'));
    }
}
