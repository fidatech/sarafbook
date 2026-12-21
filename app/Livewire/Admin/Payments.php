<?php

namespace App\Livewire\Admin;

use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Tenant;
use App\Services\Central\Billing;
use App\Support\Central\Staff;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Money received from clients, with receipts; record a payment for any client. */
#[Layout('layouts::admin')]
class Payments extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $method = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public bool $showForm = false;

    public string $tenantId = '';

    public ?string $invoiceId = null;

    public string $amount = '';

    public string $payMethod = 'cash';

    public string $paidOn = '';

    public int $months = 12;

    public string $reference = '';

    public string $note = '';

    public bool $bySeller = false;

    public function mount(): void
    {
        $this->paidOn = now()->toDateString();
    }

    public function updating($name): void
    {
        if (in_array($name, ['q', 'method', 'from', 'to'], true)) {
            $this->resetPage();
        }
    }

    public function updatedInvoiceId(): void
    {
        if ($inv = Invoice::query()->find($this->invoiceId)) {
            $this->amount = bcsub((string) $inv->total, $inv->paidAmount(), 2);
        }
    }

    public function save(Billing $billing): void
    {
        abort_unless(Staff::allows(auth()->user(), 'billing.manage'), 403);
        $this->validate([
            'tenantId' => 'required|exists:tenants,id', 'invoiceId' => 'nullable|exists:invoices,id', 'amount' => 'required|numeric|min:0.01',
            'payMethod' => ['required', Rule::in(array_keys(Payment::METHODS))], 'paidOn' => 'required|date', 'months' => 'required|integer|min:0|max:60',
            'reference' => 'nullable|string|max:120', 'note' => 'nullable|string|max:500',
        ]);
        $p = $billing->pay(Tenant::query()->findOrFail($this->tenantId), number_format((float) $this->amount, 2, '.', ''), $this->payMethod, $this->paidOn,
            $this->invoiceId ? (int) $this->invoiceId : null, $this->invoiceId ? 0 : $this->months, $this->reference ?: null, $this->note ?: null, $this->bySeller);
        $this->reset('showForm', 'tenantId', 'invoiceId', 'amount', 'reference', 'note', 'bySeller');
        $this->dispatch('toast', message: __('Payment :n recorded.', ['n' => $p->number]));
    }

    public function cancel(int $id, Billing $billing): void
    {
        abort_unless(Staff::allows(auth()->user(), 'billing.manage'), 403);
        $billing->cancel(Payment::query()->whereNull('cancelled_at')->findOrFail($id));
        $this->dispatch('toast', message: __('Payment cancelled.'));
    }

    public function render()
    {
        $q = Payment::query()->with(['tenant', 'seller', 'user'])
            ->when($this->q !== '', fn ($w) => $w->where(fn ($w) => $w->where('number', 'like', "%{$this->q}%")->orWhere('reference', 'like', "%{$this->q}%")->orWhereHas('tenant', fn ($t) => $t->where('name', 'like', "%{$this->q}%"))))
            ->when($this->method !== '', fn ($w) => $w->where('method', $this->method))
            ->when($this->from !== '', fn ($w) => $w->where('paid_on', '>=', $this->from))
            ->when($this->to !== '', fn ($w) => $w->where('paid_on', '<=', $this->to));
        $tenant = $this->tenantId ? Tenant::query()->with('seller')->find($this->tenantId) : null;

        return view('livewire.admin.payments', [
            'rows' => (clone $q)->latest('paid_on')->latest('id')->paginate(30),
            'sum' => (string) (clone $q)->whereNull('cancelled_at')->sum('amount'),
            'count' => (clone $q)->whereNull('cancelled_at')->count(),
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name']),
            'openInvoices' => $tenant ? $tenant->invoices()->where('status', 'unpaid')->get() : collect(),
            'formSeller' => $tenant?->seller,
            'canManage' => Staff::allows(auth()->user(), 'billing.manage'),
        ])->title(__('Payments'))->layoutData(['icon' => 'cash']);
    }
}
