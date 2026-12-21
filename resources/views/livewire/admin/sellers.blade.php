@php $methods = \App\Models\Central\Payment::METHODS; @endphp
<div class="space-y-4">
    <x-slot:actions>
        @if ($canManage)<button type="button" wire:click="$set('showForm', true)" class="btn-brand btn-sm h-10">{!! icon('plus', 'w-4 h-4') !!} {{ __('New reseller') }}</button>@endif
        <a href="{{ route('reseller.login') }}" target="_blank" class="btn-ghost btn-sm h-10">{!! icon('link', 'w-4 h-4') !!} {{ __('Reseller panel') }}</a>
    </x-slot:actions>

    @if ($claims->isNotEmpty())
        <section class="card border-accent/50">
            <div class="px-5 py-3.5 border-b border-divider bg-accent-soft rounded-t-[14px] font-extrabold text-accent-ink">{{ __('Payments reported by resellers') }}</div>
            @foreach ($claims as $c)
                <div class="flex flex-wrap items-center gap-3 px-5 py-3 border-b border-divider last:border-b-0">
                    <div class="flex-1 min-w-[220px]">
                        <div class="font-bold">{{ $c->seller->name }} → {{ $c->tenant?->name }}</div>
                        <div class="text-[12.5px] text-muted"><span class="num" dir="ltr">{{ $c->paid_on->format('Y-m-d') }}</span> · {{ __($methods[$c->method] ?? $c->method) }}@if ($c->reference) · <span class="num">{{ $c->reference }}</span>@endif @if ($c->invoice) · {{ $c->invoice->number }}@endif @if ($c->note) · {{ $c->note }}@endif</div>
                    </div>
                    <span class="num font-extrabold text-[17px]">${{ money($c->amount) }}</span>
                    @if ($canManage)
                        <button type="button" wire:click="confirm({{ $c->id }})" wire:confirm="{{ __('Record this as a payment collected by the reseller?') }}" class="btn-credit btn-sm">{!! icon('check', 'w-4 h-4') !!} {{ __('Confirm') }}</button>
                        <button type="button" wire:click="$set('rejecting', {{ $c->id }})" class="btn-ghost btn-sm text-debit">{{ __('Reject') }}</button>
                    @endif
                </div>
                @if ($rejecting === $c->id)
                    <form wire:submit="reject" class="flex gap-2 px-5 py-3 bg-page border-b border-divider">
                        <input wire:model="reason" class="input h-10 flex-1" placeholder="{{ __('Why? The reseller sees this.') }}">
                        <button class="btn-debit btn-sm h-10">{{ __('Reject') }}</button>
                    </form>
                    @error('reason')<p class="error px-5">{{ $message }}</p>@enderror
                @endif
            @endforeach
        </section>
    @endif

    <div class="card">
        <div class="overflow-x-auto"><table class="t">
            <thead><tr><th>{{ __('Reseller') }}</th><th>{{ __('Commission') }}</th><th>{{ __('Clients') }}</th><th>{{ __('Earned') }}</th><th>{{ __('Holds of client money') }}</th><th>{{ __('Paid to him') }}</th><th>{{ __('Balance') }}</th></tr></thead>
            <tbody>
            @forelse ($sellers as ['s' => $s, 'a' => $a])
                <tr class="cursor-pointer hover:bg-[#F8FAFB] {{ $s->is_active ? '' : 'opacity-60' }}" onclick="Livewire.navigate('{{ route('admin.sellers.show', $s) }}')">
                    <td><span class="block font-bold">{{ $s->name }}</span><span class="block text-[12px] text-muted num" dir="ltr">{{ $s->phone }}</span></td>
                    <td class="num">{{ $s->commission_type === 'percent' ? money($s->commission_value, 0).'%' : '$'.money($s->commission_value, 0) }}</td>
                    <td class="num">{{ $s->tenants_count }}</td>
                    <td class="num">${{ money($a['earned']) }}</td>
                    <td class="num">${{ money(bcsub($a['collected'], $a['received'], 2)) }}</td>
                    <td class="num">${{ money($a['paid']) }}</td>
                    <td class="num font-extrabold {{ bccomp($a['balance'], '0', 2) > 0 ? 'text-debit' : (bccomp($a['balance'], '0', 2) < 0 ? 'text-credit' : '') }}">
                        ${{ money(ltrim($a['balance'], '-')) }} <span class="text-[11.5px] font-semibold">{{ bccomp($a['balance'], '0', 2) > 0 ? __('we owe him') : (bccomp($a['balance'], '0', 2) < 0 ? __('he owes us') : '') }}</span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-10">{{ __('No reseller yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>

    <x-admin.modal show="showForm" :title="__('New reseller')">
        <form wire:submit="save" class="space-y-3">
            <div><label class="field-label">{{ __('Name') }}</label><input wire:model="name" class="input">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label">{{ __('Phone / WhatsApp') }}</label><input x-latin wire:model="phone" class="input num" dir="ltr"></div>
                <div><label class="field-label">{{ __('Email (to sign in)') }}</label><input x-latin wire:model="email" class="input" dir="ltr">@error('email')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="field-label">{{ __('Commission') }}</label><select wire:model="commissionType" class="select"><option value="percent">{{ __('Percent of each payment') }}</option><option value="flat">{{ __('Fixed amount per payment') }}</option></select></div>
                <div><label class="field-label">{{ __('Value') }}</label><input wire:model="commissionValue" class="input num" dir="ltr"></div>
            </div>
            <div><label class="field-label">{{ __('Note') }}</label><input wire:model="note" class="input"></div>
            <button class="btn-brand w-full">{{ __('Save') }}</button>
        </form>
    </x-admin.modal>
</div>
