<?php

namespace App\Livewire\Admin;

use App\Models\Tenant;
use App\Support\Central\Settings;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Subscriptions that end soon or have ended, so the staff can call and renew them; month by month ahead. */
#[Layout('layouts::admin')]
class Renewals extends Component
{
    #[Url(except: '60')]
    public string $days = '60';

    public function render()
    {
        $limit = now()->addDays((int) $this->days)->endOfDay();
        $tenants = Tenant::query()->with(['subscription.plan', 'domains', 'invoices' => fn ($q) => $q->where('status', 'unpaid')])->get()
            ->filter(fn ($t) => $t->subscription && $t->subscription->until());
        $expired = $tenants->filter(fn ($t) => $t->state() === 'expired')->sortByDesc(fn ($t) => $t->subscription->until()->timestamp);
        $coming = $tenants->filter(fn ($t) => $t->subscription->isUsable() && $t->subscription->until()->lte($limit))->sortBy(fn ($t) => $t->subscription->until()->timestamp);
        $year = collect(range(0, 11))->map(function ($i) use ($tenants) {
            $m = now()->startOfMonth()->addMonthsNoOverflow($i);
            $due = $tenants->filter(fn ($t) => $t->subscription->status === 'active' && $t->subscription->until()->format('Y-m') === $m->format('Y-m'));

            return ['month' => $m, 'count' => $due->count(), 'amount' => $due->sum(fn ($t) => (float) ($t->subscription->plan?->price ?? 0))];
        });

        return view('livewire.admin.renewals', ['expired' => $expired, 'coming' => $coming, 'year' => $year, 'warn' => (int) Settings::get('renewal_warning_days')])
            ->title(__('Renewals'))->layoutData(['icon' => 'undo']);
    }
}
