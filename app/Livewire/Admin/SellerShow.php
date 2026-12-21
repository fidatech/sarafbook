<?php

namespace App\Livewire\Admin;

use App\Models\Central\AdminLog;
use App\Models\Central\Payment;
use App\Models\Central\Seller;
use App\Models\Tenant;
use App\Services\Central\Billing;
use App\Support\Central\Staff;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** One reseller: details and sign-in, his clients, the payments he earned on, and settlements with him. */
#[Layout('layouts::admin')]
class SellerShow extends Component
{
    public Seller $seller;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $commissionType = 'percent';

    public string $commissionValue = '0';

    public bool $isActive = true;

    public string $note = '';

    public string $password = '';

    public string $assign = '';

    public bool $showSettle = false;

    public string $direction = 'out';

    public string $amount = '';

    public string $method = 'cash';

    public string $paidOn = '';

    public string $reference = '';

    public string $settleNote = '';

    public function mount(Seller $seller): void
    {
        $this->seller = $seller;
        $this->fill([
            'name' => $seller->name, 'phone' => (string) $seller->phone, 'email' => (string) $seller->email, 'commissionType' => $seller->commission_type,
            'commissionValue' => (string) $seller->commission_value, 'isActive' => $seller->is_active, 'note' => (string) $seller->note,
        ]);
        $this->paidOn = now()->toDateString();
    }

    private function must(): void
    {
        abort_unless(Staff::allows(auth()->user(), 'billing.manage'), 403);
    }

    public function save(): void
    {
        $this->must();
        $this->validate([
            'name' => 'required|string|max:150', 'phone' => 'nullable|string|max:40', 'email' => ['nullable', 'email', 'max:190', Rule::unique('sellers', 'email')->ignore($this->seller->id)],
            'commissionType' => 'required|in:percent,flat', 'commissionValue' => 'required|numeric|min:0', 'note' => 'nullable|string|max:500',
            'password' => 'nullable|string|min:8',
        ]);
        $this->seller->fill([
            'name' => $this->name, 'phone' => $this->phone ?: null, 'email' => $this->email ? strtolower($this->email) : null,
            'commission_type' => $this->commissionType, 'commission_value' => $this->commissionValue, 'is_active' => $this->isActive, 'note' => $this->note ?: null,
        ]);
        if ($this->password !== '') {
            $this->seller->password = $this->password;
        }
        $this->seller->save();
        AdminLog::record('seller.updated', $this->seller->name.($this->password !== '' ? ' (password)' : ''));
        $this->password = '';
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function assignClient(): void
    {
        abort_unless(Staff::allows(auth()->user(), 'clients.manage'), 403);
        $t = Tenant::query()->findOrFail($this->assign);
        $t->forceFill(['seller_id' => $this->seller->id])->save();
        AdminLog::record('seller.assigned', $this->seller->name, $t->id);
        $this->assign = '';
    }

    public function unassign(string $id): void
    {
        abort_unless(Staff::allows(auth()->user(), 'clients.manage'), 403);
        Tenant::query()->where('seller_id', $this->seller->id)->findOrFail($id)->forceFill(['seller_id' => null])->save();
    }

    public function settle(Billing $billing): void
    {
        $this->must();
        $this->validate([
            'direction' => 'required|in:in,out', 'amount' => 'required|numeric|min:0.01', 'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'paidOn' => 'required|date', 'reference' => 'nullable|string|max:120', 'settleNote' => 'nullable|string|max:500',
        ]);
        $billing->settle($this->seller, $this->direction, number_format((float) $this->amount, 2, '.', ''), $this->method, $this->paidOn, $this->reference ?: null, $this->settleNote ?: null);
        $this->reset('showSettle', 'amount', 'reference', 'settleNote');
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function cancelSettlement(int $id): void
    {
        $this->must();
        $s = $this->seller->settlements()->whereNull('cancelled_at')->findOrFail($id);
        $s->update(['cancelled_at' => now()]);
        AdminLog::record('seller.settlement_cancelled', $s->number);
    }

    public function render()
    {
        return view('livewire.admin.seller-show', [
            'a' => $this->seller->account(),
            'clients' => $this->seller->tenants()->with('subscription')->orderBy('name')->get(),
            'others' => Tenant::query()->whereNull('seller_id')->orderBy('name')->get(['id', 'name']),
            'payments' => $this->seller->payments()->with('tenant')->latest('paid_on')->limit(50)->get(),
            'settlements' => $this->seller->settlements()->latest('paid_on')->latest('id')->get(),
            'claims' => $this->seller->claims()->with('tenant')->latest()->limit(20)->get(),
            'canManage' => Staff::allows(auth()->user(), 'billing.manage'),
        ])->title($this->seller->name)->layoutData(['back' => route('admin.sellers'), 'backLabel' => __('Resellers'), 'icon' => 'users']);
    }
}
