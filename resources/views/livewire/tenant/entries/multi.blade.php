{{-- Many credits and debits of one date. The rows are kept in the browser, so adding and filling them is instant. --}}
<div x-data="{
        open: $wire.entangle('open'), rows: $wire.entangle('rows'), errors: $wire.entangle('rowErrors'), cash: $wire.entangle('cash'), def: {{ (int) $currencies->first()?->id }},
        blank(like) { return { key: Math.random().toString(36).slice(2, 9), account: null, side: like?.side || 'credit', amount: '', currency: like?.currency || this.def, cash: like ? like.cash !== false : this.cash, description: '' } },
        all(v) { this.cash = v; this.rows.forEach((r) => { r.cash = v; }) },
        get mixed() { return this.rows.some((r) => (r.cash !== false) !== (this.rows[0].cash !== false)) },
        show() { if (!this.rows.length) this.rows = [this.blank(), this.blank()]; this.errors = {}; this.open = true; this.focusLast(0) },
        add() { if (this.rows.length < 100) { this.rows.push(this.blank(this.rows[this.rows.length - 1])); this.focusLast(this.rows.length - 1) } },
        remove(i) { this.rows.splice(i, 1); if (!this.rows.length) this.rows.push(this.blank()); this.errors = {} },
        focusLast(i) { this.$nextTick(() => this.$root.querySelectorAll('[data-row]')[i]?.querySelector('input[type=search]')?.focus()) },
     }"
     x-init="if (open) show()" @open-multi.window="show()" @keydown.escape.window="open = false">
    <div x-cloak x-show="open" class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="multi-title">
        <div class="absolute inset-0 bg-ink/50"></div>
        <div class="relative w-full sm:max-w-[1080px] max-h-[94dvh] flex flex-col bg-white rounded-t-[18px] sm:rounded-[16px] shadow-[0_20px_50px_rgba(18,28,45,.28)] overflow-hidden">
            <div class="bg-gradient-to-br from-[#A06910] to-[#D0922A] text-white px-5 py-4 flex items-center gap-3.5">
                <span class="w-12 h-12 rounded-[13px] bg-white/18 flex items-center justify-center shrink-0 text-[18px]">{!! fa('plus') !!}</span>
                <div class="flex-1 min-w-0">
                    <h2 id="multi-title" class="font-extrabold text-[18px] leading-tight">{{ __('Multiple entries') }}</h2>
                    <p class="text-[12.5px] text-white/85">{{ __('One date, many credits and debits. They are saved together: all rows or none.') }}</p>
                </div>
                <button type="button" @click="open = false" class="dlg-close w-9 h-9 rounded-[10px] bg-white/15 hover:bg-white/25 flex items-center justify-center" aria-label="{{ __('Close') }}">{!! icon('x', 'w-4 h-4') !!}</button>
            </div>

            <div class="px-5 py-3 border-b border-divider bg-[#F8FAFB] flex flex-wrap items-center gap-x-5 gap-y-2">
                <label class="flex items-center gap-2.5 font-bold text-[13.5px]">{{ __('Date') }}
                    <x-date-input model="date" :clear="false" class="w-auto" />
                </label>
                {{-- sets every row at once; each row can still be changed on its own --}}
                <div class="flex items-center gap-2 text-[13px] font-semibold" role="group" aria-label="{{ __('All rows') }}">
                    <span class="text-muted">{{ __('All rows') }}:</span>
                    <button type="button" @click="all(true)" class="cash-all" :class="!mixed && rows[0]?.cash !== false && 'on'">{{ __('Through the cash') }}</button>
                    <button type="button" @click="all(false)" class="cash-all" :class="!mixed && rows[0]?.cash === false && 'on'">{{ __('Without the cash') }}</button>
                </div>
                @error('date')<p class="error mt-0!" role="alert">{{ $message }}</p>@enderror
                @error('rows')<p class="error mt-0!" role="alert">{{ $message }}</p>@enderror
            </div>

            <div class="dlg-body overflow-y-auto p-3 sm:p-5 min-h-[260px]">
                <div class="multi-grid max-lg:hidden px-2 pb-1.5 text-[12px] font-bold text-muted">
                    <span>#</span><span>{{ __('Account') }}</span><span>{{ __('Type') }}</span><span>{{ __('Amount') }}</span><span>{{ __('Currency') }}</span><span>{{ __('Cash') }}</span><span>{{ __('Description') }}</span><span></span>
                </div>
                <div class="space-y-2" wire:ignore>
                    <template x-for="(row, i) in rows" :key="row.key">
                        <div data-row class="rounded-[11px] border p-2" :class="errors[i] ? 'border-debit/60 bg-debit/5' : 'border-line bg-white'">
                            <div class="multi-grid items-center">
                                <span class="num text-[12.5px] font-bold text-muted text-center max-lg:hidden" x-text="i + 1"></span>
                                <div class="max-lg:col-span-3"><x-account-picker x-model="row.account" :placeholder="__('Account: name, number or phone')" /></div>
                                <select x-model="row.side" class="select side-select" :data-v="row.side" aria-label="{{ __('Type') }}">
                                    <option value="credit">↑ {{ __('Credit') }}</option>
                                    <option value="debit">↓ {{ __('Debit') }}</option>
                                </select>
                                <input x-amount x-model="row.amount" class="input num font-extrabold text-end" placeholder="0" autocomplete="off" aria-label="{{ __('Amount') }}">
                                <select x-model.number="row.currency" class="select num" aria-label="{{ __('Currency') }}">
                                    @foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach
                                </select>
                                {{-- does this row go through the till? one choice per row --}}
                                <div class="cash-radio max-lg:col-span-3" role="radiogroup" aria-label="{{ __('Cash') }}">
                                    <label :class="row.cash !== false && 'on'"><input type="radio" :name="'cash-' + row.key" :checked="row.cash !== false" @change="row.cash = true"><span>{{ __('Cash') }}</span></label>
                                    <label :class="row.cash === false && 'on off'"><input type="radio" :name="'cash-' + row.key" :checked="row.cash === false" @change="row.cash = false"><span>{{ __('No cash') }}</span></label>
                                </div>
                                <input x-model="row.description" class="input max-lg:col-span-3" placeholder="{{ __('Description') }}" aria-label="{{ __('Description') }}"
                                       @keydown.tab="if (!$event.shiftKey && i === rows.length - 1) { $event.preventDefault(); add() }">
                                <div class="flex gap-1 justify-end max-lg:col-span-3">
                                    <button type="button" x-show="i === rows.length - 1" @click="add()" class="w-10 h-10 max-lg:flex-1 rounded-[9px] bg-brand text-white hover:bg-[#0B3D4C] flex items-center justify-center gap-2 font-bold text-[13px]" title="{{ __('Add row') }}" aria-label="{{ __('Add row') }}">{!! fa('plus') !!}<span class="lg:hidden">{{ __('Add row') }}</span></button>
                                    <button type="button" @click="remove(i)" class="w-10 h-10 rounded-[9px] border border-line text-muted hover:text-debit hover:border-debit/50 hover:bg-debit-soft flex items-center justify-center" title="{{ __('Remove row') }}" aria-label="{{ __('Remove row') }}">{!! icon('trash', 'w-4 h-4') !!}</button>
                                </div>
                            </div>
                            <p class="error px-1" role="alert" x-show="errors[i]" x-text="errors[i]"></p>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 dlg-foot px-5 py-3 border-t border-divider bg-[#F8FAFB]">
                <span class="text-[12.5px] text-muted"><span class="num" x-text="rows.length"></span> · {{ __('Empty rows are skipped.') }}</span>
                <div class="flex gap-2">
                    <button type="button" @click="open = false" class="btn-light">{{ __('Cancel') }}</button>
                    <button type="button" wire:click="save" class="btn-brand min-w-[140px]" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2">{!! fa('check') !!} {{ __('Save all') }}</span>
                        <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
