@php
    $codes = $currencies->pluck('code', 'id');
    $newUrl = route('entries.create');
@endphp
{{-- Credit, debit or transfer in one dialog. Everything but choosing an account and saving happens in the browser. --}}
<div x-data="{
        open: $wire.entangle('open'), side: $wire.entangle('side'), mode: $wire.entangle('mode'),
        currency: $wire.entangle('currencyId'), amount: $wire.entangle('amount'), cash: $wire.entangle('cash'),
        account: $wire.entangle('accountId').live, to: $wire.entangle('toAccountId'), balances: $wire.entangle('balances'),
        editing: @js((bool) $editId), fixed: @js($fixedAccount), codes: @js($codes),
        get tone() { return this.mode === 'transfer' ? 'brand' : this.side },
        get code() { return this.codes[this.currency] ?? '' },
        num(v) { return parseFloat(String(v ?? '').replace(/,/g, '')) || 0 },
        get now() { return this.num(this.balances[this.currency]) },
        get after() { const a = this.num(this.amount); return this.now + (this.mode === 'transfer' || this.side === 'debit' ? -a : a) },
        fmt(v) { return Math.abs(v).toLocaleString('en-US', { maximumFractionDigits: 2 }) },
        show(kind, currency) {
            if (this.editing) { window.location = '{{ $newUrl }}?' + (kind === 'transfer' ? 'mode=transfer' : 'side=' + kind); return }
            this.mode = kind === 'transfer' ? 'transfer' : 'entry'; this.side = kind === 'debit' ? 'debit' : 'credit';
            this.amount = ''; this.to = null; this.cash = true; $wire.description = '';
            if (this.fixed) this.account = this.fixed; else this.account = null;
            if (currency) this.currency = Number(currency);
            this.open = true;
            this.$nextTick(() => (this.fixed && this.mode !== 'transfer' ? document.getElementById('amount') : this.$root.querySelector('input[type=search]'))?.focus());
        },
     }"
     @open-entry.window="show($event.detail.kind, $event.detail.currency)" @keydown.escape.window="open = false">
    <div x-cloak x-show="open" class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="entry-title">
        <div class="absolute inset-0 bg-ink/50" @click="open = false"></div>
        {{-- a complete entry closes at once and is saved behind; if the server refuses it, the dialog comes back with the reason --}}
        <form wire:submit="save" @submit="if (!editing && account && num(amount) > 0 && (mode !== 'transfer' || to)) { open = false; $dispatch('toast', { message: @js(__('Saving…')) }) }" class="relative w-full sm:max-w-[440px] max-h-[94dvh] flex flex-col bg-white rounded-t-[18px] sm:rounded-[16px] shadow-[0_20px_50px_rgba(18,28,45,.28)] overflow-hidden">
            <div class="bg-gradient-to-br text-white px-5 py-4 flex items-center gap-3.5 relative overflow-hidden"
                 :class="{ 'from-[#126A33] to-[#1E9A4E]': tone === 'credit', 'from-[#B91C1C] to-[#EF4444]': tone === 'debit', 'from-[#0B3D4C] to-[#16657C]': tone === 'brand' }">
                <svg class="absolute -top-10 -end-8 w-36 h-36 opacity-[.14]" viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="40" fill="none" stroke="#fff" stroke-width="14"/></svg>
                <span class="w-12 h-12 rounded-[13px] bg-white/18 flex items-center justify-center shrink-0 text-[18px]">
                    <span x-show="tone === 'credit'">{!! fa('arrow-up') !!}</span><span x-cloak x-show="tone === 'debit'">{!! fa('arrow-down') !!}</span><span x-cloak x-show="tone === 'brand'">{!! fa('right-left') !!}</span>
                </span>
                <div class="flex-1 min-w-0 relative">
                    <h2 id="entry-title" class="font-extrabold text-[18px] leading-tight">
                        @if ($editId){{ $mode === 'transfer' ? __('Edit transfer') : __('Edit entry') }}@else<span x-show="tone === 'credit'">{{ __('Credit') }}</span><span x-cloak x-show="tone === 'debit'">{{ __('Debit') }}</span><span x-cloak x-show="tone === 'brand'">{{ __('Transfer') }}</span>@endif
                    </h2>
                    <p class="text-[12.5px] text-white/85">
                        <span x-show="tone === 'credit'">{{ __('Credit: the customer gives money, we owe them more.') }}</span>
                        <span x-cloak x-show="tone === 'debit'">{{ __('Debit: the customer takes money, they owe us more.') }}</span>
                        <span x-cloak x-show="tone === 'brand'">{{ __('Move a balance from one account to another.') }}</span>
                    </p>
                </div>
                <button type="button" @click="open = false" class="dlg-close relative w-9 h-9 rounded-[10px] bg-white/15 hover:bg-white/25 flex items-center justify-center" aria-label="{{ __('Close') }}">{!! icon('x', 'w-4 h-4') !!}</button>
            </div>

            <div class="dlg-body overflow-y-auto p-5 space-y-4">
                {{-- correcting a saved entry may also change its side --}}
                @if ($editId && $mode !== 'transfer')
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="side = 'credit'" :aria-pressed="side === 'credit' ? 'true' : 'false'"
                                class="h-11 rounded-[10px] border-[1.5px] font-bold text-[14.5px] flex items-center justify-center gap-2 transition-colors" :class="side === 'credit' ? 'bg-credit text-white border-credit' : 'bg-white border-[#D5DEE3] text-credit hover:border-credit'">{!! fa('arrow-up') !!} {{ __('Credit') }}</button>
                        <button type="button" @click="side = 'debit'" :aria-pressed="side === 'debit' ? 'true' : 'false'"
                                class="h-11 rounded-[10px] border-[1.5px] font-bold text-[14.5px] flex items-center justify-center gap-2 transition-colors" :class="side === 'debit' ? 'bg-debit text-white border-debit' : 'bg-white border-[#D5DEE3] text-debit hover:border-debit'">{!! fa('arrow-down') !!} {{ __('Debit') }}</button>
                    </div>
                @endif

                <div class="grid sm:grid-cols-2 gap-4">
                    <div :class="mode === 'transfer' ? '' : 'sm:col-span-2'">
                        <span class="field-label"><span x-show="mode !== 'transfer'">{{ __('Account') }}</span><span x-cloak x-show="mode === 'transfer'">{{ __('From account (debit)') }}</span></span>
                        @if ($fixedAccount && $account)
                            {{-- on the account's own page the account is not a choice --}}
                            <div class="flex items-center gap-2 h-[40px] max-lg:h-[46px] px-3.5 rounded-[9px] max-lg:rounded-[13px] border border-[#D5DEE3] bg-[#F8FAFB]">
                                {!! icon('users', 'w-[18px] h-[18px] text-muted') !!}<span class="flex-1 font-bold text-[13.5px] truncate">{{ $account->name }} · <span class="num">#{{ $account->number }}</span></span>
                            </div>
                        @else
                            <div wire:ignore><x-account-picker x-model="account" :selected="$account" /></div>
                        @endif
                        @error('accountId')<p class="error" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div x-cloak x-show="mode === 'transfer'">
                        <span class="field-label">{{ __('To account (credit)') }}</span>
                        <div wire:ignore><x-account-picker x-model="to" :selected="$to" /></div>
                        @error('toAccountId')<p class="error" role="alert">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- amount and currency, in the colour of the entry --}}
                <div class="rounded-[12px] border p-3.5 space-y-3" :class="{ 'bg-[#F0F9F3] border-credit/30': tone === 'credit', 'bg-[#FEF2F2] border-debit/30': tone === 'debit', 'bg-brand-soft border-brand/25': tone === 'brand' }">
                    <x-currency-picker :currencies="$currencies" :selected="$currencyId" bind="currency" />
                    <div>
                        <label for="amount" class="field-label" :class="{ 'text-credit': tone === 'credit', 'text-debit': tone === 'debit', 'text-brand': tone === 'brand' }">{{ __('Amount') }} <span aria-hidden="true">*</span></label>
                        <div class="relative" :class="{ 'text-credit': tone === 'credit', 'text-debit': tone === 'debit', 'text-brand': tone === 'brand' }">
                            <input id="amount" x-amount x-model="amount" class="input amount-input num bg-white text-inherit!" placeholder="0" autocomplete="off" required>
                            <span class="absolute inset-y-0 end-4 flex items-center font-extrabold num" x-text="code"></span>
                        </div>
                        @error('amount')<p class="error" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div x-cloak x-show="account" class="grid grid-cols-2 gap-3 pt-2.5 border-t border-black/5 text-[12px]">
                        <div><div class="text-muted">{{ __('Balance now') }}</div>
                            <div><span class="num font-bold text-[15px] inline-block" :class="now > 0 ? 'text-credit' : (now < 0 ? 'text-debit' : 'text-muted')" dir="ltr"><span x-text="now > 0 ? '↑' : (now < 0 ? '↓' : '')"></span><span x-text="fmt(now)"></span> <span class="text-[0.8em]" x-text="code"></span></span></div></div>
                        <div><div class="text-muted">{{ __('After this') }}</div>
                            <div><span class="num font-bold text-[15px] inline-block" :class="after > 0 ? 'text-credit' : (after < 0 ? 'text-debit' : 'text-muted')" dir="ltr"><span x-text="after > 0 ? '↑' : (after < 0 ? '↓' : '')"></span><span x-text="fmt(after)"></span> <span class="text-[0.8em]" x-text="code"></span></span></div></div>
                    </div>
                </div>

                <label x-show="mode !== 'transfer'" class="flex items-center gap-3 p-3 rounded-[10px] bg-[#F3F6F7] border border-line cursor-pointer">
                    <span class="relative inline-flex">
                        <input type="checkbox" x-model="cash" class="peer sr-only">
                        <span class="w-11 h-6 rounded-full bg-[#C5D2D7] transition-colors peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40" :class="cash && (side === 'credit' ? 'bg-credit!' : 'bg-debit!')"></span>
                        <span class="absolute top-0.5 start-0.5 w-5 h-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5 rtl:peer-checked:-translate-x-5"></span>
                    </span>
                    <span class="flex-1">
                        <span class="block font-bold text-[13.5px]"><span x-show="side === 'credit'">{{ __('Into the cash') }}</span><span x-cloak x-show="side !== 'credit'">{{ __('From the cash') }}</span></span>
                        <span class="block text-[12px] text-muted"><span x-show="cash">{{ __('The till changes by this amount.') }}</span><span x-cloak x-show="!cash">{{ __('Only the account changes; the till does not.') }}</span></span>
                    </span>
                </label>

                <x-field :label="__('Description')" for="description" error="description">
                    <input id="description" wire:model="description" class="input" placeholder="{{ __('e.g. by hand of …, receipt …') }}">
                </x-field>
                <x-field :label="__('Date and time')" for="date" error="date">
                    <x-date-input model="date" id="date" time class="w-full" />
                </x-field>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 dlg-foot px-5 py-3 border-t border-divider bg-[#F8FAFB]">
                <button type="button" @click="open = false" class="btn-light">{{ __('Cancel') }}</button>
                @unless ($editId)
                    <button type="button" wire:click="save(true)" class="btn-ghost" wire:loading.attr="disabled" wire:target="save">{!! fa('plus') !!} {{ __('Save and new') }}</button>
                @endunless
                <button type="submit" class="btn min-w-[120px] text-white" wire:loading.attr="disabled" wire:target="save"
                        :class="{ 'btn-credit': tone === 'credit', 'btn-debit': tone === 'debit', 'btn-brand': tone === 'brand' }">
                    <span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2">{!! fa('check') !!} {{ $editId ? __('Save changes') : __('Save') }}</span>
                    <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
