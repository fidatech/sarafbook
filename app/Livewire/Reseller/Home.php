<?php

namespace App\Livewire\Reseller;

use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Central\SellerClaim;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** A reseller's own page: his clients, the commission he earned, his account with us; he reports money he collected. */
#[Layout('layouts::reseller')]
class Home extends Component
{
    public bool $showClaim = false;

    public string $tenantId = '';

    public ?string $invoiceId = null;

    public string $amount = '';

    public string $method = 'cash';

    public string $paidOn = '';

    public string $reference = '';

    public string $note = '';

    public function mount(): void
    {
        $this->paidOn = now()->toDateString();
    }

    private function seller()
    {
        return auth('seller')->user();
    }

    public function updatedInvoiceId(): void
    {
        if ($inv = Invoice::query()->where('tenant_id', $this->tenantId)->find($this->invoiceId)) {
            $this->amount = bcsub((string) $inv->total, $inv->paidAmount(), 2);
        }
    }

    public function claim(): void
    {
        $s = $this->seller();
        $this->validate([
            'tenantId' => ['required', Rule::exists('tenants', 'id')->where('seller_id', $s->id)],
            'invoiceId' => ['nullable', Rule::exists('invoices', 'id')->where('tenant_id', $this->tenantId)],
            'amount' => 'required|numeric|min:0.01', 'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'paidOn' => 'required|date|before_or_equal:today', 'reference' => 'nullable|string|max:120', 'note' => 'nullable|string|max:500',
        ]);
        SellerClaim::query()->create([
            'seller_id' => $s->id, 'tenant_id' => $this->tenantId, 'invoice_id' => $this->invoiceId ?: null, 'amount' => $this->amount,
            'method' => $this->method, 'reference' => $this->reference ?: null, 'paid_on' => $this->paidOn, 'note' => $this->note ?: null,
        ]);
        $this->reset('showClaim', 'tenantId', 'invoiceId', 'amount', 'reference', 'note');
        $this->dispatch('toast', message: __('Sent. Fida will confirm it.'));
    }

    public function render()
    {
        $s = $this->seller();

        return view('livewire.reseller.home', [
            's' => $s, 'a' => $s->account(),
            'clients' => $s->tenants()->with(['subscription.plan', 'invoices' => fn ($q) => $q->where('status', 'unpaid')])->orderBy('name')->get(),
            'payments' => $s->payments()->valid()->with('tenant')->latest('paid_on')->limit(30)->get(),
            'settlements' => $s->settlements()->whereNull('cancelled_at')->latest('paid_on')->limit(20)->get(),
            'claims' => $s->claims()->with('tenant')->latest()->limit(20)->get(),
            'openInvoices' => $this->tenantId ? Invoice::query()->where('tenant_id', $this->tenantId)->where('status', 'unpaid')->get() : collect(),
        ])->title(__('My clients'));
    }
}
