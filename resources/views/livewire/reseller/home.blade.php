@php $methods = \App\Models\Central\Payment::METHODS; $bal = bccomp($a['balance'], '0', 2); @endphp
<div class="space-y-5">
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <div><h1 class="font-extrabold text-[21px]">{{ __('Welcome, :name', ['name' => $s->name]) }}</h1>
            <p class="text-[13px] text-muted">{{ __('Your commission') }}: <b>{{ $s->commission_type === 'percent' ? money($s->commission_value, 0).'% '.__('of each payment') : '$'.money($s->commission_value, 0).' '.__('per payment') }}</b></p></div>
        <button type="button" wire:click="$set('showClaim', true)" class="btn-brand btn-sm h-10">{!! icon('cash', 'w-4 h-4') !!} {{ __('I received a payment') }}</button>
    </div>
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
        <x-admin.stat :label="__('My clients')" :value="$clients->count()" icon="building" />
        <x-admin.stat :label="__('Commission earned')" :value="'$'.money($a['earned'])" icon="trend" tone="credit" />
        <x-admin.stat :label="__('Paid to me')" :value="'$'.money($a['paid'])" icon="send" />
        <x-admin.stat :label="$bal > 0 ? __('Fida owes me') : ($bal < 0 ? __('I owe Fida') : __('Balance'))" :value="'$'.money(ltrim($a['balance'], '-'))" icon="chart" :tone="$bal >= 0 ? 'credit' : 'debit'"
            :foot="e(__('Client money I hold')).': $'.money(bcsub($a['collected'], $a['received'], 2))" />
    </div>
    <section class="card">
        <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('My clients') }}</div>
        <div class="overflow-x-auto"><table class="t">
            <thead><tr><th>{{ __('Client') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Status') }}</th><th>{{ __('Until') }}</th><th>{{ __('Unpaid invoice') }}</th></tr></thead>
            <tbody>
            @forelse ($clients as $t)
                <tr><td class="font-bold">{{ $t->name }}<span class="block text-[12px] text-muted font-normal num" dir="ltr">{{ $t->owner_phone }}</span></td><td>{{ $t->subscription?->plan?->name ?? '—' }}</td><td><x-admin.state :state="$t->state()" /></td>
                    <td class="num" dir="ltr">{{ $t->subscription?->until()?->format('Y-m-d') ?? '—' }}</td>
                    <td>@foreach ($t->invoices as $inv)<span class="block num">{{ $inv->number }} · ${{ money($inv->total) }}</span>@endforeach @if ($t->invoices->isEmpty()) — @endif</td></tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-8">{{ __('No client yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
    <div class="grid lg:grid-cols-2 gap-4 items-start">
        <section class="card">
            <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('Payments I earned on') }}</div>
            @forelse ($payments as $p)
                <div class="row-link text-[13.5px]"><span class="flex-1">{{ $p->tenant?->name }} <span class="block text-[12px] text-muted num" dir="ltr">{{ $p->paid_on->format('Y-m-d') }} · ${{ money($p->amount) }}</span></span><span class="num font-bold text-credit">+${{ money($p->commission) }}</span></div>
            @empty
                <div class="px-4 py-6 text-center text-muted text-[13px]">—</div>
            @endforelse
        </section>
        <section class="card">
            <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('Payments I reported') }}</div>
            @forelse ($claims as $c)
                <div class="row-link text-[13.5px]"><span class="flex-1">{{ $c->tenant?->name }} <span class="block text-[12px] text-muted num" dir="ltr">{{ $c->paid_on->format('Y-m-d') }}</span>@if ($c->reason)<span class="block text-[12px] text-debit">{{ $c->reason }}</span>@endif</span><span class="num font-bold">${{ money($c->amount) }}</span><x-admin.state :state="$c->status" /></div>
            @empty
                <div class="px-4 py-6 text-center text-muted text-[13px]">—</div>
            @endforelse
            @if ($settlements->isNotEmpty())
                <div class="px-4 py-3 border-y border-divider font-extrabold">{{ __('Settlements') }}</div>
                @foreach ($settlements as $st)
                    <div class="row-link text-[13.5px]"><span class="flex-1">{{ $st->direction === 'out' ? __('Fida paid me') : __('I handed over') }} <span class="block text-[12px] text-muted num" dir="ltr">{{ $st->paid_on->format('Y-m-d') }} · {{ $st->number }}</span></span><span class="num font-bold">${{ money($st->amount) }}</span></div>
                @endforeach
            @endif
        </section>
    </div>
    <x-admin.modal show="showClaim" :title="__('I received a payment')">
        <form wire:submit="claim" class="space-y-3">
            <p class="text-[13px] text-muted">{{ __('Tell Fida about money a client gave you. When Fida confirms it, the client\'s subscription is extended and your commission is added.') }}</p>
            <div><label class="field-label">{{ __('Client') }}</label><select wire:model.live="tenantId" class="select"><option value="">—</option>@foreach ($clients as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>@error('tenantId')<p class="error">{{ $message }}</p>@enderror</div>
            @if ($openInvoices->isNotEmpty())<div><label class="field-label">{{ __('For invoice') }}</label><select wire:model.live="invoiceId" class="select"><option value="">{{ __('No invoice') }}</option>@foreach ($openInvoices as $inv)<option value="{{ $inv->id }}">{{ $inv->number }} · ${{ money($inv->total) }}</option>@endforeach</select></div>@endif
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label">{{ __('Amount (USD)') }}</label><input wire:model="amount" class="input num" dir="ltr">@error('amount')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="field-label">{{ __('Date') }}</label><input wire:model="paidOn" type="date" class="input num" dir="ltr">@error('paidOn')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="field-label">{{ __('Method') }}</label><select wire:model="method" class="select">@foreach ($methods as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
                <div><label class="field-label">{{ __('Reference') }}</label><input wire:model="reference" class="input"></div>
            </div>
            <div><label class="field-label">{{ __('Note') }}</label><input wire:model="note" class="input"></div>
            <button class="btn-brand w-full">{{ __('Send to Fida') }}</button>
        </form>
    </x-admin.modal>
</div>
