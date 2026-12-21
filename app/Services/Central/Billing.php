<?php

namespace App\Services\Central;

use App\Models\Central\AdminLog;
use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Central\Seller;
use App\Models\Central\SellerClaim;
use App\Models\Central\SellerSettlement;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\Central\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Money with the clients: invoices, payments (which extend the subscription and earn the reseller his
 * commission), and the reseller's settlements and claims. All in US dollars.
 */
class Billing
{
    public static function number(string $prefix, string $model): string
    {
        $year = now()->format('y');
        $last = $model::query()->where('number', 'like', "{$prefix}{$year}-%")->orderByDesc('id')->value('number');
        $n = $last ? (int) substr($last, strlen($prefix) + 3) + 1 : 1;

        return $prefix.$year.'-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    /** An invoice for the next period of a client's plan (or the given months and price). */
    public function invoice(Tenant $tenant, ?int $planId, int $months, string $price, ?string $note = null, ?string $from = null, array $extraLines = []): Invoice
    {
        $plan = $planId ? Plan::query()->find($planId) : null;
        $sub = $tenant->subscription;
        $start = $from ? Carbon::parse($from) : collect([$sub?->until(), now()])->filter()->max()->copy();
        $start = $start->startOfDay();
        $label = ($plan?->name ?? __('Subscription')).' · '.trans_choice(':count month|:count months', $months, ['count' => $months]);
        $lines = [['label' => $label, 'quantity' => 1, 'price' => $price, 'amount' => $price]];
        foreach ($extraLines as $l) {
            if (($l['label'] ?? '') !== '' && is_numeric($l['amount'] ?? null)) {
                $lines[] = ['label' => $l['label'], 'quantity' => 1, 'price' => $l['amount'], 'amount' => $l['amount']];
            }
        }
        $total = array_reduce($lines, fn ($c, $l) => bcadd($c, (string) $l['amount'], 2), '0');

        return DB::connection((new Invoice)->getConnectionName())->transaction(function () use ($tenant, $plan, $months, $lines, $total, $note, $start) {
            $inv = Invoice::query()->create([
                'tenant_id' => $tenant->id, 'plan_id' => $plan?->id, 'number' => self::number('INV-', Invoice::class),
                'from_date' => $start->toDateString(), 'to_date' => $start->copy()->addMonthsNoOverflow($months)->subDay()->toDateString(),
                'months' => $months, 'lines' => $lines, 'total' => $total, 'status' => 'unpaid',
                'due_on' => now()->addDays((int) Settings::get('invoice_due_days'))->toDateString(), 'note' => $note, 'user_id' => auth()->id(),
            ]);
            AdminLog::record('invoice.created', $inv->number.' · $'.$inv->total, $tenant->id);

            return $inv;
        });
    }

    /**
     * Record money from a client. If it settles an invoice, the invoice is marked paid and the subscription is
     * extended by the invoice's months; otherwise by $months. The client's reseller earns his commission.
     */
    public function pay(Tenant $tenant, string $amount, string $method, string $paidOn, ?int $invoiceId = null, int $months = 0, ?string $reference = null, ?string $note = null, bool $collectedBySeller = false): Payment
    {
        return DB::connection((new Payment)->getConnectionName())->transaction(function () use ($tenant, $amount, $method, $paidOn, $invoiceId, $months, $reference, $note, $collectedBySeller) {
            $invoice = $invoiceId ? Invoice::query()->where('tenant_id', $tenant->id)->lockForUpdate()->findOrFail($invoiceId) : null;
            $seller = $tenant->seller_id ? Seller::query()->find($tenant->seller_id) : null;
            if ($invoice && $months === 0) {
                $months = (int) $invoice->months;
            }
            $payment = Payment::query()->create([
                'tenant_id' => $tenant->id, 'invoice_id' => $invoice?->id, 'number' => self::number('P-', Payment::class),
                'amount' => $amount, 'method' => $method, 'reference' => $reference, 'paid_on' => $paidOn, 'months' => $months,
                'note' => $note, 'user_id' => auth()->id(), 'seller_id' => $seller?->id,
                'collected_by_seller' => $seller && $collectedBySeller, 'commission' => $seller ? $seller->commissionFor($amount) : 0,
            ]);
            if ($invoice && bccomp($invoice->paidAmount(), (string) $invoice->total, 2) >= 0) {
                $invoice->update(['status' => 'paid', 'paid_on' => $paidOn]);
            }
            if ($months > 0) {
                $this->extend($tenant, $months, $invoice?->plan_id, $invoice?->to_date);
            }
            AdminLog::record('payment.recorded', $payment->number.' · $'.$payment->amount.($months ? " · +{$months}m" : ''), $tenant->id);

            return $payment;
        });
    }

    /** Push the end of the subscription forward by some months (from today if it already ended). */
    public function extend(Tenant $tenant, int $months, ?int $planId = null, ?Carbon $exactEnd = null): Subscription
    {
        $s = $tenant->subscription()->first() ?? Subscription::query()->create(['tenant_id' => $tenant->id, 'status' => 'active', 'starts_at' => now()]);
        $from = collect([$s->ends_at, now()])->filter()->max();
        $end = $exactEnd && $exactEnd->isFuture() && $exactEnd->gt($from) ? $exactEnd->copy() : $from->copy()->addMonthsNoOverflow($months);
        $s->forceFill(['status' => 'active', 'ends_at' => $end->endOfDay(), 'plan_id' => $planId ?? $s->plan_id])->save();
        Cache::forget("tenant:{$tenant->id}:subscription");

        return $s;
    }

    /** Cancel a payment: the invoice opens again; the months it added are taken back. */
    public function cancel(Payment $payment): void
    {
        DB::connection($payment->getConnectionName())->transaction(function () use ($payment) {
            $payment->update(['cancelled_at' => now()]);
            if ($payment->invoice && $payment->invoice->status === 'paid' && bccomp($payment->invoice->paidAmount(), (string) $payment->invoice->total, 2) < 0) {
                $payment->invoice->update(['status' => 'unpaid', 'paid_on' => null]);
            }
            if ($payment->months > 0 && ($s = $payment->tenant->subscription()->first()) && $s->ends_at) {
                $s->forceFill(['ends_at' => $s->ends_at->copy()->subMonthsNoOverflow($payment->months)])->save();
                Cache::forget("tenant:{$payment->tenant_id}:subscription");
            }
            AdminLog::record('payment.cancelled', $payment->number, $payment->tenant_id);
        });
    }

    public function settle(Seller $seller, string $direction, string $amount, string $method, string $paidOn, ?string $reference, ?string $note): SellerSettlement
    {
        $s = SellerSettlement::query()->create([
            'seller_id' => $seller->id, 'number' => self::number('S-', SellerSettlement::class), 'direction' => $direction,
            'amount' => $amount, 'method' => $method, 'reference' => $reference, 'paid_on' => $paidOn, 'note' => $note, 'user_id' => auth()->id(),
        ]);
        AdminLog::record('seller.settlement', $seller->name.' · '.$direction.' $'.$amount);

        return $s;
    }

    /** A reseller's claim is true: it becomes a payment collected by him. */
    public function confirmClaim(SellerClaim $claim): Payment
    {
        $payment = $this->pay($claim->tenant, (string) $claim->amount, $claim->method, $claim->paid_on->toDateString(), $claim->invoice_id,
            0, $claim->reference, trim(__('Reported by reseller').' '.$claim->seller->name.'. '.($claim->note ?? '')), true);
        $claim->update(['status' => 'confirmed', 'payment_id' => $payment->id, 'decided_by' => auth()->id(), 'decided_at' => now()]);

        return $payment;
    }
}
