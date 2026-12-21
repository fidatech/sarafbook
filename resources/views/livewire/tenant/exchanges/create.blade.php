<div class="grid lg:grid-cols-[minmax(0,720px)_1fr] gap-5 items-start">
    <x-form-card :grid="false" :title="__('New exchange')" icon="arrow-right-arrow-left" :subtitle="__('What the customer gives, the rate, and what they receive.')"
                 :save-label="__('Save exchange')" :cancel="route('exchanges.index')">
        <x-slot:tools>
            <div class="seg">
                <button type="button" wire:click="$set('settlement', 'cash')" class="seg-item" aria-pressed="{{ $settlement === 'cash' ? 'true' : 'false' }}">{{ __('Cash') }}</button>
                <button type="button" wire:click="$set('settlement', 'account')" class="seg-item" aria-pressed="{{ $settlement === 'account' ? 'true' : 'false' }}">{{ __('Customer account') }}</button>
            </div>
        </x-slot:tools>
        <div wire:key="acc-{{ $accountId ?? 'none' }}">
            <x-account-picker wire:model.live="accountId" :selected="$account" :label="$settlement === 'account' ? __('Account') : __('Customer (optional)')" />
            @error('accountId')<p class="error" role="alert">{{ $message }}</p>@enderror
        </div>

        <div class="grid sm:grid-cols-[1fr_auto_1fr] gap-3 items-end">
            <div class="rounded-[10px] border border-[#D5DEE3] p-3 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-[13.5px] text-credit flex items-center gap-1.5">{!! fa('arrow-up') !!} {{ __('Customer gives') }}</span>
                    <select wire:model.live="buyId" class="select h-[32px]! w-[92px] text-[13px]! num" aria-label="{{ __('Currency') }}">
                        @foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach
                    </select>
                </div>
                <input x-data x-amount wire:model.live.debounce.450ms="buyAmount" class="input amount-input num" placeholder="0" aria-label="{{ __('Customer gives') }}">
                @error('buyAmount')<p class="error" role="alert">{{ $message }}</p>@enderror
            </div>
            <button type="button" wire:click="swap" class="btn-light w-[40px] px-0! mx-auto sm:mb-4" title="{{ __('Swap') }}" aria-label="{{ __('Swap') }}">{!! fa('right-left') !!}</button>
            <div class="rounded-[10px] border border-[#D5DEE3] p-3 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-[13.5px] text-debit flex items-center gap-1.5">{!! fa('arrow-down') !!} {{ __('Customer receives') }}</span>
                    <select wire:model.live="sellId" class="select h-[32px]! w-[92px] text-[13px]! num" aria-label="{{ __('Currency') }}">
                        @foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach
                    </select>
                </div>
                <input x-data x-amount wire:model.live.debounce.450ms="sellAmount" class="input amount-input num" placeholder="0" aria-label="{{ __('Customer receives') }}">
            </div>
        </div>

        <div class="form-grid">
            <x-field :label="__('Rate').': 1 '.($strong?->code ?? '').' ='" for="rate">
                <div class="relative">
                    <input id="rate" x-data x-amount wire:model.live.debounce.450ms="rate" class="input num font-bold pe-14">
                    <span class="absolute inset-y-0 end-3 flex items-center text-muted font-bold text-[13px] num">{{ $weak?->code }}</span>
                </div>
            </x-field>
            <x-field :label="__('Description')" for="exdesc">
                <input id="exdesc" wire:model="description" class="input">
            </x-field>
        </div>
    </x-form-card>

    <aside class="space-y-3">
        @can('reports.profit')
            <div class="card p-4">
                <div class="text-[12.5px] text-muted font-semibold">{{ __('Profit at today\'s rates') }}</div>
                @if ($profit !== null)
                    <x-amount :value="$profit" currency="USD" class="text-[24px] font-extrabold block" />
                    <div class="text-[12px] text-muted mt-1">{{ __('Difference between what we receive and what we give, valued in USD at the rates in Settings.') }}</div>
                @else
                    <div class="text-muted">—</div>
                @endif
            </div>
        @endcan
        <div class="card p-4 text-[13px] text-muted">
            {{ $settlement === 'cash' ? __('Cash: the till receives what the customer gives and pays what they receive.') : __('Account: the customer\'s balance in one currency goes down and in the other goes up.') }}
        </div>
    </aside>
</div>
