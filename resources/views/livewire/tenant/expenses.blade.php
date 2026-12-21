@php
    $periods = ['today' => __('Today'), '7' => __('7 days'), 'month' => __('This month'), 'last' => __('Last month')];
    $cur = $currencies->firstWhere('id', $currencyId);
    $maxUsd = max(1, (float) ($byType->max('usd') ?? 0));
    $label = $start->isSameDay($end) ? \App\Support\Cal::format($start) : \App\Support\Cal::format($start).' → '.\App\Support\Cal::format($end);
@endphp
<div class="space-y-3 lg:space-y-4">
    <x-slot:actions>
        @can('expenses.create')
            <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-expense'))" class="btn-debit h-10">{!! icon('plus') !!} <span class="hidden sm:inline">{{ __('New expense') }}</span></button>
        @endcan
    </x-slot:actions>

    {{-- filters --}}
    <section class="card p-3 print:hidden" aria-label="{{ __('Filters') }}">
        <div class="flex flex-wrap items-center gap-2.5">
            <div class="seg overflow-x-auto max-w-full min-w-0 max-sm:w-full">
                @foreach ($periods as $k => $l)
                    <button type="button" wire:click="$set('period', '{{ $k }}')" class="seg-item" aria-pressed="{{ $period === (string) $k ? 'true' : 'false' }}">{{ $l }}</button>
                @endforeach
                <button type="button" wire:click="custom" class="seg-item" aria-pressed="{{ $period === 'custom' ? 'true' : 'false' }}">{{ __('Custom') }}</button>
            </div>
            @if ($period === 'custom')
                <div wire:key="custom-dates" class="w-full sm:w-[290px]"><x-date-range from="from" to="to" /></div>
            @endif
            <span class="text-[12.5px] text-muted num ms-auto" dir="ltr" wire:loading.class="opacity-40">{{ $label }}</span>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-[220px_130px_minmax(0,1fr)_auto] gap-2.5 mt-2.5 items-end">
            <label><span class="field-label">{{ __('Expense type') }}</span>
                <select wire:model.live="type" class="select"><option value="">{{ __('All') }}</option>@foreach ($expenseAccounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></label>
            <label><span class="field-label">{{ __('Currency') }}</span>
                <select wire:model.live="currency" class="select num"><option value="">{{ __('All') }}</option>@foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach</select></label>
            <label class="col-span-2 lg:col-span-1 relative"><span class="field-label">{{ __('Search') }}</span>
                <input type="search" wire:model.live.debounce.400ms="q" class="input ps-10" placeholder="{{ __('Description') }}">
                <span class="absolute bottom-0 h-[40px] max-lg:h-[46px] start-3 flex items-center text-muted pointer-events-none">{!! icon('search', 'w-[18px] h-[18px]') !!}</span></label>
            @if ($filtered)<button type="button" wire:click="$set('type', ''); $set('currency', ''); $set('q', '')" class="btn-light col-span-2 lg:col-span-1">{!! icon('x', 'w-4 h-4') !!} {{ __('Clear filters') }}</button>@endif
        </div>
    </section>

    {{-- totals --}}
    <section class="grid grid-cols-2 xl:grid-cols-4 gap-3" wire:loading.class="opacity-60">
        <div class="rounded-[12px] bg-gradient-to-br from-[#B91C1C] to-[#EF4444] text-white p-4 relative overflow-hidden shadow-[0_8px_20px_-8px_rgba(220,38,38,.6)]">
            <svg class="absolute -top-8 -end-8 w-32 h-32 opacity-[.14]" viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="40" fill="none" stroke="#fff" stroke-width="14"/></svg>
            <div class="text-[12.5px] font-semibold text-white/80">{{ __('Total spent') }}</div>
            <div class="num font-extrabold text-[24px] leading-tight mt-1">${{ money($totalUsd, 0) }}</div>
            <div class="text-[12px] text-white/75 mt-1">{{ trans_choice(':count expense|:count expenses', $count, ['count' => $count]) }} · {{ __('valued in dollars') }}</div>
        </div>
        @foreach ($byCurrency->take(3) as $r)
            <div class="card p-4">
                <div class="flex items-center justify-between"><span class="text-[12.5px] font-semibold text-muted">{{ $r['currency']->name() }}</span><span class="chip bg-debit-soft text-debit-ink num">{{ $r['currency']->code }}</span></div>
                <div class="num font-extrabold text-[22px] leading-tight mt-1 text-debit">{{ money($r['total'], 0) }}</div>
                <div class="text-[12px] text-muted mt-1">{{ trans_choice(':count expense|:count expenses', $r['n'], ['count' => $r['n']]) }}</div>
            </div>
        @endforeach
    </section>

    <div class="grid lg:grid-cols-[minmax(0,1fr)_340px] gap-4 items-start" wire:loading.class="opacity-60">
        {{-- the expenses --}}
        <section class="card overflow-hidden min-w-0">
            <div class="card-header py-3!"><h2 class="card-title">{{ __('Expenses') }} <span class="num text-muted text-[13px] font-semibold">({{ $txs->total() }})</span></h2></div>
            @if ($txs->isEmpty())
                <div class="px-4 py-14 text-center">
                    <div class="text-muted text-[14px]">{{ __('No expenses for these filters.') }}</div>
                    @can('expenses.create')<button type="button" x-data @click="$dispatch('open-expense')" class="btn-debit btn-sm mt-3">{!! icon('plus', 'w-4 h-4') !!} {{ __('New expense') }}</button>@endcan
                </div>
            @else
                <div class="overflow-x-auto max-lg:hidden">
                    <table class="t">
                        <thead><tr><th class="w-[70px]">#</th><th>{{ __('Date') }}</th><th>{{ __('Expense type') }}</th><th>{{ __('Description') }}</th><th class="text-end">{{ __('Amount') }}</th><th>{{ __('User') }}</th><th class="w-[124px] print:hidden"></th></tr></thead>
                        <tbody>
                            @foreach ($txs as $tx)
                                @php $line = $tx->lines->first(fn ($l) => $l->account?->type === 'expense'); @endphp
                                <tr wire:key="e-{{ $tx->id }}" class="hover:bg-[#F8FAFB]">
                                    <td class="num text-muted">{{ $tx->number }}</td>
                                    <td class="num whitespace-nowrap" dir="ltr">{{ $tx->posted_at->cal() }} <span class="text-muted text-[12px]">{{ $tx->posted_at->format('H:i') }}</span></td>
                                    <td><span class="chip bg-debit-soft text-debit-ink whitespace-nowrap">{{ $line?->account?->name ?? '—' }}</span></td>
                                    <td class="max-w-[320px]">{{ $tx->description }}</td>
                                    <td class="text-end num font-extrabold text-debit whitespace-nowrap">{{ money($line?->debit ?? 0) }} <span class="text-[11px]">{{ $line?->currency?->code }}</span></td>
                                    <td class="text-muted text-[12.5px] whitespace-nowrap">{{ $tx->creator?->name }}</td>
                                    <td class="print:hidden"><div class="flex justify-end gap-1 -my-1.5">
                                        <a href="{{ route('tx.slip', ['transaction' => $tx, 'print' => 1]) }}" target="_blank" rel="noopener" class="act-btn act-print" title="{{ __('Print slip') }}" aria-label="{{ __('Print slip') }} #{{ $tx->number }}">{!! icon('print', 'w-4 h-4') !!}</a>
                                        @can('transactions.edit')
                                            <button type="button" wire:click="edit({{ $tx->id }})" class="act-btn act-edit" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }} #{{ $tx->number }}">{!! icon('edit', 'w-4 h-4') !!}</button>
                                        @endcan
                                        @can('transactions.void')
                                            <button type="button" wire:click="void({{ $tx->id }})" wire:confirm="{{ __('Delete transaction #:n? Other users will be notified.', ['n' => $tx->number]) }}" class="act-btn act-del" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }} #{{ $tx->number }}">{!! icon('trash', 'w-4 h-4') !!}</button>
                                        @endcan
                                    </div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="lg:hidden divide-y divide-divider">
                    @foreach ($txs as $tx)
                        @php $line = $tx->lines->first(fn ($l) => $l->account?->type === 'expense'); @endphp
                        <div class="flex items-center gap-3 p-3.5" wire:key="em-{{ $tx->id }}">
                            <x-tone-icon icon="receipt" tone="debit" />
                            <div class="flex-1 min-w-0">
                                <div class="font-bold text-[14px] truncate">{{ $tx->description ?: '—' }}</div>
                                <div class="text-[12px] text-muted truncate">{{ $line?->account?->name }} · <span class="num" dir="ltr">{{ $tx->posted_at->cal(true) }}</span></div>
                            </div>
                            <div class="num font-extrabold text-[14.5px] text-debit shrink-0">{{ money($line?->debit ?? 0) }} <span class="text-[11px]">{{ $line?->currency?->code }}</span></div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- share of each type --}}
        <aside class="card overflow-hidden">
            <div class="card-header py-3!"><div><h2 class="card-title">{{ __('By type') }}</h2><p class="card-subtitle">{{ __('Share of the period, valued in dollars') }}</p></div></div>
            <div class="card-body space-y-3.5">
                @forelse ($byType as $r)
                    <button type="button" wire:click="$set('type', '{{ $type === (string) $r['id'] ? '' : $r['id'] }}')" class="block w-full text-start group">
                        <span class="flex justify-between gap-2 text-[13px]"><span class="font-bold group-hover:text-debit {{ $type === (string) $r['id'] ? 'text-debit' : '' }}">{{ $r['name'] }}</span>
                            <span class="num font-extrabold">${{ money($r['usd'], 0) }} <span class="text-muted font-semibold text-[11.5px]">{{ $totalUsd > 0 ? round($r['usd'] / $totalUsd * 100) : 0 }}%</span></span></span>
                        <span class="block h-2 rounded-full bg-track overflow-hidden my-1"><span class="block h-full rounded-full bg-debit" style="width: {{ round($r['usd'] / $maxUsd * 100) }}%"></span></span>
                        <span class="block text-[11.5px] text-muted num">{{ $r['amounts'] }}</span>
                    </button>
                @empty
                    <p class="py-6 text-center text-muted text-[13px]">—</p>
                @endforelse
            </div>
        </aside>
    </div>
    <div class="flex justify-end">{{ $txs->onEachSide(1)->links('components.pager') }}</div>

    {{-- new expense --}}
    {{-- always on the page and opened in the browser, so it appears at once --}}
    @can('expenses.create')
        <div x-data="{ open: $wire.entangle('showForm'), currency: $wire.entangle('currencyId'), codes: @js($currencies->pluck('code', 'id')),
                 show() { $wire.amount = ''; $wire.description = ''; if ($wire.editId) $wire.fresh(); this.open = true; this.$nextTick(() => document.getElementById('exp-amount')?.focus()) } }"
             @open-expense.window="show()" @keydown.escape.window="open = false">
            <div x-cloak x-show="open" class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="expense-title">
                <div class="absolute inset-0 bg-ink/50" @click="open = false"></div>
                <form wire:submit="save" @submit="if (parseFloat(String($wire.amount).replace(/,/g, '')) > 0 && String($wire.description).trim() !== '') { open = false; $dispatch('toast', { message: @js(__('Saving…')) }) }" class="relative w-full sm:max-w-[520px] max-h-[94dvh] flex flex-col bg-white rounded-t-[18px] sm:rounded-[16px] shadow-[0_20px_50px_rgba(18,28,45,.28)] overflow-hidden">
                    <div class="bg-gradient-to-br from-[#B91C1C] to-[#EF4444] text-white px-5 py-4 flex items-center gap-3.5 relative overflow-hidden">
                        <svg class="absolute -top-10 -end-8 w-36 h-36 opacity-[.14]" viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="40" fill="none" stroke="#fff" stroke-width="14"/></svg>
                        <span class="w-12 h-12 rounded-[13px] bg-white/18 flex items-center justify-center shrink-0">{!! icon('receipt', 'w-6 h-6') !!}</span>
                        <div class="flex-1 min-w-0 relative">
                            <h2 id="expense-title" class="font-extrabold text-[18px] leading-tight">{{ $editId ? __('Edit expense') : __('New expense') }}</h2>
                            <p class="text-[12.5px] text-white/85">{{ __('Paid from the cash; the till goes down by this amount.') }}</p>
                        </div>
                        <button type="button" @click="open = false" class="dlg-close relative w-9 h-9 rounded-[10px] bg-white/15 hover:bg-white/25 flex items-center justify-center" aria-label="{{ __('Close') }}">{!! icon('x', 'w-4 h-4') !!}</button>
                    </div>
                    <div class="dlg-body overflow-y-auto p-5 space-y-4">
                        <div>
                            <div class="flex items-center justify-between"><label for="exp-type" class="field-label">{{ __('Expense type') }}</label>
                                @can('accounts.create')<a href="{{ route('accounts.create', ['type' => 'expense']) }}" wire:navigate class="text-[12.5px] font-bold text-brand mb-1">+ {{ __('Add expense type') }}</a>@endcan</div>
                            <select id="exp-type" wire:model="expenseAccountId" class="select">
                                @foreach ($expenseAccounts->where('is_active', true) as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach
                            </select>
                            @error('expenseAccountId')<p class="error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="rounded-[12px] border bg-[#FEF2F2] border-debit/30 p-3.5 space-y-3">
                            <x-currency-picker :currencies="$currencies" :selected="$currencyId" bind="currency" />
                            <div>
                                <label for="exp-amount" class="field-label text-debit">{{ __('Amount') }} <span aria-hidden="true">*</span></label>
                                <div class="relative">
                                    <input id="exp-amount" x-amount wire:model="amount" class="input amount-input num bg-white text-debit focus:border-debit!" placeholder="0" autocomplete="off" required>
                                    <span class="absolute inset-y-0 end-4 flex items-center font-extrabold num text-debit" x-text="codes[currency] ?? ''"></span>
                                </div>
                                @error('amount')<p class="error" role="alert">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <x-field :label="__('Description')" for="exp-desc" error="description" required>
                            <input id="exp-desc" wire:model="description" class="input" placeholder="{{ __('e.g. rent, electricity, tea') }}" required>
                        </x-field>
                        <x-field :label="__('Date')" for="exp-date" error="date">
                            <x-date-input model="date" id="exp-date" :clear="false" class="w-full" />
                        </x-field>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-2 dlg-foot px-5 py-3 border-t border-divider bg-[#F8FAFB]">
                        <button type="button" @click="open = false" class="btn-light">{{ __('Cancel') }}</button>
                        @unless ($editId)<button type="button" wire:click="save(true)" class="btn-ghost" wire:loading.attr="disabled" wire:target="save">{!! fa('plus') !!} {{ __('Save and new') }}</button>@endunless
                        <button type="submit" class="btn-debit min-w-[120px]" wire:loading.attr="disabled" wire:target="save">{!! fa('check') !!} {{ $editId ? __('Save changes') : __('Save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
</div>
