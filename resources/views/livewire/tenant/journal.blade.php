@php
    $today = now()->toDateString();
    $quick = $from === $today && $to === $today ? 'today' : ($from === '' && $to === '' ? 'all' : '');
@endphp
<div class="space-y-3 lg:space-y-4">
    {{-- filters: search, dates, currency, account, type, user --}}
    <section class="card print:hidden" aria-label="{{ __('Filters') }}">
        <div class="flex flex-wrap items-center gap-2.5 p-3 border-b border-divider">
            <label class="relative flex-1 min-w-[220px]">
                <span class="sr-only">{{ __('Search') }}</span>
                <input type="search" wire:model.live.debounce.400ms="q" class="input ps-10 h-[42px]" placeholder="{{ __('Search: account, description, amount, currency, date or number') }}">
                <span class="absolute inset-y-0 start-3 flex items-center text-muted pointer-events-none">{!! icon('search', 'w-[18px] h-[18px]') !!}</span>
            </label>
            @if ($canVoided)
                <div class="seg w-full sm:w-[230px]">
                    <button type="button" wire:click="$set('status', 'posted')" class="seg-item" aria-pressed="{{ $status === 'posted' ? 'true' : 'false' }}">{{ __('Active') }}</button>
                    <button type="button" wire:click="$set('status', 'voided')" class="seg-item" aria-pressed="{{ $status === 'voided' ? 'true' : 'false' }}">{{ __('Deleted') }}</button>
                </div>
            @endif
            <x-export-menu :pdf="route('export.journal', ['format' => 'pdf'] + $export)" :excel="route('export.journal', ['format' => 'xlsx'] + $export)" />
        </div>
        <div class="p-3">
            <div class="grid grid-cols-2 lg:grid-cols-[300px_minmax(0,1fr)] gap-2.5 items-end">
                <div class="col-span-2 lg:col-span-1"><span class="field-label">{{ __('Dates') }}</span><x-date-range from="from" to="to" /></div>
                <div class="col-span-2 lg:col-span-1" wire:key="jacc-{{ $account ?: 'none' }}"><x-account-picker wire:model.live="account" :selected="$pickedAccount" :label="__('Account')" /></div>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-3 gap-2.5 items-end mt-2.5">
                <label><span class="field-label">{{ __('Currency') }}</span>
                    <select wire:model.live="currency" class="select num"><option value="">{{ __('All') }}</option>@foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach</select></label>
                <label><span class="field-label">{{ __('Transaction type') }}</span>
                    <select wire:model.live="type" class="select"><option value="">{{ __('All types') }}</option>@foreach ($types as $t)<option value="{{ $t }}">{{ __('tx.'.$t) }}</option>@endforeach</select></label>
                <label class="max-lg:col-span-2"><span class="field-label">{{ __('User') }}</span>
                    <select wire:model.live="user" class="select"><option value="">{{ __('All users') }}</option>@foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></label>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 mt-2.5">
                @if ($active)<button type="button" wire:click="clearFilters" class="chip h-7 px-2.5 text-debit hover:bg-debit-soft ms-auto">{!! icon('x', 'w-3.5 h-3.5') !!} {{ __('Clear filters') }} <span class="num">({{ $active }})</span></button>@endif
            </div>
        </div>
    </section>

    {{-- Totals: جمع, بنام and balance of the customers on the day and the day before, and the difference --}}
    @php
        $isToday = $days['day']->isToday();
        $boxes = [
            'today' => [$isToday ? __('Today') : __('This day'), $days['day']->cal(), 'brand'],
            'prev' => [$isToday ? __('Yesterday') : __('Day before'), $days['prev']->cal(), 'muted'],
            'diff' => [__('Difference'), __('today − yesterday'), 'accent'],
        ];
    @endphp
    <section x-data="{ box: 'today' }" class="space-y-2">
        <div class="seg lg:hidden">
            @foreach ($boxes as $k => [$label])
                <button type="button" @click="box = '{{ $k }}'" class="seg-item" :aria-pressed="box === '{{ $k }}'">{{ $label }}</button>
            @endforeach
        </div>
        <div class="grid lg:grid-cols-3 gap-3">
            @foreach ($boxes as $k => [$label, $sub, $tone])
                <div class="card overflow-hidden {{ $k === 'today' ? '' : 'max-lg:hidden' }}" :class="box === '{{ $k }}' ? 'max-lg:block!' : 'max-lg:hidden'">
                    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-divider {{ $k === 'today' ? 'bg-brand-soft' : ($k === 'diff' ? 'bg-accent-soft' : 'bg-[#F6F9FA]') }}">
                        <span class="font-extrabold">{{ $label }}</span><span class="text-[12px] text-muted num" dir="ltr">{{ $sub }}</span>
                    </div>
                    @if ($days['rows'])
                        <table class="t">
                            <thead><tr><th></th><th class="text-end">{{ __('Credit') }}</th><th class="text-end">{{ __('Debit') }}</th><th class="text-end">{{ __('Balance') }}</th></tr></thead>
                            <tbody>
                            @foreach ($days['rows'] as $r)
                                @php $v = $r[$k]; @endphp
                                <tr>
                                    <td class="font-bold text-[12.5px]">{{ $r['currency']->code }}</td>
                                    @if ($k === 'diff')
                                        <td class="text-end"><x-amount :value="$v['cr']" /></td>
                                        <td class="text-end"><x-amount :value="$v['dr']" /></td>
                                    @else
                                        <td class="text-end num font-bold text-credit">{{ money($v['cr']) }}</td>
                                        <td class="text-end num font-bold text-debit">{{ money($v['dr']) }}</td>
                                    @endif
                                    <td class="text-end"><x-amount :value="$v['bal']" /></td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot><tr>
                                <td class="text-[12px]">≈ USD</td>
                                @if ($k === 'diff')
                                    <td class="text-end"><x-amount :value="$days['usd'][$k]['cr']" /></td>
                                    <td class="text-end"><x-amount :value="$days['usd'][$k]['dr']" /></td>
                                @else
                                    <td class="text-end num text-credit">{{ money($days['usd'][$k]['cr']) }}</td>
                                    <td class="text-end num text-debit">{{ money($days['usd'][$k]['dr']) }}</td>
                                @endif
                                <td class="text-end"><x-amount :value="$days['usd'][$k]['bal']" /></td>
                            </tr></tfoot>
                        </table>
                    @else
                        <p class="px-4 py-6 text-center text-muted text-[13px]">{{ __('Nothing on these days.') }}</p>
                    @endif
                </div>
            @endforeach
        </div>
        <p class="text-[12px] text-muted">{{ __('Credit and debit of customers, sarafs and banks. Balance = credit − debit. In the difference, ↑ means more than the day before, ↓ less.') }}</p>
    </section>

    <section class="card overflow-hidden" wire:loading.class="opacity-60">
        <div class="card-header py-2.5! flex-wrap gap-y-2 print:hidden">
            <h2 class="card-title">{{ __('Transactions') }} <span class="num text-muted text-[13px] font-semibold">({{ number_format($txs->total()) }})</span></h2>
            <label class="flex items-center gap-2 text-[12.5px] font-semibold text-muted">{{ __('Rows') }}
                <select wire:model.live="per" class="select h-9 w-[92px] num" aria-label="{{ __('Rows on a page') }}">
                    <option value="25">25</option><option value="50">50</option><option value="100">100</option><option value="all">{{ __('All') }}</option>
                </select>
            </label>
        </div>
        @if ($txs->isEmpty())
            <div class="px-4 py-14 text-center text-muted">{{ __('No transactions found.') }}</div>
        @else
            <div class="overflow-x-auto max-lg:hidden">
                <table class="t">
                    <thead><tr>
                        <th class="w-[70px]">#</th><th>{{ __('Date') }}</th><th>{{ __('Account') }}</th><th>{{ __('Type') }}</th><th>{{ __('Description') }}</th>
                        <th class="text-end text-credit!">{{ __('Credit') }}</th><th class="text-end text-debit!">{{ __('Debit') }}</th><th>{{ __('User') }}</th><th class="w-[164px] print:hidden"></th>
                    </tr></thead>
                    <tbody>
                        @foreach ($txs as $tx)
                            @php $s = $tx->summary(); $isCr = $s['side'] === 'credit'; $voided = $tx->status === 'voided'; @endphp
                            <tr wire:key="tx-{{ $tx->id }}" class="hover:bg-[#F8FAFB] {{ $voided ? 'opacity-60' : '' }}">
                                <td class="num text-muted">{{ $tx->number }}</td>
                                <td class="num whitespace-nowrap" dir="ltr">{{ $tx->posted_at->cal() }} <span class="text-muted text-[12px]">{{ $tx->posted_at->format('H:i') }}</span></td>
                                <td class="font-bold {{ $voided ? 'line-through' : '' }}">
                                    @if ($s['account'] && ! $s['account']->is_system)
                                        <a href="{{ route('accounts.show', $s['account']) }}" wire:navigate class="hover:text-brand">{{ $s['account']->name }}</a>
                                    @else
                                        {{ $s['account']?->name ?? '—' }}
                                    @endif
                                    @if ($s['other'])<span class="text-muted font-semibold"> → {{ $s['other']->name }}</span>@endif
                                </td>
                                <td><span class="chip whitespace-nowrap {{ $tx->type === 'deposit' ? 'bg-credit-soft text-credit-ink' : (in_array($tx->type, ['withdrawal', 'expense'], true) ? 'bg-debit-soft text-debit-ink' : 'bg-brand-soft text-brand') }}">{{ __('tx.'.$tx->type) }}</span></td>
                                <td class="text-muted max-w-[260px]">{{ $tx->description }}</td>
                                @if ($s['pair'])
                                    <td class="text-end num font-extrabold text-credit">{{ money($s['pair']['in']) }} <span class="text-[11px]">{{ $s['pair']['in_currency'] }}</span></td>
                                    <td class="text-end num font-extrabold text-debit">{{ money($s['pair']['out']) }} <span class="text-[11px]">{{ $s['pair']['out_currency'] }}</span></td>
                                @else
                                    <td class="text-end num font-extrabold text-credit">@if ($isCr){{ money($s['amount']) }} <span class="text-[11px]">{{ $s['currency'] }}</span>@endif</td>
                                    <td class="text-end num font-extrabold text-debit">@if (! $isCr){{ money($s['amount']) }} <span class="text-[11px]">{{ $s['currency'] }}</span>@endif</td>
                                @endif
                                <td class="text-muted text-[12.5px] whitespace-nowrap">{{ $tx->creator?->name }}</td>
                                <td class="print:hidden"><div class="flex justify-end gap-1 -my-1.5">
                                    @if (! $voided && \App\Support\WhatsApp::partyOf($tx))
                                        <x-wa-button :tx="$tx" :number="$tx->number" :has="(bool) \App\Support\WhatsApp::accountOf($tx)" class="act-btn hover:bg-credit-soft" />
                                    @endif
                                    <a href="{{ route('tx.slip', ['transaction' => $tx, 'print' => 1]) }}" target="_blank" rel="noopener" class="act-btn act-print" title="{{ __('Print slip') }}" aria-label="{{ __('Print slip') }} #{{ $tx->number }}">{!! icon('print', 'w-4 h-4') !!}</a>
                                    @can('transactions.edit')
                                        @if ($url = $tx->editUrl())<a href="{{ $url }}" wire:navigate class="act-btn act-edit" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }} #{{ $tx->number }}">{!! icon('edit', 'w-4 h-4') !!}</a>@endif
                                    @endcan
                                    @can('transactions.void')
                                        @if (! $voided)
                                            <button type="button" wire:click="void({{ $tx->id }})" wire:confirm="{{ __('Delete transaction #:n? Other users will be notified.', ['n' => $tx->number]) }}" class="act-btn act-del" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }} #{{ $tx->number }}">{!! icon('trash', 'w-4 h-4') !!}</button>
                                        @elseif (! str_starts_with((string) $tx->void_reason, 'edited'))
                                            <button type="button" wire:click="restore({{ $tx->id }})" class="act-btn act-undo" title="{{ __('Restore') }}" aria-label="{{ __('Restore') }} #{{ $tx->number }}">{!! icon('undo', 'w-4 h-4') !!}</button>
                                        @endif
                                    @endcan
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="lg:hidden">
                @foreach ($txs as $tx)
                    <div class="flex items-stretch" wire:key="txm-{{ $tx->id }}">
                        <div class="flex-1 min-w-0"><x-tx-row :tx="$tx" :show-date="true" /></div>
                        <div class="flex items-center gap-0.5 pe-2 border-b border-divider">
                            @if ($tx->status === 'posted' && \App\Support\WhatsApp::partyOf($tx))
                                <x-wa-button :tx="$tx" :number="$tx->number" :has="(bool) \App\Support\WhatsApp::accountOf($tx)" class="act-btn" />
                            @endif
                            <a href="{{ route('tx.slip', ['transaction' => $tx, 'print' => 1]) }}" target="_blank" rel="noopener" class="act-btn act-print" aria-label="{{ __('Print slip') }} #{{ $tx->number }}">{!! icon('print', 'w-4 h-4') !!}</a>
                            @can('transactions.void')
                                @if ($tx->status === 'posted')
                                    <button type="button" wire:click="void({{ $tx->id }})" wire:confirm="{{ __('Delete transaction #:n? Other users will be notified.', ['n' => $tx->number]) }}" class="act-btn act-del" aria-label="{{ __('Delete') }} #{{ $tx->number }}">{!! icon('trash', 'w-4 h-4') !!}</button>
                                @elseif (! str_starts_with((string) $tx->void_reason, 'edited'))
                                    <button type="button" wire:click="restore({{ $tx->id }})" class="act-btn act-undo" aria-label="{{ __('Restore') }} #{{ $tx->number }}">{!! icon('undo', 'w-4 h-4') !!}</button>
                                @endif
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
    <div class="flex flex-wrap items-center justify-between gap-2 print:hidden">
        <span class="text-[12.5px] text-muted num">@if ($txs->total()){{ __('Showing :from–:to of :total', ['from' => number_format($txs->firstItem()), 'to' => number_format($txs->lastItem()), 'total' => number_format($txs->total())]) }}@endif
            @if ($per === 'all' && $txs->hasPages()) · {{ __('“All” shows up to :n rows on a page.', ['n' => number_format(\App\Livewire\Tenant\Journal::ALL_ROWS)]) }}@endif</span>
        {{ $txs->onEachSide(1)->links('components.pager') }}
    </div>
</div>
