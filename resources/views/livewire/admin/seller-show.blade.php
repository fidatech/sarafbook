@php $methods = \App\Models\Central\Payment::METHODS; $bal = bccomp($a['balance'], '0', 2); @endphp
<div class="space-y-4">
    <x-slot:actions>
        @if ($canManage)<button type="button" wire:click="$set('showSettle', true)" class="btn-brand btn-sm h-10">{!! icon('cash', 'w-4 h-4') !!} {{ __('Settle with him') }}</button>@endif
    </x-slot:actions>
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
        <x-admin.stat :label="__('Earned')" :value="'$'.money($a['earned'])" icon="trend" tone="credit" />
        <x-admin.stat :label="__('Client money he collected')" :value="'$'.money($a['collected'])" icon="cash" tone="accent" :foot="e(__('handed over')).': $'.money($a['received'])" />
        <x-admin.stat :label="__('Paid to him')" :value="'$'.money($a['paid'])" icon="send" tone="debit" />
        <x-admin.stat :label="$bal > 0 ? __('We owe him') : ($bal < 0 ? __('He owes us') : __('Balance'))" :value="'$'.money(ltrim($a['balance'], '-'))" icon="chart" :tone="$bal > 0 ? 'debit' : ($bal < 0 ? 'credit' : 'brand')" />
    </div>

    <div class="grid lg:grid-cols-3 gap-4 items-start">
        <div class="lg:col-span-2 space-y-4">
            <section class="card">
                <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('His clients') }} <span class="text-muted num">({{ $clients->count() }})</span></div>
                @foreach ($clients as $t)
                    <div class="row-link">
                        <a href="{{ route('admin.clients.show', $t) }}" wire:navigate class="flex-1 font-bold hover:text-brand">{{ $t->name }}</a>
                        <span class="num text-[12.5px] text-muted" dir="ltr">{{ $t->subscription?->until()?->format('Y-m-d') }}</span>
                        <x-admin.state :state="$t->state()" />
                        @if ($canManage)<button type="button" wire:click="unassign('{{ $t->id }}')" wire:confirm="{{ __('Remove this client from the reseller?') }}" class="btn-ghost btn-sm">{!! icon('x', 'w-4 h-4') !!}</button>@endif
                    </div>
                @endforeach
                @if ($canManage && $others->isNotEmpty())
                    <form wire:submit="assignClient" class="flex gap-2 p-3 border-t border-divider">
                        <select wire:model="assign" class="select h-10 flex-1"><option value="">{{ __('Add a client sold by him…') }}</option>@foreach ($others as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select>
                        <button class="btn-ghost h-10">{{ __('Add') }}</button>
                    </form>
                @endif
            </section>

            <section class="card">
                <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('Payments he earned on') }}</div>
                <div class="overflow-x-auto"><table class="t">
                    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Client') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Commission') }}</th><th>{{ __('Collected by him') }}</th></tr></thead>
                    <tbody>
                    @forelse ($payments as $p)
                        <tr class="{{ $p->cancelled_at ? 'opacity-50 line-through' : '' }}">
                            <td class="num" dir="ltr">{{ $p->paid_on->format('Y-m-d') }}</td><td>{{ $p->tenant?->name }}</td>
                            <td class="num font-bold">${{ money($p->amount) }}</td><td class="num text-credit font-bold">${{ money($p->commission) }}</td>
                            <td>{{ $p->collected_by_seller ? __('Yes') : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-6">—</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </section>

            <section class="card">
                <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('Settlements') }}</div>
                <div class="overflow-x-auto"><table class="t">
                    <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Direction') }}</th><th>{{ __('Method') }}</th><th>{{ __('Amount') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($settlements as $s)
                        <tr class="{{ $s->cancelled_at ? 'opacity-50 line-through' : '' }}">
                            <td class="num" dir="ltr">{{ $s->number }}</td><td class="num" dir="ltr">{{ $s->paid_on->format('Y-m-d') }}</td>
                            <td>{{ $s->direction === 'out' ? __('We paid him') : __('He handed over') }}</td><td>{{ __($methods[$s->method] ?? $s->method) }}</td>
                            <td class="num font-bold">${{ money($s->amount) }}</td>
                            <td class="text-end">@if ($canManage && ! $s->cancelled_at)<button type="button" wire:click="cancelSettlement({{ $s->id }})" wire:confirm="{{ __('Cancel?') }}" class="btn-ghost btn-sm">{!! icon('x', 'w-4 h-4') !!}</button>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-6">—</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </section>

            @if ($claims->isNotEmpty())
                <section class="card">
                    <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('Payments he reported') }}</div>
                    @foreach ($claims as $c)
                        <div class="row-link text-[13.5px]"><span class="flex-1">{{ $c->tenant?->name }} · <span class="num">{{ $c->paid_on->format('Y-m-d') }}</span>@if ($c->reason)<span class="block text-[12px] text-debit">{{ $c->reason }}</span>@endif</span><span class="num font-bold">${{ money($c->amount) }}</span><x-admin.state :state="$c->status" /></div>
                    @endforeach
                </section>
            @endif
        </div>

        <form wire:submit="save" class="card p-4 space-y-3">
            <div class="font-extrabold">{{ __('Details') }}</div>
            <div><label class="field-label">{{ __('Name') }}</label><input wire:model="name" class="input h-10" @disabled(! $canManage)>@error('name')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="field-label">{{ __('Phone / WhatsApp') }}</label><input x-latin wire:model="phone" class="input h-10 num" dir="ltr" @disabled(! $canManage)></div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="field-label">{{ __('Commission') }}</label><select wire:model="commissionType" class="select h-10" @disabled(! $canManage)><option value="percent">%</option><option value="flat">$</option></select></div>
                <div><label class="field-label">{{ __('Value') }}</label><input wire:model="commissionValue" class="input h-10 num" dir="ltr" @disabled(! $canManage)></div>
            </div>
            <div><label class="field-label">{{ __('Note') }}</label><input wire:model="note" class="input h-10" @disabled(! $canManage)></div>
            <div class="border-t border-divider pt-3 font-extrabold text-[14px]">{{ __('Reseller panel sign-in') }}</div>
            <div><label class="field-label">{{ __('Email') }}</label><input x-latin wire:model="email" class="input h-10" dir="ltr" @disabled(! $canManage)>@error('email')<p class="error">{{ $message }}</p>@enderror</div>
            @if ($canManage)
                <div><label class="field-label">{{ $seller->password ? __('New password (leave empty to keep)') : __('Password') }}</label><input x-latin wire:model="password" type="text" class="input h-10" dir="ltr" autocomplete="new-password">@error('password')<p class="error">{{ $message }}</p>@enderror</div>
                <label class="flex items-center gap-2 text-[13.5px]"><input type="checkbox" wire:model="isActive" class="w-4 h-4"> {{ __('Active') }}</label>
                <button class="btn-brand btn-sm">{{ __('Save') }}</button>
                <p class="text-[12px] text-muted">{{ __('He signs in at') }} <span class="num" dir="ltr">{{ route('reseller.login') }}</span>@if ($seller->last_login_at) · {{ __('last') }} {{ $seller->last_login_at->diffForHumans() }}@endif</p>
            @endif
        </form>
    </div>

    <x-admin.modal show="showSettle" :title="__('Settle with :name', ['name' => $seller->name])">
        <form wire:submit="settle" class="space-y-3">
            <div class="seg">
                <button type="button" wire:click="$set('direction', 'out')" class="seg-item" aria-current="{{ $direction === 'out' ? 'true' : 'false' }}">{{ __('We pay him') }}</button>
                <button type="button" wire:click="$set('direction', 'in')" class="seg-item" aria-current="{{ $direction === 'in' ? 'true' : 'false' }}">{{ __('He hands over money') }}</button>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label">{{ __('Amount (USD)') }}</label><input wire:model="amount" class="input num" dir="ltr">@error('amount')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="field-label">{{ __('Date') }}</label><input wire:model="paidOn" type="date" class="input num" dir="ltr"></div>
                <div><label class="field-label">{{ __('Method') }}</label><select wire:model="method" class="select">@foreach ($methods as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
                <div><label class="field-label">{{ __('Reference') }}</label><input wire:model="reference" class="input"></div>
            </div>
            <div><label class="field-label">{{ __('Note') }}</label><input wire:model="settleNote" class="input"></div>
            <button class="btn-brand w-full">{{ __('Save') }}</button>
        </form>
    </x-admin.modal>
</div>
