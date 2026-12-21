<?php

namespace App\Livewire\Admin;

use App\Models\Central\AdminLog;
use App\Models\Central\Seller;
use App\Models\Central\SellerClaim;
use App\Services\Central\Billing;
use App\Support\Central\Staff;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Resellers: who sold what, what they earned, what they hold and what we owe them; their reported payments. */
#[Layout('layouts::admin')]
class Sellers extends Component
{
    public bool $showForm = false;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $commissionType = 'percent';

    public string $commissionValue = '20';

    public string $note = '';

    public ?int $rejecting = null;

    public string $reason = '';

    public function save(): void
    {
        abort_unless(Staff::allows(auth()->user(), 'billing.manage'), 403);
        $this->validate([
            'name' => 'required|string|max:150', 'phone' => 'nullable|string|max:40', 'email' => 'nullable|email|max:190|unique:sellers,email',
            'commissionType' => 'required|in:percent,flat', 'commissionValue' => 'required|numeric|min:0|max:100000', 'note' => 'nullable|string|max:500',
        ]);
        $s = Seller::query()->create([
            'name' => $this->name, 'phone' => $this->phone ?: null, 'email' => $this->email ? strtolower($this->email) : null,
            'commission_type' => $this->commissionType, 'commission_value' => $this->commissionValue, 'note' => $this->note ?: null,
        ]);
        AdminLog::record('seller.created', $s->name);
        $this->reset('showForm', 'name', 'phone', 'email', 'note');
        $this->redirectRoute('admin.sellers.show', $s, navigate: true);
    }

    public function confirm(int $id, Billing $billing): void
    {
        abort_unless(Staff::allows(auth()->user(), 'billing.manage'), 403);
        $p = $billing->confirmClaim(SellerClaim::query()->where('status', 'pending')->findOrFail($id));
        $this->dispatch('toast', message: __('Payment :n recorded.', ['n' => $p->number]));
    }

    public function reject(): void
    {
        abort_unless(Staff::allows(auth()->user(), 'billing.manage'), 403);
        $this->validate(['reason' => 'required|string|max:500']);
        $c = SellerClaim::query()->where('status', 'pending')->findOrFail($this->rejecting);
        $c->update(['status' => 'rejected', 'reason' => $this->reason, 'decided_by' => auth()->id(), 'decided_at' => now()]);
        AdminLog::record('seller.claim_rejected', $c->seller->name.' · $'.$c->amount, $c->tenant_id);
        $this->reset('rejecting', 'reason');
    }

    public function render()
    {
        $sellers = Seller::query()->withCount('tenants')->orderBy('name')->get();

        return view('livewire.admin.sellers', [
            'sellers' => $sellers->map(fn ($s) => ['s' => $s, 'a' => $s->account()]),
            'claims' => SellerClaim::query()->with(['seller', 'tenant', 'invoice'])->where('status', 'pending')->latest()->get(),
            'canManage' => Staff::allows(auth()->user(), 'billing.manage'),
        ])->title(__('Resellers'))->layoutData(['icon' => 'users']);
    }
}
