<?php

namespace App\Livewire\Admin;

use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Central\SellerClaim;
use App\Models\Central\Ticket;
use App\Models\Tenant;
use App\Support\Central\Staff;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** How the service stands today: clients, money, renewals and support. */
#[Layout('layouts::admin')]
class Dashboard extends Component
{
    public function render()
    {
        $tenants = Tenant::query()->with(['subscription.plan', 'domains'])->get();
        $states = $tenants->groupBy(fn ($t) => $t->state())->map->count();
        $billing = Staff::allows(auth()->user(), 'billing.view');

        $months = collect(range(11, 0))->map(fn ($i) => now()->startOfMonth()->subMonthsNoOverflow($i));
        $byMonth = $billing ? Payment::query()->valid()->where('paid_on', '>=', $months->first()->toDateString())
            ->selectRaw("DATE_FORMAT(paid_on, '%Y-%m') ym, SUM(amount) total")->groupBy('ym')->pluck('total', 'ym') : collect();

        return view('livewire.admin.dashboard', [
            'total' => $tenants->count(),
            'states' => $states,
            'newThisMonth' => $tenants->filter(fn ($t) => $t->created_at && $t->created_at->gte(now()->startOfMonth()))->count(),
            'billing' => $billing,
            'thisMonth' => $billing ? (string) Payment::query()->valid()->where('paid_on', '>=', now()->startOfMonth()->toDateString())->sum('amount') : null,
            'thisYear' => $billing ? (string) Payment::query()->valid()->where('paid_on', '>=', now()->startOfYear()->toDateString())->sum('amount') : null,
            'unpaid' => $billing ? Invoice::query()->where('status', 'unpaid')->selectRaw('COUNT(*) n, COALESCE(SUM(total),0) total')->first() : null,
            'chart' => $months->map(fn ($m) => ['label' => $m->format('M'), 'year' => $m->format('Y'), 'value' => (float) ($byMonth[$m->format('Y-m')] ?? 0)]),
            'lastPayments' => $billing ? Payment::query()->valid()->with('tenant')->latest('paid_on')->latest('id')->limit(6)->get() : collect(),
            'attention' => $tenants->filter(fn ($t) => in_array($t->state(), ['ends_soon', 'expired', 'suspended'], true))
                ->sortBy(fn ($t) => $t->subscription?->until()?->timestamp ?? 0)->take(8),
            'tickets' => Staff::allows(auth()->user(), 'tickets') ? Ticket::query()->with('tenant')->where('status', 'open')->orderByRaw("priority = 'urgent' desc")->latest('last_message_at')->limit(6)->get() : null,
            'signups' => $tenants->where('review', 'new')->sortByDesc('created_at')->take(5),
            'claims' => $billing ? SellerClaim::query()->where('status', 'pending')->count() : 0,
        ])->title(__('Dashboard'))->layoutData(['icon' => 'home']);
    }
}
