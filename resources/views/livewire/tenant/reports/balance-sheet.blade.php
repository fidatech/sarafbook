@php
    $q = array_filter(['date' => $day]);
    $plain = fn ($v) => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.');
    $js = collect($columns)->map(fn ($c) => ['code' => $c['code'], 'total' => (float) $c['total'], 'rate' => $plain($c['rate']), 'saved' => $plain($c['rate'])])->values();
@endphp
<div class="space-y-3 lg:space-y-4" wire:key="bs-{{ $day ?? 'now' }}-{{ md5(json_encode($columns)) }}"
     x-data="{
        cols: @js($js),
        fmt(v, d = 2) { return new Intl.NumberFormat('en-US', { minimumFractionDigits: d, maximumFractionDigits: d }).format(v); },
        usd(c) { const r = parseFloat(c.rate); return r > 0 ? c.total / r : 0; },
        get final() { return this.cols.reduce((s, c) => s + this.usd(c), 0); },
        get changed() { return this.cols.some((c) => String(c.rate) !== String(c.saved)); },
        reset() { this.cols.forEach((c) => { c.rate = c.saved; }); },
     }">
    <div class="flex flex-wrap items-center gap-2 print:hidden">
        <label class="flex items-center gap-2"><span class="text-[13px] font-bold text-muted">{{ __('As of') }}</span><x-date-input model="date" live class="w-auto" /></label>
        @if ($day)<button type="button" wire:click="$set('date', '')" class="btn-ghost btn-sm">{{ __('Now') }}</button>@endif
        <span class="ms-auto"><x-export-menu :pdf="route('export.balance-sheet', ['format' => 'pdf'] + $q)" :excel="route('export.balance-sheet', ['format' => 'xlsx'] + $q)" /></span>
    </div>

    <section class="card overflow-hidden" wire:loading.class="opacity-60">
        <div class="card-header py-3!"><div><h2 class="card-title">{{ __('Balance sheet') }} <span class="text-muted text-[13px] font-semibold">· {{ $day ? cal_date($day) : __('Now') }}</span></h2>
            <p class="card-subtitle">{{ __('Total = balance of accounts + unpaid hawalas − cash. In dollars = total ÷ rate.') }}</p></div></div>
        @if (! $columns)
            <div class="px-4 py-14 text-center text-muted">{{ __('Nothing has been entered yet.') }}</div>
        @else
            <div class="overflow-x-auto">
                <table class="bs-table">
                    <thead><tr><th scope="col">{{ __('Detail') }}</th>@foreach ($columns as $c)<th scope="col">{{ $c['name'] }} <span class="num opacity-75 text-[11.5px]">{{ $c['code'] }}</span></th>@endforeach</tr></thead>
                    <tbody>
                        <tr><th scope="row">{{ __('Balance of the accounts') }}</th>
                            @foreach ($columns as $c)<td class="num {{ (float) $c['accounts'] < 0 ? 'text-debit' : 'text-credit' }}" dir="ltr">{{ money($c['accounts'], 0) }} <small>{{ $c['code'] }}</small></td>@endforeach</tr>
                        <tr><th scope="row">{{ __('Unpaid hawalas') }}</th>
                            @foreach ($columns as $c)<td class="num text-credit" dir="ltr">{{ money($c['pending'], 0) }} <small>{{ $c['code'] }}</small></td>@endforeach</tr>
                        <tr><th scope="row">{{ __('Cash in the till') }}</th>
                            @foreach ($columns as $c)<td class="num text-debit" dir="ltr">{{ money($c['cash'], 0) }} <small>{{ $c['code'] }}</small></td>@endforeach</tr>
                        <tr class="bs-total"><th scope="row">{{ __('Total of the account') }}</th>
                            @foreach ($columns as $c)<td class="num {{ (float) $c['total'] < 0 ? 'text-debit' : '' }}" dir="ltr">{{ money($c['total'], 0) }} <small>{{ $c['code'] }}</small></td>@endforeach</tr>
                        <tr class="bs-rate"><th scope="row">{{ __('Rate') }}<span class="block text-[11.5px] font-semibold text-debit">({{ __('currency divided by the dollar') }})</span></th>
                            <template x-for="(c, i) in cols" :key="c.code">
                                <td><input type="text" inputmode="decimal" x-latin x-model="c.rate" class="input num text-end h-10" dir="ltr" :aria-label="@js(__('Rate')) + ' ' + c.code" :class="String(c.rate) !== String(c.saved) && 'ring-2 ring-accent'"></td>
                            </template></tr>
                        <tr class="bs-total"><th scope="row">{{ __('In dollars') }}</th>
                            <template x-for="c in cols" :key="c.code"><td class="num" dir="ltr" :class="usd(c) < 0 && 'text-debit'" x-text="fmt(usd(c))"></td></template></tr>
                    </tbody>
                    <tfoot><tr><th scope="row">{{ __('Final balance in dollars') }}</th>
                        <td colspan="{{ count($columns) }}" class="num" dir="ltr" aria-live="polite"><span class="bs-final" :class="final < 0 ? 'text-debit' : 'text-credit'" x-text="fmt(final)">{{ money($final) }}</span> <small class="text-muted font-bold">USD</small>
                            <span class="chip ms-2" :class="final < 0 ? 'bg-debit-soft text-debit-ink' : 'bg-credit-soft text-credit-ink'" x-text="final < 0 ? @js(__('Negative')) : @js(__('Positive'))"></span></td></tr></tfoot>
                </table>
            </div>
            <div class="flex flex-wrap items-center gap-2 px-4 py-2.5 border-t border-divider text-[12.5px] text-muted print:hidden">
                <span>{{ __('Change a rate to see the sheet at that rate. It is only for this page; the saved rates stay as they are.') }}</span>
                <button type="button" x-show="changed" x-cloak @click="reset()" class="btn-ghost btn-sm ms-auto">{!! icon('undo', 'w-4 h-4') !!} {{ __('Back to the saved rates') }}</button>
            </div>
        @endif
    </section>
</div>
