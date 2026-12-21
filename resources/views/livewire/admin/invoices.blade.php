<div class="space-y-4">
    <x-slot:actions>
        @if ($canManage)<button type="button" wire:click="$set('showForm', true)" class="btn-brand btn-sm h-10">{!! icon('plus', 'w-4 h-4') !!} {{ __('New invoice') }}</button>@endif
    </x-slot:actions>
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
        <x-admin.stat :label="__('Still to be paid')" :value="'$'.money($unpaid, 0)" icon="file" tone="accent" />
        <x-admin.stat :label="__('Past their due date')" :value="number_format($overdue)" icon="clock" tone="debit" />
        <x-admin.stat :label="__('Total of this list')" :value="'$'.money($sum, 0)" icon="chart" class="max-lg:col-span-2" />
    </div>
    <div class="card">
        <div class="flex flex-wrap gap-2 p-3 border-b border-divider">
            <label class="relative flex-1 min-w-[200px]"><span class="absolute inset-y-0 start-3 flex items-center text-muted">{!! icon('search', 'w-4 h-4') !!}</span>
                <input wire:model.live.debounce.300ms="q" class="input ps-9 h-10" placeholder="{{ __('Number or client') }}"></label>
            <select wire:model.live="status" class="select h-10 w-auto">
                <option value="">{{ __('Every status') }}</option><option value="unpaid">{{ __('Unpaid') }}</option><option value="paid">{{ __('Paid') }}</option><option value="cancelled">{{ __('Cancelled') }}</option>
            </select>
        </div>
        <div class="overflow-x-auto"><table class="t">
            <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Client') }}</th><th>{{ __('Period') }}</th><th>{{ __('Due') }}</th><th>{{ __('Total') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $inv)
                <tr>
                    <td class="num font-bold" dir="ltr">{{ $inv->number }}</td>
                    <td><a href="{{ route('admin.clients.show', ['tenant' => $inv->tenant_id, 'tab' => 'billing']) }}" wire:navigate class="font-semibold hover:text-brand">{{ $inv->tenant?->name }}</a></td>
                    <td class="num text-[12.5px]" dir="ltr">{{ $inv->from_date->format('Y-m-d') }} → {{ $inv->to_date->format('Y-m-d') }}</td>
                    <td class="num text-[12.5px] {{ $inv->status === 'unpaid' && $inv->due_on?->isPast() ? 'text-debit font-bold' : '' }}" dir="ltr">{{ $inv->due_on?->format('Y-m-d') }}</td>
                    <td class="num font-bold">${{ money($inv->total) }}</td>
                    <td><x-admin.state :state="$inv->status" /></td>
                    <td class="text-end whitespace-nowrap">
                        <a href="{{ route('admin.invoices.print', $inv) }}" target="_blank" class="btn-ghost btn-sm">{!! icon('print', 'w-4 h-4') !!}</a>
                        @if ($canManage && $inv->status === 'unpaid')
                            <a href="{{ route('admin.clients.show', ['tenant' => $inv->tenant_id, 'tab' => 'billing']) }}" wire:navigate class="btn-soft btn-sm">{{ __('Paid') }}</a>
                            <button type="button" wire:click="cancel({{ $inv->id }})" wire:confirm="{{ __('Cancel this invoice?') }}" class="btn-ghost btn-sm">{!! icon('x', 'w-4 h-4') !!}</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-10">{{ __('No invoice yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="p-3 border-t border-divider flex justify-end">{{ $rows->links('components.pager') }}</div>
    </div>

    <x-admin.modal show="showForm" :title="__('New invoice')">
        <form wire:submit="create" class="space-y-3">
            <div><label class="field-label">{{ __('Client') }}</label><select wire:model.live="tenantId" class="select"><option value="">—</option>@foreach ($tenants as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>@error('tenantId')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="field-label">{{ __('Plan') }}</label><select wire:model.live="planId" class="select"><option value="">{{ __('Subscription') }}</option>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label">{{ __('Months') }}</label><input wire:model="months" type="number" class="input num" dir="ltr"></div>
                <div><label class="field-label">{{ __('Price (USD)') }}</label><input wire:model="price" class="input num" dir="ltr">@error('price')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="field-label">{{ __('Extra line (optional)') }}</label><input wire:model="extraLabel" class="input" placeholder="{{ __('e.g. Setup and training') }}"></div>
                <div><label class="field-label">{{ __('Its amount') }}</label><input wire:model="extraAmount" class="input num" dir="ltr"></div>
            </div>
            <div><label class="field-label">{{ __('Note') }}</label><input wire:model="note" class="input"></div>
            <button class="btn-brand w-full">{{ __('Create invoice') }}</button>
        </form>
    </x-admin.modal>
</div>
