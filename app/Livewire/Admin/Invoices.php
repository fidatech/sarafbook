<?php

namespace App\Livewire\Admin;

use App\Models\Central\AdminLog;
use App\Models\Central\Invoice;
use App\Models\Plan;
use App\Models\Tenant;
use App\Services\Central\Billing;
use App\Support\Central\Staff;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Every invoice; make one for any client. Paying is done from the client's page or Payments. */
#[Layout('layouts::admin')]
class Invoices extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $q = '';

    public bool $showForm = false;

    public string $tenantId = '';

    public ?string $planId = null;

    public int $months = 12;

    public string $price = '';

    public string $note = '';

    public string $extraLabel = '';

    public string $extraAmount = '';

    public function mount(): void
    {
        $this->status = (string) request('status', $this->status);
    }

    public function updating($name): void
    {
        if (in_array($name, ['status', 'q'], true)) {
            $this->resetPage();
        }
    }

    public function updatedTenantId(): void
    {
        $plan = Tenant::query()->find($this->tenantId)?->subscription?->plan;
        if ($plan) {
            $this->planId = (string) $plan->id;
            $this->updatedPlanId();
        }
    }

    public function updatedPlanId(): void
    {
        if ($p = Plan::query()->find($this->planId)) {
            $this->price = (string) $p->price;
            $this->months = $p->period === 'month' ? 1 : 12;
        }
    }

    public function create(Billing $billing): void
    {
        abort_unless(Staff::allows(auth()->user(), 'billing.manage'), 403);
        $this->validate([
            'tenantId' => 'required|exists:tenants,id', 'planId' => 'nullable|exists:plans,id', 'months' => 'required|integer|min:1|max:60',
            'price' => 'required|numeric|min:0', 'note' => 'nullable|string|max:500', 'extraLabel' => 'nullable|string|max:120', 'extraAmount' => 'nullable|numeric|min:0',
        ]);
        $inv = $billing->invoice(Tenant::query()->findOrFail($this->tenantId), $this->planId ? (int) $this->planId : null, $this->months,
            number_format((float) $this->price, 2, '.', ''), $this->note ?: null, null, [['label' => $this->extraLabel, 'amount' => $this->extraAmount]]);
        $this->reset('showForm', 'tenantId', 'planId', 'price', 'note', 'extraLabel', 'extraAmount');
        $this->dispatch('toast', message: __('Invoice :n created.', ['n' => $inv->number]));
    }

    public function cancel(int $id): void
    {
        abort_unless(Staff::allows(auth()->user(), 'billing.manage'), 403);
        $inv = Invoice::query()->where('status', 'unpaid')->findOrFail($id);
        $inv->update(['status' => 'cancelled']);
        AdminLog::record('invoice.cancelled', $inv->number, $inv->tenant_id);
    }

    public function render()
    {
        $q = Invoice::query()->with('tenant')
            ->when($this->status !== '', fn ($w) => $w->where('status', $this->status))
            ->when($this->q !== '', fn ($w) => $w->where(fn ($w) => $w->where('number', 'like', "%{$this->q}%")->orWhereHas('tenant', fn ($t) => $t->where('name', 'like', "%{$this->q}%"))));

        return view('livewire.admin.invoices', [
            'rows' => (clone $q)->latest('id')->paginate(30),
            'sum' => (string) (clone $q)->sum('total'),
            'unpaid' => (string) Invoice::query()->where('status', 'unpaid')->sum('total'),
            'overdue' => Invoice::query()->where('status', 'unpaid')->where('due_on', '<', now()->toDateString())->count(),
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name']),
            'plans' => Plan::query()->orderBy('price')->get(),
            'canManage' => Staff::allows(auth()->user(), 'billing.manage'),
        ])->title(__('Invoices'))->layoutData(['icon' => 'file']);
    }
}
