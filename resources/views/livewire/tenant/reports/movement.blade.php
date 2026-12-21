@php $label = $start->isSameDay($end) ? \App\Support\Cal::format($start) : \App\Support\Cal::format($start).' → '.\App\Support\Cal::format($end); @endphp
<div class="space-y-3 lg:space-y-4">
    {{-- filters --}}
    <section class="card p-3 print:hidden" aria-label="{{ __('Filters') }}">
        <div class="grid grid-cols-2 lg:grid-cols-[290px_150px_130px_minmax(0,1fr)] gap-2.5 items-end">
            <div class="col-span-2 lg:col-span-1"><span class="field-label">{{ __('Dates') }}</span><x-date-range from="from" to="to" /></div>
            <label><span class="field-label">{{ __('Account type') }}</span>
                <select wire:model.live="type" class="select"><option value="">{{ __('All') }}</option>@foreach (['customer', 'saraf', 'bank'] as $t)<option value="{{ $t }}">{{ __('account.'.$t) }}</option>@endforeach</select></label>
            <label><span class="field-label">{{ __('Currency') }}</span>
                <select wire:model.live="currency" class="select num"><option value="">{{ __('All') }}</option>@foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach</select></label>
            <label class="col-span-2 lg:col-span-1 relative"><span class="field-label">{{ __('Search') }}</span>
                <input type="search" wire:model.live.debounce.400ms="q" class="input ps-10" placeholder="{{ __('Name, number or phone') }}">
                <span class="absolute bottom-0 h-[40px] max-lg:h-[46px] start-3 flex items-center text-muted pointer-events-none">{!! icon('search', 'w-[18px] h-[18px]') !!}</span></label>
        </div>
        <div class="flex flex-wrap items-center gap-1.5 mt-2.5">
            <span class="ms-auto"><x-export-menu :pdf="route('export.movement', ['format' => 'pdf'] + $query)" :excel="route('export.movement', ['format' => 'xlsx'] + $query)" /></span>
        </div>
    </section>

    <div class="hidden print:block"><div class="font-extrabold text-[18px]">{{ setting('company_name', tenant('name')) }}</div><div>{{ __('Account movements') }} · <span class="num">{{ $label }}</span></div></div>

    {{-- totals of the period, one card per currency --}}
    @if ($totals->isNotEmpty())
        <section class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-2.5 lg:gap-3" wire:loading.class="opacity-60">
            @foreach ($totals as $t)
                <div class="card p-3.5">
                    <div class="flex items-center justify-between"><span class="num font-extrabold text-[13px] text-brand">{{ $t['currency']->code }} <span class="font-semibold text-muted text-[11.5px]">{{ $t['currency']->name() }}</span></span>
                        <span class="text-[11px] text-muted">{{ trans_choice(':count account|:count accounts', $t['accounts'], ['count' => $t['accounts']]) }}</span></div>
                    <div class="grid grid-cols-2 gap-2 mt-2 text-[12px]">
                        <div><div class="text-muted">{{ __('Credit') }} ↑</div><div class="num font-extrabold text-[15px] text-credit">{{ money($t['credit'], 0) }}</div></div>
                        <div><div class="text-muted">{{ __('Debit') }} ↓</div><div class="num font-extrabold text-[15px] text-debit">{{ money($t['debit'], 0) }}</div></div>
                    </div>
                    <div class="mt-2 pt-2 border-t border-divider flex items-center justify-between text-[12px]"><span class="text-muted">{{ __('Difference') }}</span><x-amount :value="$t['net']" :decimals="0" class="text-[14px]" /></div>
                </div>
            @endforeach
        </section>
    @endif

    <section class="card overflow-hidden" wire:loading.class="opacity-60">
        <div class="card-header py-3!">
            <div><h2 class="card-title">{{ __('Account movements') }} <span class="num text-muted text-[13px] font-semibold">({{ $accounts->count() }})</span></h2>
                <p class="card-subtitle"><span class="num" dir="ltr">{{ $label }}</span> · {{ trans_choice(':count entry|:count entries', $count, ['count' => $count]) }}</p></div>
        </div>
        @if ($accounts->isEmpty())
            <div class="px-4 py-14 text-center text-muted text-[14px]">{{ __('No account was credited or debited in this period.') }}</div>
        @else
            <div class="overflow-x-auto">
                <table class="t min-w-[560px]">
                    <thead><tr>
                        <th class="w-[90px]">{{ __('No.') }}</th><th>{{ __('Account') }}</th><th class="w-[90px]">{{ __('Currency') }}</th>
                        <th class="text-end text-credit!">{{ __('Credit') }} ↑</th><th class="text-end text-debit!">{{ __('Debit') }} ↓</th><th class="text-end">{{ __('Difference') }}</th><th class="text-end w-[80px]">{{ __('Entries') }}</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($accounts as $a)
                            @foreach ($a['rows'] as $r)
                                <tr wire:key="mv-{{ $a['id'] }}-{{ $r['currency']->id }}" class="mv-row {{ $loop->parent->index % 2 ? 'mv-b' : 'mv-a' }} {{ $loop->first ? 'mv-first' : '' }}">
                                    @if ($loop->first)
                                        <td rowspan="{{ $a['rows']->count() }}" class="num font-bold align-top mv-key">{{ $a['number'] }}</td>
                                        <td rowspan="{{ $a['rows']->count() }}" class="align-top mv-key">
                                            <a href="{{ route('accounts.show', ['account' => $a['id'], 'c' => $r['currency']->id]) }}" wire:navigate class="font-bold hover:text-brand">{{ $a['name'] }}</a>
                                            <span class="block text-[11.5px] text-muted">{{ __('account.'.$a['type']) }}</span>
                                        </td>
                                    @endif
                                    <td class="num font-bold">{{ $r['currency']->code }}</td>
                                    <td class="text-end num font-extrabold text-credit">{{ bccomp($r['credit'], '0', 4) > 0 ? money($r['credit']) : '' }}</td>
                                    <td class="text-end num font-extrabold text-debit">{{ bccomp($r['debit'], '0', 4) > 0 ? money($r['debit']) : '' }}</td>
                                    <td class="text-end"><x-amount :value="$r['net']" /></td>
                                    <td class="text-end num text-muted">{{ $r['n'] }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                    <tfoot>
                        @foreach ($totals as $t)
                            <tr>
                                <td colspan="2">{{ $loop->first ? __('Total') : '' }}</td>
                                <td class="num">{{ $t['currency']->code }}</td>
                                <td class="text-end num text-credit">{{ money($t['credit']) }}</td>
                                <td class="text-end num text-debit">{{ money($t['debit']) }}</td>
                                <td class="text-end"><x-amount :value="$t['net']" /></td>
                                <td class="text-end num">{{ $t['n'] }}</td>
                            </tr>
                        @endforeach
                    </tfoot>
                </table>
            </div>
        @endif
    </section>
</div>
