@php $rates = $currencies->mapWithKeys(fn ($c) => [$c->id => (float) $c->rate_to_usd]); $codes = $currencies->pluck('code', 'id'); @endphp
{{-- Exchange inside the account. The rate is written the way sarafs say it: 1 of the stronger currency = X of the other. --}}
<div x-data="{
        open: $wire.entangle('open'), from: $wire.entangle('fromId'), to: $wire.entangle('toId'), a: $wire.entangle('fromAmount'), b: $wire.entangle('toAmount'), rate: $wire.entangle('rate'),
        balances: $wire.entangle('balances'), r: @js($rates), codes: @js($codes), last: 'a',
        num(v) { return parseFloat(String(v ?? '').replace(/,/g, '')) || 0 },
        fmt(v) { return (Math.round(v * 100) / 100).toLocaleString('en-US', { maximumFractionDigits: 2 }) },
        get strongFrom() { return (this.r[this.from] || 1) <= (this.r[this.to] || 1) },
        get strong() { return this.strongFrom ? this.from : this.to }, get weak() { return this.strongFrom ? this.to : this.from },
        suggest() { const v = (this.r[this.weak] || 1) / (this.r[this.strong] || 1); this.rate = String(+v.toFixed(v < 10 ? 4 : 2)); this.calc() },
        calc() {
            const rate = this.num(this.rate); if (rate <= 0) return;
            if (this.last === 'a') { const v = this.num(this.a); this.b = v ? this.fmt(this.strongFrom ? v * rate : v / rate) : '' }
            else { const v = this.num(this.b); this.a = v ? this.fmt(this.strongFrom ? v / rate : v * rate) : '' }
        },
        pick(which, id) { id = Number(id); if (which === 'from') { if (id === Number(this.to)) this.to = this.from; this.from = id } else { if (id === Number(this.from)) this.from = this.to; this.to = id } this.suggest() },
        swap() { [this.from, this.to] = [this.to, this.from]; [this.a, this.b] = [this.b, this.a]; this.last = this.last === 'a' ? 'b' : 'a'; this.suggest() },
        show(currency) { this.a = ''; this.b = ''; $wire.description = ''; if (currency) this.pick('from', currency); else this.suggest(); this.open = true; this.$nextTick(() => document.getElementById('ex-from')?.focus()) },
        bal(id) { return this.num(this.balances[id]) },
     }"
     @open-account-exchange.window="show($event.detail?.currency)" @keydown.escape.window="open = false">
    <div x-cloak x-show="open" class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="ex-title">
        <div class="absolute inset-0 bg-ink/50" @click="open = false"></div>
        <form wire:submit="save" @submit="if (num(a) > 0 && num(b) > 0 && from != to) { open = false; $dispatch('toast', { message: @js(__('Saving…')) }) }"
              class="relative w-full sm:max-w-[540px] max-h-[94dvh] flex flex-col bg-white rounded-t-[18px] sm:rounded-[16px] shadow-[0_20px_50px_rgba(18,28,45,.28)] overflow-hidden">
            <div class="bg-gradient-to-br from-[#A06910] to-[#D0922A] text-white px-5 py-4 flex items-center gap-3.5">
                <span class="w-12 h-12 rounded-[13px] bg-white/18 flex items-center justify-center shrink-0 text-[18px]">{!! fa('arrow-right-arrow-left') !!}</span>
                <div class="flex-1 min-w-0">
                    <h2 id="ex-title" class="font-extrabold text-[18px] leading-tight">{{ __('Exchange in the account') }}</h2>
                    <p class="text-[12.5px] text-white/85">{{ $account->name }} · {{ __('One currency of the balance becomes another. No cash moves.') }}</p>
                </div>
                <button type="button" @click="open = false" class="dlg-close w-9 h-9 rounded-[10px] bg-white/15 hover:bg-white/25 flex items-center justify-center" aria-label="{{ __('Close') }}">{!! icon('x', 'w-4 h-4') !!}</button>
            </div>
            <div class="dlg-body overflow-y-auto p-5 space-y-3.5">
                {{-- gives --}}
                <div class="rounded-[12px] border bg-[#FEF2F2] border-debit/30 p-3.5">
                    <div class="flex items-center justify-between mb-1.5"><label for="ex-from" class="field-label text-debit mb-0!">{{ __('The account gives') }}</label>
                        <span class="text-[11.5px] text-muted">{{ __('Balance') }}: <b class="num" :class="bal(from) > 0 ? 'text-credit-ink' : (bal(from) < 0 ? 'text-debit-ink' : '')" dir="ltr" x-text="fmt(Math.abs(bal(from))) + ' ' + (codes[from] ?? '')"></b></span></div>
                    <div class="flex gap-2" dir="ltr">
                        <input id="ex-from" x-amount x-model="a" @input="last = 'a'; calc()" class="input amount-input num bg-white text-debit! flex-1 min-w-0" placeholder="0" autocomplete="off" required>
                        <select :value="from" @change="pick('from', $event.target.value)" class="select num w-[100px] font-bold" aria-label="{{ __('Currency') }}">@foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach</select>
                    </div>
                    @error('fromAmount')<p class="error" role="alert">{{ $message }}</p>@enderror
                    @error('toId')<p class="error" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" @click="swap()" class="w-10 h-10 rounded-full border border-line bg-white hover:bg-brand-soft flex items-center justify-center shrink-0" title="{{ __('Swap') }}" aria-label="{{ __('Swap') }}">{!! icon('transfer', 'w-4 h-4 rotate-90') !!}</button>
                    <label class="flex-1 flex items-center gap-2 text-[13px] font-semibold" dir="ltr">
                        <span class="num whitespace-nowrap">1 <span x-text="codes[strong]"></span> =</span>
                        <input type="text" inputmode="decimal" x-model="rate" @input="calc()" class="input num font-extrabold text-center h-10 flex-1 min-w-0" aria-label="{{ __('Rate') }}">
                        <span class="num" x-text="codes[weak]"></span>
                    </label>
                    <button type="button" @click="suggest()" class="text-[12px] font-bold text-brand whitespace-nowrap">{{ __('Today\'s rate') }}</button>
                </div>
                {{-- receives --}}
                <div class="rounded-[12px] border bg-[#F0F9F3] border-credit/30 p-3.5">
                    <div class="flex items-center justify-between mb-1.5"><label for="ex-to" class="field-label text-credit mb-0!">{{ __('The account receives') }}</label>
                        <span class="text-[11.5px] text-muted">{{ __('Balance') }}: <b class="num" :class="bal(to) > 0 ? 'text-credit-ink' : (bal(to) < 0 ? 'text-debit-ink' : '')" dir="ltr" x-text="fmt(Math.abs(bal(to))) + ' ' + (codes[to] ?? '')"></b></span></div>
                    <div class="flex gap-2" dir="ltr">
                        <input id="ex-to" x-amount x-model="b" @input="last = 'b'; calc()" class="input amount-input num bg-white text-credit! flex-1 min-w-0" placeholder="0" autocomplete="off" required>
                        <select :value="to" @change="pick('to', $event.target.value)" class="select num w-[100px] font-bold" aria-label="{{ __('Currency') }}">@foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach</select>
                    </div>
                </div>
                <x-field :label="__('Description')" for="ex-desc" error="description">
                    <input id="ex-desc" wire:model="description" class="input">
                </x-field>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 dlg-foot px-5 py-3 border-t border-divider bg-[#F8FAFB]">
                <button type="button" @click="open = false" class="btn-light">{{ __('Cancel') }}</button>
                <button type="submit" class="btn-accent min-w-[130px]" wire:loading.attr="disabled" wire:target="save">{!! fa('check') !!} {{ __('Save exchange') }}</button>
            </div>
        </form>
    </div>
</div>
