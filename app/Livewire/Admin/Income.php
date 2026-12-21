<?php

namespace App\Livewire\Admin;

use App\Models\Central\Payment;
use App\Models\Central\SellerSettlement;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** What we received: by month, by method, by plan and by reseller, less resellers' commission. */
#[Layout('layouts::admin')]
class Income extends Component
{
    #[Url]
    public string $year = '';

    public function render()
    {
        $year = (int) ($this->year ?: now()->year);
        $base = Payment::query()->valid()->whereYear('payments.paid_on', $year);
        $byMonth = (clone $base)->selectRaw('MONTH(paid_on) m, SUM(amount) total, SUM(commission) commission, COUNT(*) n')->groupBy('m')->get()->keyBy('m');
        $months = collect(range(1, 12))->map(fn ($m) => [
            'label' => now()->setDate($year, $m, 1)->format('M'),
            'total' => (float) ($byMonth[$m]->total ?? 0), 'commission' => (float) ($byMonth[$m]->commission ?? 0), 'n' => (int) ($byMonth[$m]->n ?? 0),
        ]);
        $years = Payment::query()->valid()->selectRaw('YEAR(paid_on) y')->distinct()->orderByDesc('y')->pluck('y')->push(now()->year)->unique()->sortDesc()->values();

        return view('livewire.admin.income', [
            'y' => $year, 'years' => $years, 'months' => $months,
            'total' => $months->sum('total'), 'commission' => $months->sum('commission'),
            'paidOut' => (float) SellerSettlement::query()->whereNull('cancelled_at')->where('direction', 'out')->whereYear('paid_on', $year)->sum('amount'),
            'byMethod' => (clone $base)->selectRaw('method, SUM(amount) total, COUNT(*) n')->groupBy('method')->orderByDesc('total')->get(),
            'bySeller' => (clone $base)->leftJoin('sellers', 'sellers.id', '=', 'payments.seller_id')
                ->selectRaw('sellers.name, SUM(payments.amount) total, SUM(payments.commission) commission, COUNT(*) n')->groupBy('sellers.name')->orderByDesc('total')->get(),
            'byPlan' => (clone $base)->leftJoin('invoices', 'invoices.id', '=', 'payments.invoice_id')->leftJoin('plans', 'plans.id', '=', 'invoices.plan_id')
                ->selectRaw('plans.name, SUM(payments.amount) total, COUNT(*) n')->groupBy('plans.name')->orderByDesc('total')->get(),
            'topClients' => (clone $base)->join('tenants', 'tenants.id', '=', 'payments.tenant_id')
                ->selectRaw('tenants.id, tenants.name, SUM(payments.amount) total')->groupBy('tenants.id', 'tenants.name')->orderByDesc('total')->limit(10)->get(),
        ])->title(__('Income report'))->layoutData(['icon' => 'chart']);
    }
}
