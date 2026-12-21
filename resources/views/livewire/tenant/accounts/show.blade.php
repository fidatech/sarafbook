@php
    $cur = $currencies[$currency] ?? null;
    $wa = preg_replace('/\D+/', '', (string) ($account->whatsapp ?: $account->phone));
    $party = ! $account->is_system && in_array($account->type, ['customer', 'saraf', 'bank'], true);
    $canVoid = auth()->user()->can('transactions.void');
    $canEdit = auth()->user()->can('transactions.edit');
@endphp
<div class="space-y-4" x-data="{ confirmVoid: null, reason: '' }">
    <x-slot:actions>
        @can('accounts.edit')
            @unless ($account->is_system)
                <a href="{{ route('accounts.edit', $account) }}" wire:navigate class="icon-btn w-10 h-10" title="{{ __('Edit account') }}">{!! icon('edit') !!}</a>
            @endunless
        @endcan
    </x-slot:actions>

    {{-- Summary: every currency with its totals and balance, then the final balance of the account in dollars. A row filters the statement. --}}
    <section class="card overflow-hidden print:hidden">
        <div class="card-header py-3!">
            <div><h2 class="card-title">{{ __('Balance summary') }}</h2><p class="card-subtitle">{{ __('Choose a currency to see only its statement.') }}</p></div>
            @if ($currency)<button type="button" wire:click="$set('currency', null)" class="btn-ghost btn-sm">{!! icon('x', 'w-4 h-4') !!} {{ __('All currencies') }}</button>@endif
        </div>
        @if (! $summary)
            <div class="p-4 text-muted text-[14px]">{{ __('No transactions on this account yet.') }}</div>
        @else
            <div class="overflow-x-auto">
                <table class="t min-w-[560px]">
                    <thead><tr>
                        <th>{{ __('Currency') }}</th><th class="text-end text-credit!">{{ __('Total credit') }} ↑</th><th class="text-end text-debit!">{{ __('Total debit') }} ↓</th>
                        <th class="text-end">{{ __('Balance') }}</th><th class="w-[90px]"></th><th class="text-end">{{ __('In dollars') }}</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($summary as $r)
                            @php $sign = bccomp($r['balance'], '0', 4); $on = $r['currency']->id === $currency; @endphp
                            <tr wire:click="$set('currency', {{ $on ? 'null' : $r['currency']->id }})" wire:key="sum-{{ $r['currency']->id }}" class="cursor-pointer {{ $on ? 'bg-brand-soft' : 'hover:bg-[#F8FAFB]' }}" tabindex="0" @keydown.enter="$el.click()"
                                title="{{ $on ? __('All currencies') : __('Only :code', ['code' => $r['currency']->code]) }}">
                                <td class="font-bold"><span class="inline-flex items-center gap-2"><span class="w-9 h-7 rounded-[7px] text-[11.5px] num flex items-center justify-center {{ $on ? 'bg-brand text-white' : 'bg-brand-soft text-brand' }}">{{ $r['currency']->code }}</span>{{ $r['currency']->name() }}</span></td>
                                <td class="text-end num font-bold text-credit whitespace-nowrap">{{ money($r['credit']) }} <span class="text-[11px]">{{ $r['currency']->code }}</span></td>
                                <td class="text-end num font-bold text-debit whitespace-nowrap">{{ money($r['debit']) }} <span class="text-[11px]">{{ $r['currency']->code }}</span></td>
                                <td class="text-end"><x-amount :value="$r['balance']" :currency="$r['currency']->code" class="text-[15px] font-extrabold!" /></td>
                                <td><span class="chip whitespace-nowrap {{ $sign > 0 ? 'bg-credit-soft text-credit-ink' : ($sign < 0 ? 'bg-debit-soft text-debit-ink' : 'bg-chip text-muted') }}">{{ $sign > 0 ? __('Credit') : ($sign < 0 ? __('Debit') : __('settled')) }}</span></td>
                                <td class="text-end"><x-amount :value="$r['usd']" :arrow="false" class="text-[13px]" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                    @php $usdSign = bccomp($usd, '0', 2); @endphp
                    <tfoot><tr>
                        <td colspan="4">{{ __('Final balance in dollars') }} <span class="font-semibold text-muted text-[12px]">· {{ __('Every balance valued at today\'s rate.') }}</span></td>
                        <td><span class="chip whitespace-nowrap text-white {{ $usdSign > 0 ? 'bg-credit' : ($usdSign < 0 ? 'bg-debit' : 'bg-muted') }}">{{ $usdSign > 0 ? __('Credit') : ($usdSign < 0 ? __('Debit') : __('settled')) }}</span></td>
                        <td class="text-end"><x-amount :value="$usd" currency="USD" class="text-[17px] font-extrabold!" /></td>
                    </tr></tfoot>
                </table>
            </div>
        @endif
    </section>

    {{-- Tools --}}
    <section class="print:hidden space-y-2" x-data="{ dates: {{ $from || $to ? 'true' : 'false' }} }">
        <div class="flex gap-2 items-center">
            {{-- the dialogs open on this page, for this account --}}
            @can('transactions.create')
                <button type="button" @click="$dispatch('open-entry', { kind: 'credit', currency: {{ $currency ?: 'null' }} })" class="btn-credit btn-sm flex-1 sm:flex-none">{!! icon('up', 'w-4 h-4') !!} {{ __('Credit') }}</button>
                <button type="button" @click="$dispatch('open-entry', { kind: 'debit', currency: {{ $currency ?: 'null' }} })" class="btn-debit btn-sm flex-1 sm:flex-none">{!! icon('down', 'w-4 h-4') !!} {{ __('Debit') }}</button>
                <button type="button" @click="$dispatch('open-entry', { kind: 'transfer', currency: {{ $currency ?: 'null' }} })" class="btn-brand btn-sm flex-1 sm:flex-none">{!! icon('transfer', 'w-4 h-4') !!} <span class="max-sm:hidden">{{ __('Transfer') }}</span></button>
            @endcan
            @can('exchanges.create')
                @unless ($account->is_system)
                    <button type="button" @click="$dispatch('open-account-exchange', { currency: {{ $currency ?: 'null' }} })" class="btn-accent btn-sm flex-1 sm:flex-none">{!! icon('exchange', 'w-4 h-4') !!} <span class="max-sm:hidden">{{ __('Exchange') }}</span></button>
                @endunless
            @endcan
            <span class="flex-1 hidden sm:block"></span>
            @if ($wa)
                <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode($share) }}" target="_blank" rel="noopener" class="btn-soft btn-sm px-2.5" title="{{ __('WhatsApp') }}">{!! icon('whatsapp', 'w-[18px] h-[18px]') !!}<span class="hidden sm:inline">{{ __('WhatsApp') }}</span></a>
            @endif
            <x-export-menu :pdf="route('export.statement', ['account' => $account, 'format' => 'pdf', 'c' => $currency, 'from' => $from, 'to' => $to])"
                :excel="route('export.statement', ['account' => $account, 'format' => 'xlsx', 'c' => $currency, 'from' => $from, 'to' => $to])" />
            <button type="button" @click="dates = !dates" class="btn-ghost btn-sm px-2.5" :class="dates && 'ring-2 ring-brand'" title="{{ __('Dates') }}">{!! icon('filter', 'w-[18px] h-[18px]') !!}<span class="hidden sm:inline">{{ __('Dates') }}</span></button>
        </div>
        <div x-cloak x-show="dates" class="w-full sm:w-[300px]"><x-date-range from="from" to="to" /></div>
    </section>

    {{-- Print header --}}
    @php $phones = \App\Models\Setting::list('company_phones') ?: array_filter([setting('company_phone')]); @endphp
    <div class="hidden print:flex items-start gap-4 pb-3 mb-3 border-b-2 border-ink">
        <x-company-badge :name="setting('company_name', tenant('name'))" size="w-16 h-16" text="text-2xl" />
        <div class="flex-1">
            <div class="font-extrabold text-xl">{{ setting('company_name', tenant('name')) }}</div>
            @if (setting('company_address'))<div class="text-[12.5px]">{{ setting('company_address') }}</div>@endif
            <div class="text-[12.5px] num" dir="ltr">{{ implode(' · ', array_filter(array_merge($phones, [setting('company_email')]))) }}</div>
        </div>
        <div class="text-end text-[12.5px]">
            <div class="font-extrabold text-[15px]">{{ __('Account statement') }}</div>
            <div>{{ $account->name }} (#{{ $account->number }})</div>
            <div>{{ $cur?->name() ?? __('All currencies') }} · <span class="num">{{ now()->cal(true) }}</span></div>
        </div>
    </div>

    @if ($statement)
        {{-- Phone: grouped by day --}}
        <section class="lg:hidden space-y-3 print:hidden" wire:loading.class="opacity-60">
            @foreach ($lines->groupBy(fn ($l) => substr($l->posted_at, 0, 10)) as $day => $dayLines)
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between px-4 py-2 bg-[#F6F9FA] border-b border-divider text-[12.5px]">
                        <span class="font-bold">{{ \Illuminate\Support\Carbon::parse($day)->isToday() ? __('Today') : (\Illuminate\Support\Carbon::parse($day)->isYesterday() ? __('Yesterday') : cal_date($day)) }}</span>
                        @if ($currency)<span class="text-muted">{{ __('Balance') }}: <x-amount :value="$dayLines->first()->balance" :arrow="false" :currency="$cur?->code" class="text-[12.5px]" /></span>@endif
                    </div>
                    @foreach ($dayLines as $l)
                        @php $credit = bccomp((string) $l->credit, '0', 4) > 0; @endphp
                        <div class="flex gap-3 px-4 py-2.5 border-b border-divider last:border-b-0" x-data="{ menu: false }">
                            <span class="tile-icon w-9 h-9 {{ $credit ? 'bg-credit-soft text-credit' : 'bg-debit-soft text-debit' }} font-extrabold">{{ $credit ? '↑' : '↓' }}</span>
                            <div class="flex-1 min-w-0" @click="menu = !menu">
                                <div class="text-[13.5px] font-semibold leading-snug">{{ $l->description ?: __('tx.'.$l->type) }}</div>
                                <div class="text-[11.5px] text-muted num">#{{ $l->number }} · {{ substr($l->posted_at, 11, 5) }} · {{ __('tx.'.$l->type) }}@if ($creators[$l->transaction_id] ?? null) · {{ $creators[$l->transaction_id] }}@endif</div>
                                <div x-cloak x-show="menu" class="flex flex-wrap gap-2 mt-2">
                                    <a href="{{ route('tx.slip', ['transaction' => $l->transaction_id, 'print' => 1]) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm h-8">{!! icon('print', 'w-4 h-4') !!} {{ __('Slip') }}</a>
                                    @if ($party)<x-wa-button :tx="$l->transaction_id" :has="(bool) $wa" class="btn-soft btn-sm h-8" />@endif
                                    @if ($canEdit && in_array($l->type, ['deposit', 'withdrawal', 'transfer'], true))
                                        <a href="{{ route('entries.create', ['edit' => $l->transaction_id]) }}" wire:navigate class="btn-ghost btn-sm h-8">{!! icon('edit', 'w-4 h-4') !!} {{ __('Edit') }}</a>
                                    @endif
                                    @if ($canVoid)
                                        <button type="button" @click="confirmVoid = {{ $l->transaction_id }}; reason = ''" class="btn-ghost btn-sm h-8 text-debit">{!! icon('trash', 'w-4 h-4') !!} {{ __('Delete') }}</button>
                                    @endif
                                </div>
                            </div>
                            <div class="text-end shrink-0">
                                @php $code = $currencies[$l->currency_id]->code ?? ''; @endphp
                                <div class="num font-extrabold text-[14px] {{ $credit ? 'text-credit' : 'text-debit' }}">{{ $credit ? '+' : '−' }}{{ money($credit ? $l->credit : $l->debit) }} <span class="text-[11px]">{{ $code }}</span></div>
                                <div class="text-[11.5px]"><span class="text-muted">{{ __('Balance') }}</span> <x-amount :value="$l->balance" :arrow="false" :currency="$code" class="text-[11.5px]" /></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </section>

        {{-- Desktop and print: table --}}
        <section class="hidden lg:block print:block card overflow-hidden" wire:loading.class="opacity-60">
            <table class="t">
                <thead>
                <tr>
                    <th class="w-[110px]">{{ __('Date') }}</th>
                    <th class="w-[70px]">#</th>
                    <th>{{ __('Description') }}</th>
                    <th class="text-end! w-[140px]">{{ __('Credit') }} ↑</th>
                    <th class="text-end! w-[140px]">{{ __('Debit') }} ↓</th>
                    <th class="text-end! w-[150px]">{{ __('Balance') }}</th>
                    <th class="w-[150px] print:hidden"></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($lines as $l)
                    <tr class="hover:bg-[#F8FAFB] group">
                        <td class="num text-muted whitespace-nowrap">{{ cal_date($l->posted_at) }}<span class="block text-[11.5px]">{{ substr($l->posted_at, 11, 5) }}</span></td>
                        <td class="num text-muted">{{ $l->number }}</td>
                        <td>
                            <div class="font-semibold">{{ $l->description ?: __('tx.'.$l->type) }}</div>
                            <div class="text-[12px] text-muted">{{ __('tx.'.$l->type) }}@if ($creators[$l->transaction_id] ?? null) · {{ $creators[$l->transaction_id] }}@endif</div>
                        </td>
                        @php $code = $currencies[$l->currency_id]->code ?? ''; @endphp
                        <td class="text-end num font-bold text-credit whitespace-nowrap">@if (bccomp((string) $l->credit, '0', 4) > 0){{ money($l->credit) }} <span class="text-[11px]">{{ $code }}</span>@endif</td>
                        <td class="text-end num font-bold text-debit whitespace-nowrap">@if (bccomp((string) $l->debit, '0', 4) > 0){{ money($l->debit) }} <span class="text-[11px]">{{ $code }}</span>@endif</td>
                        <td class="text-end"><x-amount :value="$l->balance" :arrow="false" :currency="$code" /></td>
                        <td class="print:hidden">
                            <div class="flex gap-1 justify-end">
                                @if ($party)<x-wa-button :tx="$l->transaction_id" :number="$l->number" :has="(bool) $wa" class="act-btn w-8 h-8 hover:bg-credit-soft" />@endif
                                <a href="{{ route('tx.slip', ['transaction' => $l->transaction_id, 'print' => 1]) }}" target="_blank" rel="noopener" class="act-btn w-8 h-8 act-print" title="{{ __('Print slip') }}" aria-label="{{ __('Print slip') }} #{{ $l->number }}">{!! icon('print', 'w-4 h-4') !!}</a>
                                @if ($canEdit && in_array($l->type, ['deposit', 'withdrawal', 'transfer'], true))
                                    <a href="{{ route('entries.create', ['edit' => $l->transaction_id]) }}" wire:navigate class="act-btn w-8 h-8 rounded-lg flex items-center justify-center act-edit" title="{{ __('Edit') }}">{!! icon('edit', 'w-4 h-4') !!}</a>
                                @endif
                                @if ($canVoid)
                                    <button type="button" @click="confirmVoid = {{ $l->transaction_id }}; reason = ''" class="act-btn w-8 h-8 rounded-lg flex items-center justify-center act-del" title="{{ __('Delete') }}">{!! icon('trash', 'w-4 h-4') !!}</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                {{-- one line of totals per currency: what came in, what went out, and where it stands --}}
                @foreach ($statement['currencies'] as $cid => $t)
                    @php $code = $currencies[$cid]->code ?? ''; @endphp
                    <tr>
                        <td colspan="3">{{ $loop->first ? __('Total') : '' }} <span class="num">{{ $code }}</span>@if ($from) <span class="font-semibold text-muted text-[12px]">· {{ __('Opening balance') }}: <span class="num">{{ money(ltrim($t['opening'], '-')) }} {{ $code }}</span></span>@endif</td>
                        <td class="text-end num text-credit whitespace-nowrap">{{ money($t['credit']) }} <span class="text-[11px]">{{ $code }}</span></td>
                        <td class="text-end num text-debit whitespace-nowrap">{{ money($t['debit']) }} <span class="text-[11px]">{{ $code }}</span></td>
                        <td class="text-end"><x-amount :value="$t['closing']" :currency="$code" /></td>
                        <td class="print:hidden"></td>
                    </tr>
                @endforeach
                </tfoot>
            </table>
        </section>

        @if ($total > $lines->count())
            <div class="text-center print:hidden">
                <button type="button" wire:click="more" class="btn-ghost">{{ __('Show earlier (:n more)', ['n' => $total - $lines->count()]) }}</button>
            </div>
        @endif
        @if (! $total)
            <div class="card px-4 py-10 text-center text-muted">{{ __('No transactions in this period.') }}</div>
        @endif
    @endif

    @if ($footer = setting('statement_footer'))
        <p class="hidden print:block mt-4 text-[12px] text-center">{{ $footer }}</p>
    @endif

    @can('transactions.view_voided')
        <section class="print:hidden">
            <label class="flex items-center gap-2 text-[13px] text-muted"><input type="checkbox" wire:model.live="showVoided" class="w-4 h-4 accent-brand"> {{ __('Show deleted transactions') }}</label>
            @if ($showVoided)
                <div class="card overflow-hidden mt-2">
                    @forelse ($voided as $v)
                        @php $credit = bccomp((string) $v->credit, '0', 4) > 0; @endphp
                        <div class="flex items-center gap-3 px-4 py-2.5 border-b border-divider last:border-b-0">
                            <div class="flex-1 min-w-0">
                                <div class="text-[13.5px] font-semibold line-through text-muted">{{ $v->description ?: __('tx.'.$v->type) }}</div>
                                <div class="text-[11.5px] text-muted num">#{{ $v->number }} · {{ substr($v->posted_at, 0, 16) }}@if ($v->void_reason) · {{ $v->void_reason }}@endif</div>
                            </div>
                            <span class="num font-bold {{ $credit ? 'text-credit' : 'text-debit' }} opacity-70">{{ $credit ? '+' : '−' }}{{ money($credit ? $v->credit : $v->debit) }} <span class="text-[11px]">{{ $currencies[$v->currency_id]->code ?? '' }}</span></span>
                            @if ($canVoid && ! str_starts_with((string) $v->void_reason, 'edited'))
                                <button type="button" wire:click="restore({{ $v->transaction_id }})" wire:confirm="{{ __('Restore this transaction?') }}" class="btn-ghost btn-sm h-8">{!! icon('undo', 'w-4 h-4') !!} {{ __('Restore') }}</button>
                            @endif
                        </div>
                    @empty
                        <div class="px-4 py-6 text-center text-muted text-[13px]">{{ __('No deleted transactions.') }}</div>
                    @endforelse
                </div>
            @endif
        </section>
    @endcan

    @can('transactions.create')
        <livewire:tenant.entries.form :fixed-account="$account->id" :key="'entry-'.$account->id" />
    @endcan
    @can('exchanges.create')
        @unless ($account->is_system)
            <livewire:tenant.accounts.exchange-form :account="$account" :key="'exchange-'.$account->id" />
        @endunless
    @endcan

    {{-- Delete confirmation --}}
    <div x-cloak x-show="confirmVoid" class="fixed inset-0 z-[70] bg-ink/40 flex items-end sm:items-center justify-center p-3" @keydown.escape.window="confirmVoid = null" role="alertdialog" aria-modal="true" aria-labelledby="void-title" aria-describedby="void-text">
        <div class="card w-full max-w-[420px] p-5 space-y-4" @click.outside="confirmVoid = null">
            <div class="flex items-center gap-3"><x-tone-icon icon="trash" tone="debit" /><h2 id="void-title" class="font-extrabold text-[16px]">{{ __('Delete this transaction?') }}</h2></div>
            <p id="void-text" class="text-[13.5px] text-muted">{{ __('It is removed from all balances but kept in the history. Other users are notified.') }}</p>
            <input x-model="reason" class="input" placeholder="{{ __('Reason (optional)') }}" aria-label="{{ __('Reason (optional)') }}">
            <div class="flex gap-2">
                <button type="button" class="btn-debit flex-1" @click="$wire.void(confirmVoid, reason); confirmVoid = null">{{ __('Delete') }}</button>
                <button type="button" class="btn-ghost flex-1" @click="confirmVoid = null">{{ __('Cancel') }}</button>
            </div>
        </div>
    </div>
</div>
