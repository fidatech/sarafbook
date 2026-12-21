<?php

namespace App\Livewire\Admin;

use App\Models\Central\Payment;
use App\Models\Plan;
use App\Models\Tenant;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Every client's subscription: plan, price, until when, what they paid in all and their last payment. */
#[Layout('layouts::admin')]
class Subscriptions extends Component
{
    #[Url(except: '')]
    public string $plan = '';

    public function render()
    {
        $tenants = Tenant::query()->with(['subscription.plan', 'domains'])->orderBy('name')->get()
            ->when($this->plan !== '', fn ($c) => $c->filter(fn ($t) => (string) $t->subscription?->plan_id === $this->plan));
        $paid = Payment::query()->valid()->selectRaw('tenant_id, SUM(amount) total, MAX(paid_on) last')->groupBy('tenant_id')->get()->keyBy('tenant_id');
        $plans = Plan::query()->orderBy('price')->get();
        // what the paying clients bring in a year, at their plan's price
        $yearly = $tenants->filter(fn ($t) => $t->state() !== 'expired' && $t->subscription?->status === 'active' && $t->subscription?->plan)
            ->reduce(fn ($c, $t) => $c + (float) $t->subscription->plan->price * ($t->subscription->plan->period === 'month' ? 12 : 1), 0.0);

        return view('livewire.admin.subscriptions', [
            'rows' => $tenants->values(), 'paid' => $paid, 'plans' => $plans, 'yearly' => $yearly,
            'byPlan' => $tenants->groupBy(fn ($t) => $t->subscription?->plan_id ?? 0)->map->count(),
        ])->title(__('Subscriptions'))->layoutData(['icon' => 'clock']);
    }
}
