@php $methods = \App\Models\Central\Payment::METHODS; @endphp
<div class="space-y-4">
    <x-slot:actions>
        @if ($canManage)<button type="button" wire:click="$set('showForm', true)" class="btn-credit btn-sm h-10">{!! icon('plus', 'w-4 h-4') !!} {{ __('Record a payment') }}</button>@endif
    </x-slot:actions>
    <div class="grid grid-cols-2 gap-3">
        <x-admin.stat :label="__('Received (this list)')" :value="'$'.money($sum, 0)" icon="cash" tone="credit" />
        <x-admin.stat :label="__('Payments')" :value="number_format($count)" icon="receipt" />
    </div>
    <div class="card">
        <div class="flex flex-wrap gap-2 p-3 border-b border-divider">
            <label class="relative flex-1 min-w-[200px]"><span class="absolute inset-y-0 start-3 flex items-center text-muted">{!! icon('search', 'w-4 h-4') !!}</span>
                <input wire:model.live.debounce.300ms="q" class="input ps-9 h-10" placeholder="{{ __('Number, reference or client') }}"></label>
            <select wire:model.live="method" class="select h-10 w-auto"><option value="">{{ __('Every method') }}</option>@foreach ($methods as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select>
            <input type="date" wire:model.live="from" class="input h-10 w-auto num" dir="ltr" title="{{ __('From') }}">
            <input type="date" wire:model.live="to" class="input h-10 w-auto num" dir="ltr" title="{{ __('To') }}">
        </div>
        <div class="overflow-x-auto"><table class="t">
            <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Client') }}</th><th>{{ __('Method') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Reseller') }}</th><th>{{ __('By') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $p)
                <tr class="{{ $p->cancelled_at ? 'opacity-50' : '' }}">
                    <td class="num font-bold {{ $p->cancelled_at ? 'line-through' : '' }}" dir="ltr">{{ $p->number }}</td>
                    <td class="num" dir="ltr">{{ $p->paid_on->format('Y-m-d') }}</td>
                    <td><a href="{{ route('admin.clients.show', ['tenant' => $p->tenant_id, 'tab' => 'billing']) }}" wire:navigate class="font-semibold hover:text-brand">{{ $p->tenant?->name }}</a></td>
                    <td>{{ __($methods[$p->method] ?? $p->method) }}@if ($p->reference)<span class="block text-[11.5px] text-muted num" dir="ltr">{{ $p->reference }}</span>@endif</td>
                    <td class="num font-bold text-credit">${{ money($p->amount) }}</td>
                    <td class="text-[12.5px]">{{ $p->seller?->name ?? '—' }}@if ($p->commission > 0)<span class="block text-muted num">${{ money($p->commission) }}</span>@endif</td>
                    <td class="text-[12.5px] text-muted">{{ $p->user?->name ?? '—' }}</td>
                    <td class="text-end whitespace-nowrap">
                        <a href="{{ route('admin.payments.receipt', $p) }}" target="_blank" class="btn-ghost btn-sm">{!! icon('print', 'w-4 h-4') !!}</a>
                        @if ($canManage && ! $p->cancelled_at)<button type="button" wire:click="cancel({{ $p->id }})" wire:confirm="{{ __('Cancel this payment? The months it added are taken back.') }}" class="btn-ghost btn-sm">{!! icon('x', 'w-4 h-4') !!}</button>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-10">{{ __('No payment yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="p-3 border-t border-divider flex justify-end">{{ $rows->links('components.pager') }}</div>
    </div>

    <x-admin.modal show="showForm" :title="__('Record a payment')">
        <form wire:submit="save" class="space-y-3">
            <div><label class="field-label">{{ __('Client') }}</label><select wire:model.live="tenantId" class="select"><option value="">—</option>@foreach ($tenants as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>@error('tenantId')<p class="error">{{ $message }}</p>@enderror</div>
            @if ($openInvoices->isNotEmpty())
                <div><label class="field-label">{{ __('For invoice') }}</label><select wire:model.live="invoiceId" class="select"><option value="">{{ __('No invoice') }}</option>@foreach ($openInvoices as $inv)<option value="{{ $inv->id }}">{{ $inv->number }} · ${{ money($inv->total) }}</option>@endforeach</select></div>
            @endif
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label">{{ __('Amount (USD)') }}</label><input wire:model="amount" class="input num" dir="ltr">@error('amount')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="field-label">{{ __('Date') }}</label><input wire:model="paidOn" type="date" class="input num" dir="ltr"></div>
                <div><label class="field-label">{{ __('Method') }}</label><select wire:model="payMethod" class="select">@foreach ($methods as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
                @if (! $invoiceId)<div><label class="field-label">{{ __('Extend by (months)') }}</label><input wire:model="months" type="number" class="input num" dir="ltr"></div>@endif
            </div>
            <div><label class="field-label">{{ __('Reference (slip or transaction number)') }}</label><input wire:model="reference" class="input"></div>
            <div><label class="field-label">{{ __('Note') }}</label><input wire:model="note" class="input"></div>
            @if ($formSeller)<label class="flex items-center gap-2 text-[13.5px]"><input type="checkbox" wire:model="bySeller" class="w-4 h-4"> {{ __(':name collected this money', ['name' => $formSeller->name]) }}</label>@endif
            <button class="btn-credit w-full">{{ __('Record payment') }}</button>
        </form>
    </x-admin.modal>
</div>
